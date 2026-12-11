<?php

namespace Webkul\WhatsAppBroadcast\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Webkul\CustomerDatabase\Models\Customer;
use Webkul\WhatsApp\Services\WhatsAppService;
use Webkul\WhatsAppBroadcast\Jobs\ProcessWhatsAppBroadcastJob;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;

class BroadcastController extends Controller
{
    public function __construct(protected WhatsAppService $whatsAppService) {}

    /**
     * Display the WhatsApp Broadcast dashboard or return campaigns JSON.
     */
    public function index(): View|JsonResponse
    {
        $campaigns = WhatsAppBroadcastCampaign::orderByDesc('id')->get();
        $templates = WhatsAppTemplate::orderByDesc('id')->get();
        $customerCount = Customer::count();

        if (request()->ajax()) {
            return response()->json([
                'campaigns' => $campaigns,
                'templates' => $templates,
                'templates_count' => $templates->count(),
                'customer_count' => $customerCount,
            ]);
        }

        return view('whatsapp_broadcast::admin.index', compact(
            'campaigns',
            'templates',
            'customerCount'
        ));
    }

    /**
     * List stored templates.
     */
    public function templates(): JsonResponse
    {
        $templates = WhatsAppTemplate::orderByDesc('id')->get();

        return response()->json([
            'data' => $templates,
            'count' => $templates->count(),
        ]);
    }

    /**
     * Submit a new template request to Meta Cloud API.
     */
    public function submitTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'language' => ['required', 'string', 'max:32'],
            'category' => ['required', 'in:MARKETING,UTILITY,AUTHENTICATION'],
            'body' => ['required', 'string', 'max:1024'],
        ], [
            'name.regex' => 'Template name must use lowercase letters, numbers, and underscores only (e.g. offer_update).',
        ]);

        $businessAccountId = config('whatsapp.business_account_id');
        $accessToken = config('whatsapp.access_token');

        if (empty($businessAccountId) || empty($accessToken)) {
            return response()->json([
                'message' => 'Meta WhatsApp Business Account ID (WHATSAPP_BUSINESS_ACCOUNT_ID) and Access Token (WHATSAPP_ACCESS_TOKEN) must be configured in .env before submitting templates to Meta.',
            ], 422);
        }

        $result = $this->whatsAppService->submitTemplate(
            $businessAccountId,
            $validated['name'],
            $validated['language'],
            $validated['category'],
            $validated['body']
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

        $template = WhatsAppTemplate::updateOrCreate(
            [
                'name' => $validated['name'],
                'language' => $validated['language'],
            ],
            [
                'meta_template_id' => data_get($result, 'body.id'),
                'category' => $validated['category'],
                'status' => strtoupper((string) data_get($result, 'body.status', 'PENDING')),
                'body' => $validated['body'],
                'components' => [
                    [
                        'type' => 'BODY',
                        'text' => $validated['body'],
                    ],
                ],
                'synced_at' => now(),
            ]
        );

        $templates = WhatsAppTemplate::orderByDesc('id')->get();

        return response()->json([
            'data' => $template,
            'templates' => $templates,
            'count' => $templates->count(),
            'message' => trans('whatsapp_broadcast::app.index.templates-modal.submit-success'),
        ]);
    }

    /**
     * Sync templates from Meta Business Manager into local database.
     */
    public function syncTemplates(): JsonResponse
    {
        $businessAccountId = config('whatsapp.business_account_id');
        $accessToken = config('whatsapp.access_token');

        if (empty($businessAccountId) || empty($accessToken)) {
            return response()->json([
                'message' => 'Meta WhatsApp Business Account ID (WHATSAPP_BUSINESS_ACCOUNT_ID) and Access Token (WHATSAPP_ACCESS_TOKEN) must be configured in .env before syncing templates from Meta.',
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

            WhatsAppTemplate::updateOrCreate(
                [
                    'name' => $item['name'],
                    'language' => $item['language'] ?? 'en_US',
                ],
                [
                    'meta_template_id' => $item['id'] ?? null,
                    'category' => $item['category'] ?? 'MARKETING',
                    'status' => strtoupper((string) ($item['status'] ?? 'PENDING')),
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
            'message' => trans('whatsapp_broadcast::app.index.templates-modal.sync-success'),
        ]);
    }

    /**
     * Queue a new WhatsApp broadcast campaign.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'template_name' => ['required', 'string', 'max:255'],
            'template_language' => ['nullable', 'string', 'max:32'],
            'send_all_customers' => ['nullable', 'boolean'],
            'mobile_numbers' => ['nullable', 'string'],
        ]);

        $recipientsByNumber = [];

        if ($request->boolean('send_all_customers')) {
            $customers = Customer::query()
                ->select(['id', 'name', 'mobile_number'])
                ->whereNotNull('mobile_number')
                ->where('mobile_number', '!=', '')
                ->get();

            foreach ($customers as $customer) {
                $normalized = $this->whatsAppService->normalizeNumber($customer->mobile_number);

                if ($normalized !== '') {
                    $recipientsByNumber[$normalized] = [
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name,
                        'mobile_number' => $normalized,
                    ];
                }
            }
        }

        if (filled($validated['mobile_numbers'] ?? null)) {
            $rawNumbers = preg_split('/[\s,;]+/', trim($validated['mobile_numbers'])) ?: [];

            foreach ($rawNumbers as $raw) {
                $normalized = $this->whatsAppService->normalizeNumber((string) $raw);

                if ($normalized !== '' && ! isset($recipientsByNumber[$normalized])) {
                    $recipientsByNumber[$normalized] = [
                        'customer_id' => null,
                        'customer_name' => null,
                        'mobile_number' => $normalized,
                    ];
                }
            }
        }

        if (empty($recipientsByNumber)) {
            throw ValidationException::withMessages([
                'mobile_numbers' => ['Select "Send to all customers" or enter at least one valid mobile number.'],
            ]);
        }

        $language = filled($validated['template_language'] ?? null)
            ? trim($validated['template_language'])
            : 'en_US';

        $campaign = DB::transaction(function () use ($validated, $language, $recipientsByNumber) {
            $campaign = WhatsAppBroadcastCampaign::create([
                'name' => trim($validated['name']),
                'template_name' => trim($validated['template_name']),
                'template_language' => $language,
                'recipients_count' => count($recipientsByNumber),
                'sent_count' => 0,
                'delivered_count' => 0,
                'read_count' => 0,
                'failed_count' => 0,
                'status' => 'processing',
                'created_by' => auth()->guard('user')->id(),
            ]);

            $now = now();
            $logRows = [];

            foreach ($recipientsByNumber as $recipient) {
                $logRows[] = [
                    'campaign_id' => $campaign->id,
                    'customer_id' => $recipient['customer_id'],
                    'customer_name' => $recipient['customer_name'],
                    'mobile_number' => $recipient['mobile_number'],
                    'status' => 'queued',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($logRows, 500) as $chunk) {
                WhatsAppBroadcastLog::insert($chunk);
            }

            return $campaign;
        });

        if (config('queue.default') === 'sync') {
            ProcessWhatsAppBroadcastJob::dispatchAfterResponse($campaign->id);
        } else {
            ProcessWhatsAppBroadcastJob::dispatch($campaign->id);
        }

        return response()->json([
            'data' => $campaign->fresh(),
            'message' => trans('whatsapp_broadcast::app.index.campaign-modal.queued-success'),
        ]);
    }

    /**
     * Fetch recipient delivery logs for a campaign.
     */
    public function logs(int $id): JsonResponse
    {
        $campaign = WhatsAppBroadcastCampaign::findOrFail($id);

        $logs = WhatsAppBroadcastLog::where('campaign_id', $campaign->id)
            ->orderBy('id')
            ->limit(500)
            ->get();

        return response()->json([
            'campaign' => $campaign,
            'logs' => $logs,
        ]);
    }
}
