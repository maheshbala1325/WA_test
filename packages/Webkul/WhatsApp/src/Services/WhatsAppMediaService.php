<?php

namespace Webkul\WhatsApp\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WhatsAppMediaService
{
    public function __construct(protected WhatsAppService $whatsAppService) {}

    /**
     * Given an inbound message's media ID, download it from Meta and
     * store it on the configured disk. Returns the publicly accessible
     * URL to save on the WhatsAppMessage row, or null on failure.
     */
    public function fetchAndStore(string $mediaId, string $type): ?string
    {
        $meta = $this->whatsAppService->getMediaMeta($mediaId);

        if (! $meta || empty($meta['url'])) {
            return null;
        }

        $bytes = $this->whatsAppService->downloadMediaBytes($meta['url']);

        if ($bytes === null) {
            return null;
        }

        $extension = $this->extensionFromMime($meta['mime_type'] ?? null, $type);
        $filename = 'whatsapp-media/'.date('Y/m/d').'/'.Str::uuid().'.'.$extension;
        $disk = config('whatsapp.media_disk', config('filesystems.default', 'public'));

        $stored = Storage::disk($disk)->put($filename, $bytes);

        if (! $stored) {
            Log::error('WhatsApp media store failed', ['media_id' => $mediaId, 'filename' => $filename]);

            return null;
        }

        if ($disk === 's3') {
            return $filename;
        }

        return Storage::disk($disk)->url($filename);
    }

    /**
     * Extract the relative storage path from any media URL, relative path, or legacy URL.
     */
    public function getRelativePath(?string $urlOrPath): ?string
    {
        if (empty($urlOrPath)) {
            return null;
        }

        $path = parse_url($urlOrPath, PHP_URL_PATH) ?: $urlOrPath;
        $path = ltrim((string) $path, '/');

        if (preg_match('~(?:^|/)(whatsapp(?:-media)?/.+)$~', $path, $matches)) {
            return $matches[1];
        }

        if (preg_match('~(?:^|/)(emails/.+)$~', $path, $matches)) {
            return $matches[1];
        }

        $prefixes = [
            'storage/',
            'dev/',
            (string) config('filesystems.disks.s3.bucket').'/dev/',
            (string) config('filesystems.disks.s3.bucket').'/',
        ];

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach ($prefixes as $p) {
                if ($p !== '' && str_starts_with($path, $p)) {
                    $path = substr($path, strlen($p));
                    $changed = true;
                }
            }
        }

        return ltrim($path, '/');
    }

    /**
     * Extract the S3 bucket name and relative path from any media URL or path.
     */
    public function extractBucketAndPath(?string $urlOrPath): array
    {
        if (empty($urlOrPath)) {
            return [null, null];
        }

        $bucket = null;
        $relativePath = $this->getRelativePath($urlOrPath);

        if (filter_var($urlOrPath, FILTER_VALIDATE_URL)) {
            $path = parse_url($urlOrPath, PHP_URL_PATH) ?: '';
            $path = ltrim((string) $path, '/');
            if (preg_match('~^([^/]+(?:-bucket)?)/(?:dev/)?(?:whatsapp(?:-media)?|emails)/~', $path, $m)) {
                $bucket = $m[1];
            }
        }

        return [$bucket ?: config('filesystems.disks.s3.bucket'), $relativePath];
    }

    /**
     * Get an S3 disk instance, dynamically configuring the bucket if different from default.
     */
    public function getS3Disk(?string $bucket = null)
    {
        $configuredBucket = config('filesystems.disks.s3.bucket');
        if (empty($bucket) || $bucket === $configuredBucket) {
            return Storage::disk('s3');
        }

        return Storage::build([
            'driver' => 's3',
            'key' => config('filesystems.disks.s3.key'),
            'secret' => config('filesystems.disks.s3.secret'),
            'region' => config('filesystems.disks.s3.region', 'garage'),
            'bucket' => $bucket,
            'endpoint' => config('filesystems.disks.s3.endpoint'),
            'use_path_style_endpoint' => config('filesystems.disks.s3.use_path_style_endpoint', true),
            'root' => '',
            'throw' => false,
        ]);
    }

    /**
     * Resolve a playable/viewable URL for media.
     * Generates a pre-signed SigV4 URL if on S3/Garage, or returns a local public URL.
     */
    public function resolveMediaUrl(?string $urlOrPath, int $minutes = 120): ?string
    {
        if (empty($urlOrPath)) {
            return null;
        }

        [$bucket, $relativePath] = $this->extractBucketAndPath($urlOrPath);

        // 1. Check S3 disk
        $s3Configured = ! empty(config('filesystems.disks.s3.key')) && (! empty(config('filesystems.disks.s3.bucket')) || ! empty($bucket));
        if ($s3Configured && $relativePath) {
            try {
                $s3Disk = $this->getS3Disk($bucket);

                $isExplicitS3Url = filter_var($urlOrPath, FILTER_VALIDATE_URL) && (
                    str_contains($urlOrPath, 's3') ||
                    (config('filesystems.disks.s3.endpoint') && str_contains($urlOrPath, (string) parse_url(config('filesystems.disks.s3.endpoint'), PHP_URL_HOST)))
                );

                $isS3Path = $isExplicitS3Url
                    || str_starts_with($relativePath, 'whatsapp-media/')
                    || str_starts_with($relativePath, 'whatsapp/')
                    || str_starts_with($relativePath, 'activities/')
                    || str_starts_with($relativePath, 'emails/')
                    || config('whatsapp.media_disk') === 's3'
                    || config('filesystems.default') === 's3';

                if ($isS3Path) {
                    return $s3Disk->temporaryUrl($relativePath, now()->addMinutes($minutes));
                }

                if ($s3Disk->exists($relativePath)) {
                    return $s3Disk->temporaryUrl($relativePath, now()->addMinutes($minutes));
                }
            } catch (\Throwable $e) {
                Log::debug('WhatsApp S3 temporaryUrl check: '.$e->getMessage());
            }
        }

        // 2. Check local public disk
        if ($relativePath) {
            try {
                if (Storage::disk('public')->exists($relativePath)) {
                    return Storage::disk('public')->url($relativePath);
                }
            } catch (\Throwable) {
                // Ignore local storage error
            }
        }

        // 3. Fallback: If original is a valid external URL that is NOT an unsigned private S3 URL
        if (filter_var($urlOrPath, FILTER_VALIDATE_URL)) {
            $isS3Url = str_contains($urlOrPath, 's3') || (config('filesystems.disks.s3.endpoint') && str_contains($urlOrPath, (string) parse_url(config('filesystems.disks.s3.endpoint'), PHP_URL_HOST)));
            if (! $isS3Url || str_contains($urlOrPath, 'X-Amz-Signature')) {
                return $urlOrPath;
            }
        }

        return null;
    }

    protected function extensionFromMime(?string $mime, string $type): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'audio/ogg' => 'ogg',
            'audio/mpeg' => 'mp3',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
        ];

        return $map[$mime] ?? match ($type) {
            'image' => 'jpg',
            'video' => 'mp4',
            'audio' => 'ogg',
            'document' => 'pdf',
            default => 'bin',
        };
    }
}
