<?php

namespace Webkul\WhatsAppTemplates\Http\Controllers;

use App\Services\TenancyManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Throwable;
use Webkul\WhatsApp\Services\WhatsAppService;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;
use Webkul\WhatsAppTemplates\Services\TemplateAiWriterService;

class TemplateController extends Controller
{
    public function __construct(
        protected WhatsAppService $whatsAppService,
        protected TemplateAiWriterService $aiWriter,
        protected TenancyManager $tenancy
    ) {}

    /**
     * Display the WhatsApp Templates page or return templates JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $templates = WhatsAppTemplate::orderByDesc('id')->get();

        if ($request->ajax()) {
            return response()->json([
                'data' => $templates,
                'count' => $templates->count(),
            ]);
        }

        return view('whatsapp_templates::admin.index', compact('templates'));
    }

    /**
     * Draft a Meta-compliant WhatsApp template using the configured AI provider.
     */
    public function aiGenerate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:5', 'max:1000'],
            'goal' => ['nullable', 'string', 'max:64'],
            'language' => ['nullable', 'string', 'max:32'],
            'tone' => ['nullable', 'string', 'max:32'],
            'variable_type' => ['nullable', 'in:number,name'],
            'existing_body' => ['nullable', 'string', 'max:1024'],
            'refine_instruction' => ['nullable', 'string', 'max:250'],
        ]);

        $tenantKey = $this->tenancy->tenant()?->slug ?: 'central';
        $userId = auth()->guard('user')->id() ?: $request->ip();
        $rateKey = "ai-template:{$tenantKey}:{$userId}";

        if (RateLimiter::tooManyAttempts($rateKey, 25)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return response()->json([
                'message' => "AI generation limit reached. Please try again in {$seconds} seconds.",
            ], 429);
        }

        RateLimiter::hit($rateKey, 3600);

        try {
            $draft = $this->aiWriter->generate([
                ...$validated,
                'business_name' => $this->tenancy->tenant()?->name ?: config('app.name', 'Our Team'),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => $draft,
        ]);
    }

    /**
     * Suggest short inline continuation words for the template message input.
     */
    public function aiAutocomplete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:4', 'max:1000'],
            'goal' => ['nullable', 'string', 'max:64'],
            'language' => ['nullable', 'string', 'max:32'],
            'tone' => ['nullable', 'string', 'max:32'],
        ]);

        $tenantKey = $this->tenancy->tenant()?->slug ?: 'central';
        $userId = auth()->guard('user')->id() ?: $request->ip();
        $rateKey = "ai-autocomplete:{$tenantKey}:{$userId}";

        if (RateLimiter::tooManyAttempts($rateKey, 120)) {
            return response()->json(['continuation' => '']);
        }

        RateLimiter::hit($rateKey, 3600);

        $cacheKey = 'wa-tpl-ac:'.md5(json_encode([
            $tenantKey,
            $validated['text'],
            $validated['goal'] ?? '',
            $validated['language'] ?? '',
            $validated['tone'] ?? '',
        ]));

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return response()->json(['continuation' => $cached]);
        }

        try {
            $continuation = $this->aiWriter->suggestContinuation([
                ...$validated,
                'business_name' => $this->tenancy->tenant()?->name ?: config('app.name', 'Our Car Showroom'),
            ]);
            if ($continuation !== '') {
                Cache::put($cacheKey, $continuation, 45);
            }
        } catch (Throwable) {
            $continuation = '';
        }

        return response()->json([
            'continuation' => $continuation,
        ]);
    }

    /**
     * Upload a sample media file (Image, Video, Document) for a template header.
     */
    public function uploadHeaderMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'media_type' => ['required', 'in:IMAGE,VIDEO,DOCUMENT'],
            'file' => ['required', 'file', 'max:25600'],
        ]);

        if (empty(config('whatsapp.access_token'))) {
            return response()->json([
                'message' => 'Meta WhatsApp Access Token must be configured before uploading header media.',
            ], 422);
        }

        $file = $validated['file'];
        $mediaType = $validated['media_type'];
        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: '');

        $allowedMimes = match ($mediaType) {
            'IMAGE' => ['image/jpeg', 'image/jpg', 'image/png'],
            'VIDEO' => ['video/mp4', 'video/3gpp'],
            'DOCUMENT' => ['application/pdf'],
        };

        if (! in_array(strtolower($mime), $allowedMimes, true)) {
            $expected = match ($mediaType) {
                'IMAGE' => 'JPEG or PNG image',
                'VIDEO' => 'MP4 or 3GP video',
                'DOCUMENT' => 'PDF document',
            };

            return response()->json([
                'message' => "Invalid file format for {$mediaType} header. Please upload a {$expected}.",
            ], 422);
        }

        $uploadResult = $this->whatsAppService->uploadTemplateHeaderMedia(
            $file->getRealPath(),
            $mime,
            (int) $file->getSize(),
            $file->getClientOriginalName()
        );

        if (empty($uploadResult['ok'])) {
            return response()->json([
                'message' => $uploadResult['message'] ?? 'Failed to upload template header media to Meta.',
            ], 422);
        }

        return response()->json([
            'handle' => $uploadResult['handle'],
            'filename' => $file->getClientOriginalName(),
            'media_type' => $mediaType,
        ]);
    }

    /**
     * Submit a new template request to Meta Cloud API.
     */
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'language' => ['required', 'string', 'max:32'],
            'category' => ['required', 'in:MARKETING,UTILITY,AUTHENTICATION'],
            'variable_type' => ['nullable', 'in:number,name'],
            'header_type' => ['nullable', 'in:NONE,TEXT,IMAGE,VIDEO,DOCUMENT'],
            'header_text' => ['nullable', 'string', 'max:60'],
            'header_sample' => ['nullable', 'string', 'max:255'],
            'header_media_handle' => ['nullable', 'string', 'max:1024'],
            'body' => ['required', 'string', 'max:1024'],
            'body_examples' => ['nullable', 'array'],
            'body_examples.*' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:60'],
            'buttons' => ['nullable', 'array', 'max:10'],
            'buttons.*.type' => ['required_with:buttons', 'in:QUICK_REPLY,URL,PHONE_NUMBER,COPY_CODE'],
            'buttons.*.text' => ['nullable', 'string', 'max:25'],
            'buttons.*.url' => ['nullable', 'string', 'max:2000'],
            'buttons.*.phone_number' => ['nullable', 'string', 'max:20'],
            'buttons.*.example' => ['nullable', 'string', 'max:255'],
        ], [
            'name.regex' => 'Template name must use lowercase letters, numbers, and underscores only (e.g. offer_update).',
        ]);

        if ($constraintError = $this->validateMetaTemplateRules($validated)) {
            return response()->json(['message' => $constraintError], 422);
        }

        $businessAccountId = config('whatsapp.business_account_id');
        $accessToken = config('whatsapp.access_token');

        if (empty($businessAccountId) || empty($accessToken)) {
            return response()->json([
                'message' => 'Meta WhatsApp Business Account ID and Access Token must be configured before submitting templates to Meta.',
            ], 422);
        }

        $bodyExamples = $validated['body_examples'] ?? [];
        $options = [
            'variable_type' => $validated['variable_type'] ?? 'number',
            'header_type' => $validated['header_type'] ?? 'NONE',
            'header_text' => $validated['header_text'] ?? '',
            'header_sample' => $validated['header_sample'] ?? '',
            'header_media_handle' => $validated['header_media_handle'] ?? '',
            'footer_text' => $validated['footer_text'] ?? '',
            'buttons' => $validated['buttons'] ?? [],
        ];

        $result = $this->whatsAppService->submitTemplate(
            $businessAccountId,
            $validated['name'],
            $validated['language'],
            $validated['category'],
            $validated['body'],
            $bodyExamples,
            $options
        );

        if (empty($result['ok'])) {
            $errorMessage = data_get($result, 'body.error.error_user_msg')
                ?: data_get($result, 'body.error.message')
                ?: 'Failed to submit template to Meta.';

            return response()->json([
                'message' => $errorMessage,
                'meta' => $result['body'] ?? null,
            ], 422);
        }

        $status = strtoupper((string) data_get($result, 'body.status', 'PENDING'));
        $storedComponents = $result['submitted_components'] ?? [[
            'type' => 'BODY',
            'text' => $validated['body'],
        ]];

        $template = WhatsAppTemplate::updateOrCreate(
            [
                'name' => $validated['name'],
                'language' => $validated['language'],
            ],
            [
                'meta_template_id' => data_get($result, 'body.id'),
                'category' => $validated['category'],
                'status' => $status,
                'rejected_reason' => $this->normalizeRejectedReason(
                    data_get($result, 'body.rejected_reason'),
                    $status
                ),
                'body' => $validated['body'],
                'components' => $storedComponents,
                'synced_at' => now(),
            ]
        );

        $templates = WhatsAppTemplate::orderByDesc('id')->get();

        return response()->json([
            'data' => $template,
            'templates' => $templates,
            'count' => $templates->count(),
            'message' => trans('whatsapp_templates::app.index.modal.submit-success'),
        ]);
    }

    /**
     * Sync templates from Meta Business Manager into the workspace database.
     */
    public function sync(): JsonResponse
    {
        $businessAccountId = config('whatsapp.business_account_id');
        $accessToken = config('whatsapp.access_token');

        if (empty($businessAccountId) || empty($accessToken)) {
            return response()->json([
                'message' => 'Meta WhatsApp Business Account ID and Access Token must be configured before syncing templates from Meta.',
            ], 422);
        }

        $result = $this->whatsAppService->fetchTemplates($businessAccountId);

        if (empty($result['ok'])) {
            $errorMessage = data_get($result, 'body.error.error_user_msg')
                ?: data_get($result, 'body.error.message')
                ?: 'Failed to fetch templates from Meta.';

            return response()->json([
                'message' => $errorMessage,
                'meta' => $result['body'] ?? null,
            ], 422);
        }

        $items = data_get($result, 'body.data', []);
        $now = now();

        foreach ($items as $item) {
            if (empty($item['name'])) {
                continue;
            }

            $components = $item['components'] ?? [];
            $bodyText = collect($components)
                ->firstWhere('type', 'BODY')['text'] ?? null;
            $status = strtoupper((string) ($item['status'] ?? 'PENDING'));

            WhatsAppTemplate::updateOrCreate(
                [
                    'name' => $item['name'],
                    'language' => $item['language'] ?? 'en_US',
                ],
                [
                    'meta_template_id' => $item['id'] ?? null,
                    'category' => $item['category'] ?? 'MARKETING',
                    'status' => $status,
                    'rejected_reason' => $this->normalizeRejectedReason($item['rejected_reason'] ?? null, $status),
                    'body' => $bodyText,
                    'components' => $components,
                    'synced_at' => $now,
                ]
            );
        }

        $templates = WhatsAppTemplate::orderByDesc('id')->get();

        return response()->json([
            'data' => $templates,
            'count' => $templates->count(),
            'message' => trans('whatsapp_templates::app.index.modal.sync-success'),
        ]);
    }

    /**
     * Validate Meta template component constraints before hitting the Graph API.
     *
     * @param  array<string, mixed>  $validated
     */
    protected function validateMetaTemplateRules(array $validated): ?string
    {
        $headerType = strtoupper((string) ($validated['header_type'] ?? 'NONE'));
        $headerText = trim((string) ($validated['header_text'] ?? ''));
        $headerHandle = trim((string) ($validated['header_media_handle'] ?? ''));
        $footerText = trim((string) ($validated['footer_text'] ?? ''));
        $buttons = $validated['buttons'] ?? [];

        if ($headerType === 'TEXT' && $headerText === '') {
            return 'Header text is required when Header type is set to Text.';
        }

        if ($headerType === 'TEXT' && preg_match_all('/\{\{[^}]+\}\}/', $headerText, $matches) && count($matches[0]) > 1) {
            return 'Meta allows at most 1 variable inside the Header text.';
        }

        if (in_array($headerType, ['IMAGE', 'VIDEO', 'DOCUMENT'], true) && $headerHandle === '') {
            return "Please upload a sample {$headerType} file for the Header before submitting.";
        }

        if ($footerText !== '' && preg_match('/\{\{[^}]+\}\}/', $footerText)) {
            return 'Meta does not allow variables ({{...}}) inside the Footer.';
        }

        $counts = ['URL' => 0, 'PHONE_NUMBER' => 0, 'COPY_CODE' => 0];
        foreach ($buttons as $idx => $btn) {
            $type = strtoupper((string) ($btn['type'] ?? ''));
            $label = trim((string) ($btn['text'] ?? ''));

            if ($type !== 'COPY_CODE' && $label === '') {
                return 'Button #'.($idx + 1).' requires button text.';
            }

            if ($type === 'URL') {
                $counts['URL']++;
                $url = trim((string) ($btn['url'] ?? ''));
                if ($url === '' || ! preg_match('#^https?://#i', $url)) {
                    return 'Visit Website button #'.($idx + 1).' requires a valid http(s) URL.';
                }
            } elseif ($type === 'PHONE_NUMBER') {
                $counts['PHONE_NUMBER']++;
                if (trim((string) ($btn['phone_number'] ?? '')) === '') {
                    return 'Call Phone Number button #'.($idx + 1).' requires a phone number (e.g. +919876543210).';
                }
            } elseif ($type === 'COPY_CODE') {
                $counts['COPY_CODE']++;
                if (trim((string) ($btn['example'] ?? '')) === '') {
                    return 'Copy Offer Code button requires a sample coupon code.';
                }
            }
        }

        if ($counts['URL'] > 2) {
            return 'Meta allows a maximum of 2 Visit Website (URL) buttons.';
        }

        if ($counts['PHONE_NUMBER'] > 1) {
            return 'Meta allows a maximum of 1 Call Phone Number button.';
        }

        if ($counts['COPY_CODE'] > 1) {
            return 'Meta allows a maximum of 1 Copy Offer Code button.';
        }

        return null;
    }

    /**
     * Normalize Meta's rejected_reason value into a clean nullable string.
     */
    protected function normalizeRejectedReason(mixed $reason, string $status): ?string
    {
        if (in_array($status, ['APPROVED', 'PENDING'], true)) {
            return null;
        }

        $value = trim((string) $reason);

        if ($value === '' || strtoupper($value) === 'NONE') {
            return null;
        }

        return $value;
    }

    /**
     * Global Mega Search endpoint for WhatsApp templates.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('query', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $like = '%'.addcslashes($query, '%_\\').'%';

        $templates = WhatsAppTemplate::query()
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('body', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('status', 'like', $like);
            })
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'name', 'category', 'language', 'status', 'body', 'synced_at']);

        return response()->json([
            'data' => $templates->map(fn (WhatsAppTemplate $tpl) => [
                'id'       => $tpl->id,
                'name'     => $tpl->name,
                'category' => $tpl->category,
                'language' => $tpl->language,
                'status'   => $tpl->status,
                'body'     => $tpl->body,
            ])->values(),
        ]);
    }
}
