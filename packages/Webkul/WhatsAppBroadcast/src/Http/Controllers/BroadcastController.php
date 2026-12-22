<?php

namespace Webkul\WhatsAppBroadcast\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Webkul\CustomerDatabase\Models\Customer;
use Webkul\WhatsApp\Services\WhatsAppService;
use Webkul\WhatsAppBroadcast\Jobs\ProcessWhatsAppBroadcastJob;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;
use Webkul\WhatsAppBroadcast\Services\TemplateComponentBuilder;

class BroadcastController extends Controller
{
    public function __construct(protected WhatsAppService $whatsAppService) {}

    /**
     * Display the WhatsApp Broadcast dashboard or return campaigns JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $campaigns = WhatsAppBroadcastCampaign::orderByDesc('id')->get();
        $templates = WhatsAppTemplate::orderByDesc('id')->get();
        $customerCount = Customer::count();

        if ($request->ajax()) {
            return response()->json([
                'campaigns' => $campaigns,
                'templates' => $templates,
                'templates_count' => $templates->count(),
                'customer_count' => $customerCount,
            ]);
        }

        $initialDraft = $request->boolean('compose')
            ? $request->session()->pull('whatsapp_broadcast.draft')
            : null;

        if (! $request->boolean('compose')) {
            $request->session()->forget('whatsapp_broadcast.draft');
        }

        return view('whatsapp_broadcast::admin.index', compact(
            'campaigns',
            'templates',
            'customerCount',
            'initialDraft'
        ));
    }

    /**
     * Prepare a broadcast campaign draft from selected Customer IDs and return redirect URL.
     */
    public function prepareCampaignDraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'indices' => ['required', 'array', 'min:1'],
            'indices.*' => ['integer'],
        ]);

        $customers = Customer::query()
            ->select(['id', 'name', 'mobile_number'])
            ->whereIn('id', $validated['indices'])
            ->orderBy('id')
            ->get();

        $recipientsByNumber = [];
        $skippedCount = 0;

        foreach ($customers as $customer) {
            $rawMobile = (string) $customer->mobile_number;
            $normalized = $this->whatsAppService->normalizeNumber($rawMobile);

            if ($normalized === '') {
                $skippedCount++;

                continue;
            }

            $displayNumber = $this->stripCountryPrefix($rawMobile);

            if ($displayNumber === '') {
                $displayNumber = $this->stripCountryPrefix($normalized);
            }

            if (! isset($recipientsByNumber[$normalized])) {
                $recipientsByNumber[$normalized] = [
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'mobile_number' => $displayNumber,
                ];
            }
        }

        if (empty($recipientsByNumber)) {
            return response()->json([
                'message' => 'None of the selected customers have a valid mobile number.',
            ], 422);
        }

        $request->session()->put('whatsapp_broadcast.draft', [
            'customer_ids' => array_values(array_unique(array_column($recipientsByNumber, 'customer_id'))),
            'mobile_numbers' => array_values(array_column($recipientsByNumber, 'mobile_number')),
            'selected_count' => $customers->count(),
            'valid_count' => count($recipientsByNumber),
            'skipped_count' => $skippedCount,
        ]);

        return response()->json([
            'redirect_url' => route('admin.whatsapp_broadcast.index', ['compose' => 1]),
        ]);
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
     * Upload a header media file to Meta Cloud API and return its temporary media ID.
     */
    public function uploadTemplateMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:25600', 'mimes:jpeg,jpg,png,webp,mp4,3gp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt'],
        ]);

        if (empty(config('whatsapp.phone_number_id')) || empty(config('whatsapp.access_token'))) {
            return response()->json([
                'message' => 'Meta WhatsApp Phone Number ID and Access Token must be configured before uploading media.',
            ], 422);
        }

        $file = $validated['file'];
        $mediaId = $this->whatsAppService->uploadMedia(
            $file->getRealPath(),
            $file->getMimeType() ?: 'application/octet-stream'
        );

        if (! $mediaId) {
            return response()->json([
                'message' => 'Failed to upload header media to Meta Cloud API. Check your WhatsApp credentials and file format.',
            ], 422);
        }

        return response()->json([
            'media_id' => $mediaId,
            'filename' => $file->getClientOriginalName(),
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
            'template_params' => ['nullable', 'array'],
            'template_components' => ['nullable', 'array'],
            'send_all_customers' => ['nullable', 'boolean'],
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer'],
            'mobile_numbers' => ['nullable', 'string'],
        ]);

        $recipientsByNumber = [];

        if ($request->boolean('send_all_customers')) {
            $customers = Customer::query()
                ->select(['id', 'name', 'mobile_number'])
                ->whereNotNull('mobile_number')
                ->where('mobile_number', '!=', '')
                ->get();

            $this->indexCustomersByNormalizedNumber($customers, $recipientsByNumber);
        }

        if (filled($validated['mobile_numbers'] ?? null)) {
            $rawNumbers = preg_split('/[\s,;]+/', trim($validated['mobile_numbers'])) ?: [];
            $knownCustomersByNumber = [];

            if (! empty($validated['customer_ids'])) {
                $selectedCustomers = Customer::query()
                    ->select(['id', 'name', 'mobile_number'])
                    ->whereIn('id', $validated['customer_ids'])
                    ->get();

                $this->indexCustomersByNormalizedNumber($selectedCustomers, $knownCustomersByNumber);
            }

            $lookupCandidates = [];

            foreach ($rawNumbers as $raw) {
                $rawString = trim((string) $raw);
                $normalized = $this->whatsAppService->normalizeNumber($rawString);

                if ($normalized !== '' && ! isset($recipientsByNumber[$normalized]) && ! isset($knownCustomersByNumber[$normalized])) {
                    $lookupCandidates[] = $rawString;
                    $lookupCandidates[] = $normalized;
                }
            }

            if (! empty($lookupCandidates)) {
                $matchedCustomers = Customer::query()
                    ->select(['id', 'name', 'mobile_number'])
                    ->whereIn('mobile_number', array_values(array_unique($lookupCandidates)))
                    ->get();

                $this->indexCustomersByNormalizedNumber($matchedCustomers, $knownCustomersByNumber);
            }

            foreach ($rawNumbers as $raw) {
                $normalized = $this->whatsAppService->normalizeNumber((string) $raw);

                if ($normalized !== '' && ! isset($recipientsByNumber[$normalized])) {
                    $known = $knownCustomersByNumber[$normalized] ?? null;

                    $recipientsByNumber[$normalized] = [
                        'customer_id' => $known['customer_id'] ?? null,
                        'customer_name' => $known['customer_name'] ?? null,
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

        $templateName = trim($validated['template_name']);
        $template = WhatsAppTemplate::where('name', $templateName)
            ->where('language', $language)
            ->first()
            ?? WhatsAppTemplate::where('name', $templateName)->first();

        $sendComponents = app(TemplateComponentBuilder::class)->build(
            $template,
            $validated['template_params'] ?? [],
            $validated['template_components'] ?? []
        );

        $campaign = DB::transaction(function () use ($validated, $templateName, $language, $sendComponents, $recipientsByNumber) {
            $payload = [
                'name' => trim($validated['name']),
                'template_name' => $templateName,
                'template_language' => $language,
                'recipients_count' => count($recipientsByNumber),
                'sent_count' => 0,
                'delivered_count' => 0,
                'read_count' => 0,
                'failed_count' => 0,
                'status' => 'processing',
                'created_by' => auth()->guard('user')->id(),
            ];

            if (Schema::hasColumn('whatsapp_broadcast_campaigns', 'template_components')) {
                $payload['template_components'] = ! empty($sendComponents) ? $sendComponents : null;
            }

            $campaign = WhatsAppBroadcastCampaign::create($payload);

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
            ->limit(2000)
            ->get()
            ->map(function (WhatsAppBroadcastLog $log) {
                $item = $log->toArray();
                $item['error_message'] = WhatsAppService::formatFriendlyError($log->error_message);

                return $item;
            });

        return response()->json([
            'campaign' => $campaign,
            'logs' => $logs,
        ]);
    }

    /**
     * Strip non-digits and leading 0 / 91 prefixes for clean 10-digit display in the compose box.
     */
    protected function stripCountryPrefix(string $rawMobile): string
    {
        $digits = ltrim((string) preg_replace('/\D/', '', $rawMobile), '0');

        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            $digits = ltrim(substr($digits, 2), '0');
        }

        return $digits;
    }

    /**
     * Index customers by normalized mobile number for campaign log attribution.
     */
    protected function indexCustomersByNormalizedNumber(iterable $customers, array &$map): void
    {
        foreach ($customers as $customer) {
            $normalized = $this->whatsAppService->normalizeNumber((string) $customer->mobile_number);

            if ($normalized !== '' && ! isset($map[$normalized])) {
                $map[$normalized] = [
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'mobile_number' => $normalized,
                ];
            }
        }
    }

    /**
     * Global Mega Search endpoint for WhatsApp broadcast campaigns.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('query', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $like = '%'.addcslashes($query, '%_\\').'%';

        $campaigns = WhatsAppBroadcastCampaign::query()
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('template_name', 'like', $like)
                    ->orWhere('status', 'like', $like);
            })
            ->orderByDesc('id')
            ->limit(10)
            ->get([
                'id',
                'name',
                'template_name',
                'recipients_count',
                'sent_count',
                'delivered_count',
                'read_count',
                'failed_count',
                'status',
                'created_at',
            ]);

        return response()->json([
            'data' => $campaigns->map(fn (WhatsAppBroadcastCampaign $c) => [
                'id'               => $c->id,
                'name'             => $c->name,
                'template_name'    => $c->template_name,
                'recipients_count' => (int) $c->recipients_count,
                'sent_count'       => (int) $c->sent_count,
                'delivered_count'  => (int) $c->delivered_count,
                'read_count'       => (int) $c->read_count,
                'failed_count'     => (int) $c->failed_count,
                'status'           => $c->status,
                'created_at'       => $c->created_at?->format('Y-m-d H:i'),
            ])->values(),
        ]);
    }
}
