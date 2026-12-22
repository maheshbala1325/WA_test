<?php

namespace Webkul\WhatsApp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Activity\Repositories\FileRepository;
use Webkul\Admin\Models\CrmNotification;
use Webkul\Contact\Models\Person;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Stage;
use Webkul\WhatsApp\Models\WhatsAppMessage;
use Webkul\WhatsApp\Services\WhatsAppMediaService;
use Webkul\WhatsApp\Services\WhatsAppService;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;
use Webkul\WhatsAppBroadcast\Services\TemplateComponentBuilder;

class ChatController extends Controller
{
    public function __construct(protected WhatsAppService $whatsAppService) {}

    /**
     * Display WhatsApp chat dashboard or return conversation list via AJAX.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $messages = WhatsAppMessage::orderBy('created_at', 'desc')->get();

            // Group all messages strictly by 10-digit phone number
            $grouped = $messages->groupBy(function ($msg) {
                $raw = $msg->direction === 'inbound' ? $msg->from_number : $msg->to_number;
                $clean = preg_replace('/\D/', '', (string) $raw);

                return strlen($clean) >= 10 ? substr($clean, -10) : ($clean ?: 'unknown');
            });

            $conversations = $grouped->map(function ($msgs, $phone10) {
                $lastMsg = $msgs->first();
                $firstWithLead = $msgs->firstWhere('lead_id', '!=', null);
                $firstWithPerson = $msgs->firstWhere('person_id', '!=', null);

                $leadId = $firstWithLead?->lead_id;
                $personId = $firstWithPerson?->person_id;

                $person = $personId ? Person::find($personId) : null;
                if (! $person && ! empty($phone10) && $phone10 !== 'unknown') {
                    $person = Person::where('contact_numbers', 'like', "%{$phone10}%")->first();
                }

                $lead = $leadId ? Lead::find($leadId) : null;
                if (! $lead && $person) {
                    $lead = Lead::where('person_id', $person->id)->latest()->first();
                }

                $rawPhone = $lastMsg->direction === 'inbound' ? $lastMsg->from_number : $lastMsg->to_number;
                $displayName = $person?->name ?? $lead?->title ?? $rawPhone;

                return [
                    'phone_number' => $rawPhone,
                    'phone_10' => $phone10,
                    'lead_id' => $lead?->id ?? $leadId,
                    'lead_title' => $lead?->title,
                    'person_id' => $person?->id ?? $personId,
                    'contact_name' => $displayName,
                    'last_message' => $lastMsg?->body ?: ($lastMsg?->type ? '['.ucfirst($lastMsg->type).']' : ''),
                    'last_time' => $lastMsg?->created_at ? $lastMsg->created_at->diffForHumans() : '',
                    'last_status' => $lastMsg?->status,
                    'direction' => $lastMsg?->direction,
                    'total_messages' => $msgs->count(),
                ];
            })->values();

            return response()->json([
                'data' => $conversations,
            ]);
        }

        $approvedTemplates = WhatsAppTemplate::whereRaw('UPPER(status) = ?', ['APPROVED'])
            ->orderBy('name')
            ->get(['id', 'name', 'language', 'category', 'status', 'body', 'components']);

        return view('whatsapp::admin.index', [
            'approvedTemplates' => $approvedTemplates,
        ]);
    }

    /**
     * Get message thread for a specific conversation (by phone number or lead_id).
     */
    public function thread(Request $request, ?int $leadId = null): JsonResponse
    {
        $leadId = $leadId ?: $request->query('lead_id');
        $phone = $request->query('phone');
        $cleanPhone = $phone ? preg_replace('/\D/', '', (string) $phone) : '';
        $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;

        $query = WhatsAppMessage::query();

        if ($leadId) {
            $lead = Lead::find($leadId);
            $personPhone10 = null;
            if ($lead && $lead->person && ! empty($lead->person->contact_numbers)) {
                $rawP = $lead->person->contact_numbers[0]['value'] ?? null;
                $cleanP = $rawP ? preg_replace('/\D/', '', (string) $rawP) : '';
                $personPhone10 = strlen($cleanP) >= 10 ? substr($cleanP, -10) : null;
            }

            $wonStageIds = Stage::where('code', 'won')->pluck('id')->toArray();
            $lostStageIds = Stage::where('code', 'lost')->pluck('id')->toArray();
            $closedStageIds = array_map('intval', array_merge($wonStageIds, $lostStageIds));
            $isClosed = $lead && (in_array((int) $lead->lead_pipeline_stage_id, $closedStageIds, true) || ! empty($lead->closed_at));

            if ($isClosed) {
                // Closed leads strictly isolate their own messages, never showing messages from newer leads
                $query->where('lead_id', $leadId);
            } else {
                $query->where(function ($q) use ($leadId, $personPhone10) {
                    $q->where('lead_id', $leadId);
                    if ($personPhone10) {
                        $q->orWhere('from_number', 'like', "%{$personPhone10}%")
                            ->orWhere('to_number', 'like', "%{$personPhone10}%");
                    }
                });
            }
        } elseif (! empty($phone10)) {
            $query->where(function ($q) use ($phone10) {
                $q->where('from_number', 'like', "%{$phone10}%")
                    ->orWhere('to_number', 'like', "%{$phone10}%");
            });
        }

        $inboundQuery = clone $query;
        $inboundIds = $inboundQuery->where('direction', 'inbound')->where('status', 'received')->pluck('id');
        if ($inboundIds->isNotEmpty()) {
            WhatsAppMessage::whereIn('id', $inboundIds)->update(['status' => 'read']);

            $userId = auth()->guard('user')->id();
            if ($userId && $leadId) {
                CrmNotification::where('user_id', $userId)
                    ->where('related_id', $leadId)
                    ->where('type', 'whatsapp_received')
                    ->where('is_read', false)
                    ->update(['is_read' => true, 'read_at' => now()]);
            }
        }

        $mediaService = app(WhatsAppMediaService::class);
        $messages = $query->orderBy('created_at', 'asc')->get()->map(function ($msg) use ($mediaService) {
            $data = $msg->toArray();
            if ($msg->media_url || in_array($msg->type, ['image', 'document', 'audio', 'video'], true)) {
                $data['media_stream_url'] = route('admin.whatsapp.media', $msg->id);

                $resolvedUrl = $mediaService->resolveMediaUrl($msg->media_url);
                if ($resolvedUrl) {
                    $data['media_url'] = $resolvedUrl;
                }
            }

            return $data;
        });

        return response()->json([
            'data' => $messages,
        ]);
    }

    /**
     * Stream media file for a WhatsApp message.
     * Automatically self-heals from Meta API if local cached file is missing.
     */
    public function media(int $id, WhatsAppMediaService $mediaService)
    {
        $message = WhatsAppMessage::findOrFail($id);

        // 1. Check if media exists and can be resolved (Garage S3 pre-signed URL or local disk)
        if (! empty($message->media_url)) {
            $resolvedUrl = $mediaService->resolveMediaUrl($message->media_url);

            if ($resolvedUrl) {
                if (filter_var($resolvedUrl, FILTER_VALIDATE_URL)) {
                    return redirect()->away($resolvedUrl);
                }

                $relativePath = $mediaService->getRelativePath($message->media_url);
                $candidatePaths = [
                    Storage::disk('public')->path($relativePath),
                    public_path('storage/'.$relativePath),
                    storage_path('app/public/'.$relativePath),
                    public_path($relativePath),
                ];

                foreach ($candidatePaths as $candidate) {
                    if (file_exists($candidate) && is_file($candidate)) {
                        $mime = mime_content_type($candidate) ?: 'application/octet-stream';

                        return response()->file($candidate, [
                            'Content-Type' => $mime,
                            'Cache-Control' => 'public, max-age=86400',
                        ]);
                    }
                }
            }
        }

        // 2. Self-healing fallback: If local file or S3 file is missing, re-fetch from Meta using media_id in raw_payload
        $rawMediaId = data_get($message->raw_payload, "{$message->type}.id")
            ?? data_get($message->raw_payload, 'id');

        if ($rawMediaId && in_array($message->type, ['image', 'video', 'audio', 'document'], true)) {
            $newMediaUrl = $mediaService->fetchAndStore($rawMediaId, $message->type);
            if ($newMediaUrl) {
                $message->update(['media_url' => $newMediaUrl]);

                $freshUrl = $mediaService->resolveMediaUrl($newMediaUrl);
                if ($freshUrl) {
                    if (filter_var($freshUrl, FILTER_VALIDATE_URL)) {
                        return redirect()->away($freshUrl);
                    }

                    $rel = $mediaService->getRelativePath($newMediaUrl);
                    $candidate = Storage::disk('public')->path($rel);
                    if (file_exists($candidate) && is_file($candidate)) {
                        $mime = mime_content_type($candidate) ?: 'application/octet-stream';

                        return response()->file($candidate, [
                            'Content-Type' => $mime,
                            'Cache-Control' => 'public, max-age=86400',
                        ]);
                    }
                }
            }
        }

        // 3. Fallback: If external media URL exists
        if (! empty($message->media_url) && filter_var($message->media_url, FILTER_VALIDATE_URL)) {
            $isS3Url = str_contains($message->media_url, 's3') || (config('filesystems.disks.s3.endpoint') && str_contains($message->media_url, (string) parse_url(config('filesystems.disks.s3.endpoint'), PHP_URL_HOST)));

            // If it is a pre-signed URL or a non-S3 external URL, redirect directly
            if (! $isS3Url || str_contains($message->media_url, 'X-Amz-Signature')) {
                return redirect()->away($message->media_url);
            }

            // If it is an un-signed S3 URL, generate fresh temporary pre-signed URL and redirect
            [$bucket, $rel] = $mediaService->extractBucketAndPath($message->media_url);
            if ($rel) {
                try {
                    $s3Disk = $mediaService->getS3Disk($bucket);

                    return redirect()->away($s3Disk->temporaryUrl($rel, now()->addMinutes(120)));
                } catch (\Throwable) {
                    // Ignore S3 error and proceed to placeholder/404
                }
            }
        }

        // 4. Return clean placeholder if image was wiped across past server restarts
        if ($message->type === 'image') {
            $name = htmlspecialchars($message->body ?: 'Image');
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="200" viewBox="0 0 300 200" fill="#f0f2f5"><rect width="300" height="200" rx="12" fill="#e2e8f0"/><path d="M120 85a15 15 0 1 0 0-30 15 15 0 0 0 0 30zm-40 65h160l-45-60-35 45-25-30-55 45z" fill="#94a3b8"/><text x="150" y="170" font-family="sans-serif" font-size="12" font-weight="600" fill="#64748b" text-anchor="middle">'.$name.'</text></svg>';

            return response($svg, 200, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'no-cache',
            ]);
        }

        abort(404, 'Media not found');
    }

    /**
     * Send an outbound WhatsApp message (text or template).
     */
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lead_id' => 'nullable|integer',
            'to' => 'required|string',
            'country_code' => 'nullable|string|max:6',
            'body' => 'nullable|string',
            'type' => 'nullable|string|in:text,template,image,document,audio,video',
            'template_name' => 'nullable|string',
            'language_code' => 'nullable|string|max:20',
            'template_params' => 'nullable|array',
            'template_components' => 'nullable|array',
            'file' => 'nullable|file|max:51200',
        ]);

        $type = $data['type'] ?? 'text';
        $countryCode = $data['country_code'] ?? null;
        $normalizedTo = $this->whatsAppService->normalizeNumber($data['to'], $countryCode);
        $cleanTo = preg_replace('/\D/', '', $normalizedTo);

        // Pre-validation: E.164 phone numbers must be between 7 and 15 digits
        if (strlen($cleanTo) < 7 || strlen($cleanTo) > 15) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid phone number format. Please provide a valid mobile number with country code (between 7 and 15 digits).',
            ], 422);
        }

        // India-specific constraint: Indian mobile numbers must be exactly 10 digits (12 digits including country code 91)
        if (($countryCode === '91' || (str_starts_with($cleanTo, '91') && strlen($cleanTo) <= 12)) && strlen($cleanTo) !== 12) {
            return response()->json([
                'ok' => false,
                'message' => 'Indian mobile numbers must be exactly 10 digits.',
            ], 422);
        }

        $isIndian = str_starts_with($cleanTo, '91') && strlen($cleanTo) === 12;
        $phone10 = $isIndian ? substr($cleanTo, -10) : (strlen($cleanTo) >= 10 ? substr($cleanTo, -10) : $cleanTo);
        $contactNumberToSave = $isIndian ? $phone10 : '+'.$cleanTo;

        $mediaUrl = null;
        $body = $data['body'] ?? '';

        $leadId = $data['lead_id'] ?? null;
        $personId = null;
        $updatedContactNumber = null;

        if ($leadId) {
            $lead = Lead::find($leadId);

            if ($lead && $lead->person_id) {
                // Prevent duplicate collision: check if phone number already belongs to another Contact / Person
                $searchPattern = $isIndian ? $phone10 : $cleanTo;
                $conflictingPerson = Person::where('id', '!=', $lead->person_id)
                    ->where('contact_numbers', 'like', "%{$searchPattern}%")
                    ->first();

                if ($conflictingPerson) {
                    $code = $conflictingPerson->contact_code ? " ({$conflictingPerson->contact_code})" : " (ID #{$conflictingPerson->id})";

                    return response()->json([
                        'ok' => false,
                        'message' => "This phone number (+{$normalizedTo}) is already associated with contact '{$conflictingPerson->name}'{$code}. Cannot assign it to this lead.",
                    ], 422);
                }

                $personId = $lead->person_id;

                // Auto-save phone number to the contact person if not already present
                $person = $lead->person;
                if ($person) {
                    $numbers = $person->contact_numbers ?? [];
                    if (! is_array($numbers)) {
                        $numbers = [];
                    }

                    $hasPhone = false;
                    $modified = false;
                    foreach ($numbers as $idx => $item) {
                        $val = is_array($item) ? ($item['value'] ?? '') : (string) $item;
                        $valClean = ltrim(preg_replace('/\D/', '', $val), '0');

                        $matchesCurrent = false;
                        if ($isIndian) {
                            $itemP10 = null;
                            if (preg_match('/^(?:91)*([6-9]\d{9})$/', $valClean, $m)) {
                                $itemP10 = $m[1];
                            } else {
                                $itemP10 = strlen($valClean) >= 10 ? substr($valClean, -10) : $valClean;
                            }
                            $matchesCurrent = ($itemP10 === $phone10);
                        } else {
                            $matchesCurrent = ($valClean === $cleanTo || str_ends_with($valClean, $cleanTo) || str_ends_with($cleanTo, $valClean));
                        }

                        if ($matchesCurrent) {
                            $hasPhone = true;
                            // Clean up existing contact number if needed
                            if ($val !== $contactNumberToSave) {
                                if (is_array($item)) {
                                    $numbers[$idx]['value'] = $contactNumberToSave;
                                } else {
                                    $numbers[$idx] = ['value' => $contactNumberToSave, 'label' => 'whatsapp'];
                                }
                                $modified = true;
                                $updatedContactNumber = $contactNumberToSave;
                            }
                            break;
                        }
                    }

                    if (! $hasPhone) {
                        $numbers[] = [
                            'value' => $contactNumberToSave,
                            'label' => 'whatsapp',
                        ];
                        $modified = true;
                        $updatedContactNumber = $contactNumberToSave;
                    }

                    if ($modified) {
                        $person->contact_numbers = $numbers;
                        $person->save();
                    }
                }
            }
        } elseif (! empty($phone10)) {
            $searchPattern = $isIndian ? $phone10 : $cleanTo;
            $person = Person::where('contact_numbers', 'like', "%{$searchPattern}%")->first();
            if ($person) {
                $personId = $person->id;
            }
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $mime = $file->getMimeType();
            $clientType = $data['type'] ?? $request->input('type');
            $origName = strtolower($file->getClientOriginalName());

            if ($clientType === 'audio' || str_starts_with($origName, 'voice_') || str_starts_with($mime, 'audio/')) {
                $type = 'audio';
                // Meta Cloud API requires audio/ogg, audio/mp4, audio/aac for audio messages
                if (! in_array($mime, ['audio/ogg', 'audio/mp4', 'audio/aac', 'audio/mpeg', 'audio/amr'], true)) {
                    $mime = 'audio/ogg';
                }
            } elseif (str_starts_with($mime, 'image/')) {
                $type = 'image';
            } elseif (str_starts_with($mime, 'video/')) {
                $type = 'video';
            } else {
                $type = 'document';
            }

            $disk = config('whatsapp.media_disk', config('filesystems.default', 'public'));
            $path = $file->store('whatsapp-media/'.date('Y/m/d'), $disk);
            $mediaUrl = $disk === 's3' ? $path : asset('storage/'.$path);
            $localFullPath = $file->getRealPath();

            // Convert WebM audio to OGG Opus for Meta compatibility
            if ($type === 'audio' && (str_ends_with(strtolower($file->getClientOriginalName()), '.webm') || str_ends_with(strtolower($localFullPath), '.webm'))) {
                $oggPath = tempnam(sys_get_temp_dir(), 'wa_voice_').'.ogg';
                $escapedInput = escapeshellarg($localFullPath);
                $escapedOutput = escapeshellarg($oggPath);

                // Transcode using FFmpeg
                exec("ffmpeg -y -i {$escapedInput} -c:a libopus {$escapedOutput} 2>&1", $output, $returnCode);

                if ($returnCode === 0 && file_exists($oggPath)) {
                    $localFullPath = $oggPath;
                    $mime = 'audio/ogg';
                    $oggBytes = file_get_contents($oggPath);
                    $path = 'whatsapp-media/'.date('Y/m/d').'/'.Str::uuid().'.ogg';
                    Storage::disk($disk)->put($path, $oggBytes);
                    $mediaUrl = $disk === 's3' ? $path : asset('storage/'.$path);
                } else {
                    Log::warning('FFmpeg WhatsApp voice conversion failed', ['output' => $output]);
                }
            }

            // 1. Attempt direct binary upload to Meta
            $mediaId = $this->whatsAppService->uploadMedia($localFullPath, $mime);

            if ($mediaId) {
                $result = $this->whatsAppService->sendMediaById(
                    $normalizedTo,
                    $type,
                    $mediaId,
                    $body ?: $file->getClientOriginalName()
                );
            } else {
                // 2. Fallback to presigned link if direct upload was unavailable
                $publicOrSignedUrl = app(WhatsAppMediaService::class)->resolveMediaUrl($path) ?: $mediaUrl;
                $result = $this->whatsAppService->sendMedia(
                    $normalizedTo,
                    $type,
                    $publicOrSignedUrl,
                    $body ?: $file->getClientOriginalName()
                );
            }

            // 3. If audio sending failed due to codec restriction, retry as document
            if (! $result['ok'] && $type === 'audio') {
                $fallbackMime = 'application/octet-stream';
                $documentMediaId = $this->whatsAppService->uploadMedia($localFullPath, $fallbackMime);
                if ($documentMediaId) {
                    $result = $this->whatsAppService->sendMediaById(
                        $normalizedTo,
                        'document',
                        $documentMediaId,
                        $file->getClientOriginalName()
                    );
                } else {
                    $publicOrSignedUrl = app(WhatsAppMediaService::class)->resolveMediaUrl($path) ?: $mediaUrl;
                    $result = $this->whatsAppService->sendMedia(
                        $normalizedTo,
                        'document',
                        $publicOrSignedUrl,
                        $file->getClientOriginalName()
                    );
                }

                if ($result['ok']) {
                    $type = 'audio';
                }
            }

            if (! $body) {
                $body = $file->getClientOriginalName();
            }
        } elseif ($type === 'template') {
            $templateName = trim((string) ($data['template_name'] ?? ''));

            if ($templateName === '') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Please select or enter an approved template name.',
                ], 422);
            }

            $requestedLang = filled($data['language_code'] ?? null)
                ? trim((string) $data['language_code'])
                : null;

            $template = ($requestedLang
                ? WhatsAppTemplate::where('name', $templateName)->where('language', $requestedLang)->first()
                : null)
                ?? WhatsAppTemplate::where('name', $templateName)->whereRaw('UPPER(status) = ?', ['APPROVED'])->first()
                ?? WhatsAppTemplate::where('name', $templateName)->first();

            $languageCode = $requestedLang ?: ($template?->language ?: 'en_US');

            $sendComponents = app(TemplateComponentBuilder::class)->build(
                $template,
                $data['template_params'] ?? [],
                $data['template_components'] ?? []
            );

            $result = $this->whatsAppService->sendTemplate(
                $normalizedTo,
                $templateName,
                $languageCode,
                $sendComponents
            );

            $body = $this->formatTemplateMessageBody(
                $template,
                $templateName,
                $data['template_params'] ?? []
            );
        } else {
            $result = $this->whatsAppService->sendText($normalizedTo, $body);
        }

        $message = WhatsAppMessage::create([
            'lead_id' => $leadId,
            'person_id' => $personId,
            'wa_message_id' => data_get($result, 'body.messages.0.id'),
            'direction' => 'outbound',
            'from_number' => config('whatsapp.phone_number_id', 'system'),
            'to_number' => $normalizedTo,
            'type' => $type,
            'body' => $body,
            'media_url' => $mediaUrl,
            'status' => $result['ok'] ? 'pending' : 'failed',
            'raw_payload' => data_get($result, 'body'),
            'sent_at' => now(),
        ]);

        if ($leadId && $result['ok']) {
            $snippet = mb_strimwidth($body ?: ($type.' attachment'), 0, 60, '...');
            $activity = app(ActivityRepository::class)->create([
                'title' => "💬 WhatsApp Message: {$snippet}",
                'type' => 'whatsapp',
                'comment' => "<strong>WhatsApp sent to +{$normalizedTo}:</strong><br>".nl2br(e($body ?: "[{$type}]")),
                'additional' => json_encode(['wa_message_id' => $message->wa_message_id, 'to' => $normalizedTo, 'direction' => 'outbound']),
                'schedule_from' => now(),
                'schedule_to' => now(),
                'is_done' => 1,
                'user_id' => auth()->id() ?: 1,
            ]);

            if (method_exists($activity, 'leads')) {
                $activity->leads()->syncWithoutDetaching([$leadId]);
            }

            if ($personId && method_exists($activity, 'persons')) {
                $activity->persons()->syncWithoutDetaching([$personId]);
            }

            if ($mediaUrl && ! empty($activity->id)) {
                try {
                    $origName = $file ? $file->getClientOriginalName() : 'attachment';
                    $storePath = app(WhatsAppMediaService::class)->getRelativePath($mediaUrl) ?: $mediaUrl;
                    app(FileRepository::class)->create([
                        'name' => $origName,
                        'path' => $storePath,
                        'activity_id' => $activity->id,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Failed linking outbound WhatsApp media to activity files', ['error' => $e->getMessage()]);
                }
            }
        }

        $messageData = $message->toArray();
        $resolvedUrl = app(WhatsAppMediaService::class)->resolveMediaUrl($message->media_url);
        if ($resolvedUrl) {
            $messageData['media_url'] = $resolvedUrl;
        }
        $messageData['media_stream_url'] = route('admin.whatsapp.media', $message->id);

        return response()->json([
            'ok' => $result['ok'],
            'message' => $messageData,
            'error' => ! $result['ok']
                ? (data_get($result, 'body.error.error_user_msg')
                    ?: data_get($result, 'body.error.message')
                    ?: ($result['error'] ?? 'Failed to send WhatsApp message.'))
                : null,
            'updated_contact_number' => $updatedContactNumber,
        ], $result['ok'] ? 200 : 422);
    }

    /**
     * Format a readable chat log body for a sent template message.
     */
    protected function formatTemplateMessageBody(?WhatsAppTemplate $template, string $templateName, array $templateParams = []): string
    {
        $bodyText = trim((string) ($template?->body ?? ''));
        if ($bodyText === '') {
            return 'Template: '.$templateName;
        }

        $bodyParams = is_array($templateParams['body'] ?? null) ? $templateParams['body'] : [];
        if (! empty($bodyParams)) {
            $bodyText = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function ($matches) use ($bodyParams) {
                $key = $matches[1];

                return array_key_exists($key, $bodyParams) && trim((string) $bodyParams[$key]) !== ''
                    ? trim((string) $bodyParams[$key])
                    : $matches[0];
            }, $bodyText) ?: $bodyText;
        }

        return "Template ({$templateName}):\n{$bodyText}";
    }

    /**
     * Global Mega Search endpoint for WhatsApp conversations.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('query', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $like = '%'.addcslashes($query, '%_\\').'%';

        // Match customer names/numbers first so searching by name finds their chat even if Person is not linked.
        $customerByPeer = [];
        $matchedCustomerPeers = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('customers')) {
            $customers = \Illuminate\Support\Facades\DB::table('customers')
                ->select(['name', 'mobile_number'])
                ->whereNotNull('mobile_number')
                ->get();

            $lowerQuery = mb_strtolower($query);
            foreach ($customers as $c) {
                $digits = preg_replace('/\D+/', '', (string) $c->mobile_number);
                if ($digits === '') {
                    continue;
                }
                $peer10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
                if (! isset($customerByPeer[$peer10])) {
                    $customerByPeer[$peer10] = (string) $c->name;
                }
                if (
                    str_contains(mb_strtolower((string) $c->name), $lowerQuery)
                    || str_contains((string) $c->mobile_number, $query)
                ) {
                    $matchedCustomerPeers[] = $peer10;
                }
            }
        }

        $matchedCustomerPeers = array_values(array_unique($matchedCustomerPeers));

        $msgQuery = WhatsAppMessage::query()
            ->where(function ($q) use ($like, $matchedCustomerPeers) {
                $q->where('from_number', 'like', $like)
                    ->orWhere('to_number', 'like', $like)
                    ->orWhere('body', 'like', $like);

                foreach ($matchedCustomerPeers as $peer) {
                    $q->orWhere('from_number', 'like', "%{$peer}%")
                        ->orWhere('to_number', 'like', "%{$peer}%");
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $grouped = $msgQuery->groupBy(function ($msg) {
            $raw = $msg->direction === 'inbound' ? $msg->from_number : $msg->to_number;
            $clean = preg_replace('/\D/', '', (string) $raw);

            return strlen($clean) >= 10 ? substr($clean, -10) : ($clean ?: 'unknown');
        });

        $items = $grouped->take(10)->map(function ($msgs, $phone10) use ($customerByPeer) {
            $lastMsg = $msgs->first();
            $rawPhone = $lastMsg->direction === 'inbound' ? $lastMsg->from_number : $lastMsg->to_number;
            $displayName = $customerByPeer[$phone10] ?? null;

            if (! $displayName && ! empty($lastMsg->person_id)) {
                $displayName = Person::where('id', $lastMsg->person_id)->value('name');
            }

            return [
                'phone_10'     => $phone10,
                'phone_number' => (string) $rawPhone,
                'contact_name' => $displayName ?: (string) $rawPhone,
                'last_message' => $lastMsg->body ?: ($lastMsg->type ? '['.ucfirst($lastMsg->type).']' : ''),
                'last_time'    => $lastMsg->created_at ? $lastMsg->created_at->diffForHumans() : '',
                'direction'    => $lastMsg->direction,
            ];
        })->values();

        return response()->json(['data' => $items]);
    }
}
