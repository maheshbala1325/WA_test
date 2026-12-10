<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.leads.view.title', ['title' => strip_tags($lead->title)])
    </x-slot>

    <!-- Content -->
    <div class="relative flex gap-4 max-lg:flex-wrap">

        <!-- Left Panel -->
        {!! view_render_event('admin.leads.view.left.before', ['lead' => $lead]) !!}

        <div class="overflow-y-auto journal-scroll max-lg:min-w-full max-lg:max-w-full [&>div:last-child]:border-b-0 lg:sticky lg:top-[73px] flex min-w-[394px] max-w-[394px] flex-col self-start rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900" style="max-height: calc(100vh - 100px);">
            <!-- Lead Information -->
            <div class="flex w-full flex-col gap-1 border-b border-gray-300 px-4 py-2 dark:border-gray-800">
                <!-- Breadcrumb's -->
                <div class="flex items-center justify-between">
                    <x-admin::breadcrumbs
                        name="leads.view"
                        :entity="$lead"
                    />
                </div>

                <div class="mb-0">
                    @if (($days = (int) $lead->rotten_days) > 0)
                        @php
                            $lead->tags->prepend([
                                'name' => '<span class="icon-rotten text-base"></span>' . trans('admin::app.leads.view.rotten-days', ['days' => (int) $days]),
                                'color' => '#FEE2E2'
                            ]);
                        @endphp
                    @endif

                    {!! view_render_event('admin.leads.view.tags.before', ['lead' => $lead]) !!}

                    <!-- Tags -->
                    <x-admin::tags
                        :attach-endpoint="route('admin.leads.tags.attach', $lead->id)"
                        :detach-endpoint="route('admin.leads.tags.detach', $lead->id)"
                        :added-tags="$lead->tags"
                    />

                    {!! view_render_event('admin.leads.view.tags.after', ['lead' => $lead]) !!}
                </div>


                {!! view_render_event('admin.leads.view.title.before', ['lead' => $lead]) !!}

                <!-- Title -->
                <h1 class="text-lg font-bold dark:text-white">
                    {{ $lead->title }}
                </h1>

                {!! view_render_event('admin.leads.view.title.after', ['lead' => $lead]) !!}

                <!-- Activity Actions -->
                <div class="flex flex-wrap gap-2">
                    {!! view_render_event('admin.leads.view.actions.before', ['lead' => $lead]) !!}

                    <!-- WhatsApp Activity Action -->
                    <a
                        href="?tab=whatsapp"
                        onclick="recordLeadActivity({{ $lead->id }}, 'whatsapp')"
                        class="flex h-[60px] w-[72px] text-xs flex-col items-center justify-center gap-1 rounded-lg border border-transparent bg-emerald-100 font-medium text-emerald-800 transition-all hover:border-emerald-400 dark:bg-emerald-950/60 dark:text-emerald-300 dark:hover:border-emerald-600"
                        title="Chat on WhatsApp"
                    >
                        <svg class="h-5 w-5 fill-current text-emerald-800 dark:text-emerald-300" viewBox="0 0 24 24">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>

                        <span>WhatsApp</span>
                    </a>

                    @if (bouncer()->hasPermission('mail.compose'))
                        <!-- Mail Activity Action -->
                        <x-admin::activities.actions.mail
                            :entity="$lead"
                            :emails="collect($lead->person?->emails ?? [])->pluck('value')->filter()->values()->toArray()"
                            entity-control-name="lead_id"
                        />
                    @endif

                    @if (bouncer()->hasPermission('activities.create'))
                        <!-- Follow-up / Reminder Action -->
                        <x-admin::activities.actions.follow-up
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />

                        <!-- File Activity Action -->
                        <x-admin::activities.actions.file
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />

                        <!-- Note Activity Action -->
                        <x-admin::activities.actions.note
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />

                        <!-- Activity Action -->
                        <x-admin::activities.actions.activity
                            :entity="$lead"
                            entity-control-name="lead_id"
                        />
                    @endif

                    @if (bouncer()->hasPermission('leads.edit'))
                        <!-- Merge Lead Action -->
                        @include ('admin::leads.view.merge', ['lead' => $lead])
                    @endif

                    {!! view_render_event('admin.leads.view.actions.after', ['lead' => $lead]) !!}
                </div>
            </div>

            <!-- Lead Attributes (Core Meta Data) -->
            @include ('admin::leads.view.attributes')

            <!-- Contact Information (Person) -->
            @include ('admin::leads.view.person')

            @php
                $isPartner = (int) $lead->lead_type_id === 1 || str_contains(strtolower($lead->type?->name ?? ''), 'partner');
                $isPartnerPipeline = (int) $lead->lead_pipeline_id === 161 || ($lead->pipeline && str_contains(strtolower($lead->pipeline->name), 'partner'));
                $serviceAttr = app('Webkul\Attribute\Repositories\AttributeRepository')->findOneByField('code', 'primary_service_interest')
                    ?? app('Webkul\Attribute\Repositories\AttributeRepository')->findOneByField('code', 'auura_services');
                $serviceOptions = $serviceAttr ? $serviceAttr->options->pluck('name', 'id')->toArray() : [];
            @endphp

            <v-conditional-profiles
                initial-type-name="{{ strtolower($lead->type?->name ?? '') }}"
                initial-category-name="{{ strtolower($lead->lead_category ?? '') }}"
                :service-options="{{ json_encode($serviceOptions) }}"
            >
                <template #customer="{ saveProfile, isService }">
                    @include ('admin::leads.view.customer-profile')
                </template>

                <template #partner="{ saveProfile }">
                    @include ('admin::leads.view.partner-profile')
                </template>
            </v-conditional-profiles>

            <!-- Assigned Schemes -->
            @if (! $isPartner && ! $isPartnerPipeline)
            <div class="flex w-full flex-col gap-4 border-b border-gray-300 p-4 dark:border-gray-800">
                <x-admin::accordion class="select-none !border-none">
                    <x-slot:header class="!p-0">
                        <div class="flex w-full items-center justify-between gap-4 font-semibold dark:text-white">
                            <div class="flex items-center gap-2">
                                <span class="icon-product text-xl text-brandColor"></span>
                                <h4>Assigned Schemes</h4>
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-bold text-brandColor dark:bg-blue-950 dark:text-blue-300">
                                    {{ $lead->products->count() }}
                                </span>
                            </div>
                        </div>
                    </x-slot>

                    <x-slot:content class="mt-4 !px-0 !pb-0">
                        @if ($lead->products->isNotEmpty())
                            <div class="flex flex-col gap-3">
                                @foreach ($lead->products as $leadProduct)
                                    @php
                                        $scheme = $leadProduct->product;
                                    @endphp
                                    <div class="rounded-lg border border-gray-200 bg-gray-50/50 p-3 transition hover:border-brandColor/50 hover:bg-white dark:border-gray-800 dark:bg-gray-900/40 dark:hover:bg-gray-900">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex flex-col">
                                                <a 
                                                    href="{{ $leadProduct->product_id ? route('admin.products.view', $leadProduct->product_id) : '#' }}"
                                                    class="font-semibold text-brandColor hover:underline text-sm"
                                                    title="View Scheme Details"
                                                >
                                                    {{ $scheme?->name ?? $leadProduct->name ?? 'Scheme' }}
                                                </a>
                                                @if ($scheme?->auura_scheme_id)
                                                    <span class="font-mono text-xs text-gray-500">
                                                        ID: {{ $scheme->auura_scheme_id }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($leadProduct->auura_assignment_id)
                                                <span class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800" title="Auura Assignment ID">
                                                    <i class="icon-done text-[10px]"></i>
                                                    {{ $leadProduct->auura_assignment_id }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs border-t border-gray-200 pt-2 dark:border-gray-800">
                                            <div>
                                                <span class="text-gray-500">Partner:</span>
                                                <span class="font-medium text-gray-800 dark:text-gray-200 block truncate">
                                                    {{ $scheme?->partner_name ?? $leadProduct->partner_name ?? '--' }}
                                                </span>
                                            </div>

                                            <div class="text-right">
                                                <span class="text-gray-500">Chit Value:</span>
                                                <span class="font-bold font-mono text-emerald-700 dark:text-emerald-400 block">
                                                    ₹{{ number_format((float) ($scheme?->chit_value ?? $leadProduct->price ?? 0)) }}
                                                </span>
                                            </div>

                                            <div>
                                                <span class="text-gray-500">Type / Auction:</span>
                                                <span class="font-medium text-gray-800 dark:text-gray-200 block">
                                                    {{ $scheme?->chit_type ?? '--' }} / {{ $scheme?->auction_method ?? '--' }}
                                                </span>
                                            </div>

                                            @if ($scheme?->start_date)
                                                <div class="text-right">
                                                    <span class="text-gray-500">Start Date:</span>
                                                    <span class="font-medium text-gray-800 dark:text-gray-200 block">
                                                        {{ \Carbon\Carbon::parse($scheme->start_date)->format('d M Y') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            @php
                                $isClosedStage = in_array(strtolower($lead->stage?->code ?? ''), ['won', 'lost']);
                                $pipelineName = strtolower($lead->pipeline?->name ?? '');
                                $isChitPipeline = str_contains($pipelineName, 'chit') || empty($pipelineName) || $pipelineName === 'default pipeline';
                            @endphp
                            <div class="rounded-lg border border-dashed border-gray-200 p-4 text-center dark:border-gray-800">
                                @if (! $isChitPipeline)
                                    <p class="text-xs text-gray-500">There are no specific schemes for the {{ $lead->pipeline?->name ?? 'current' }} pipeline. Schemes for this pipeline will be available in an upcoming release.</p>
                                @else
                                    <p class="text-xs text-gray-500">No schemes attached to this lead yet.</p>
                                    @if ($isClosedStage)
                                        <span class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-gray-400 dark:text-gray-500" title="Schemes cannot be attached to a closed lead">
                                            <i class="icon-lock text-xs"></i>
                                            Schemes Locked ({{ ucfirst($lead->stage?->name ?? 'Closed') }})
                                        </span>
                                    @elseif (bouncer()->hasPermission('leads.edit'))
                                        <a href="{{ route('admin.leads.edit', $lead->id) }}#products" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-brandColor hover:underline">
                                            <i class="icon-add text-xs"></i>
                                            Attach Scheme
                                        </a>
                                    @endif
                                @endif
                            </div>
                        @endif
                    </x-slot>
                </x-admin::accordion>
            </div>
            @endif
        </div>

        {!! view_render_event('admin.leads.view.left.after', ['lead' => $lead]) !!}

        {!! view_render_event('admin.leads.view.right.before', ['lead' => $lead]) !!}

        <!-- Right Panel -->
        <div class="flex w-full min-w-0 flex-col gap-4 rounded-lg">
            <!-- Stages Navigation -->
            @include ('admin::leads.view.stages')

            <!-- Activities -->
            {!! view_render_event('admin.leads.view.activities.before', ['lead' => $lead]) !!}

            @php
                $activityTypes = [
                    ['name' => 'all', 'label' => trans('admin::app.components.activities.index.all')],
                    ['name' => 'whatsapp', 'label' => 'WhatsApp'],
                    ['name' => 'call', 'label' => trans('admin::app.components.activities.index.calls')],
                    ['name' => 'planned', 'label' => trans('admin::app.components.activities.index.planned')],
                    ['name' => 'note', 'label' => trans('admin::app.components.activities.index.notes')],
                    ['name' => 'products', 'label' => trans('admin::app.leads.view.tabs.products')],
                    ['name' => 'file', 'label' => trans('admin::app.components.activities.index.files')],
                    ['name' => 'email', 'label' => trans('admin::app.components.activities.index.emails')],
                    ['name' => 'system', 'label' => trans('admin::app.components.activities.index.change-log')],
                    ['name' => 'description', 'label' => trans('admin::app.leads.view.tabs.description')],
                    ['name' => 'auura_app', 'label' => 'Auura App'],
                ];

                $extraTypes = [
                    ['name' => 'whatsapp', 'label' => 'WhatsApp'],
                    ['name' => 'products', 'label' => trans('admin::app.leads.view.tabs.products')],
                    ['name' => 'description', 'label' => trans('admin::app.leads.view.tabs.description')],
                    ['name' => 'auura_app', 'label' => 'Auura App'],
                ];

                if ($isPartner || $isPartnerPipeline) {
                    $activityTypes = array_values(array_filter($activityTypes, fn ($t) => $t['name'] !== 'products'));
                    $extraTypes = array_values(array_filter($extraTypes, fn ($t) => $t['name'] !== 'products'));
                }
            @endphp

            <x-admin::activities
                :endpoint="route('admin.leads.activities.index', $lead->id)"
                :email-detach-endpoint="route('admin.leads.emails.detach', $lead->id)"
                :activeType="request()->query('tab') ?? 'all'"
                :types="$activityTypes"
                :extra-types="$extraTypes"
            >
                <!-- WhatsApp Chat Tab -->
                <x-slot:whatsapp>
                    @include ('whatsapp::admin.lead-tab', ['lead' => $lead])
                </x-slot>

                <!-- Quotes -->
                <x-slot:quotes>
                    @include ('admin::leads.view.quotes')
                </x-slot>

                <!-- Products -->
                <x-slot:products>
                    @if (! $isPartner && ! $isPartnerPipeline)
                        @include ('admin::leads.view.products')
                    @endif
                </x-slot>

                <!-- Description -->
                <x-slot:description>
                    <div class="p-4 text-sm leading-relaxed whitespace-pre-wrap dark:text-white">
                        {!! $lead->description !!}
                    </div>
                </x-slot>

                <!-- Auura App Tab -->
                <x-slot:auura_app>
                    @include ('admin::leads.view.auura-app-tab', ['lead' => $lead])
                </x-slot>
            </x-admin::activities>

            {!! view_render_event('admin.leads.view.activities.after', ['lead' => $lead]) !!}
        </div>

        {!! view_render_event('admin.leads.view.right.after', ['lead' => $lead]) !!}
    </div>

    @pushOnce('scripts')
        <script type="text/x-template" id="v-conditional-profiles-template">
            <div class="flex w-full flex-col gap-4">
                <div v-if="isCustomer">
                    <slot name="customer" :save-profile="saveProfile" :is-service="isService"></slot>
                </div>
                <div v-if="isPartner">
                    <slot name="partner" :save-profile="saveProfile"></slot>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-conditional-profiles', {
                template: '#v-conditional-profiles-template',

                props: ['initialTypeName', 'initialCategoryName', 'serviceOptions'],

                data() {
                    return {
                        typeName: this.initialTypeName || '',
                        categoryName: this.initialCategoryName || '',
                        services: this.serviceOptions || {},
                    };
                },

                computed: {
                    isCustomer() {
                        return this.typeName.includes('customer') || this.categoryName.includes('customer') || this.typeName.includes('new business') || this.typeName.includes('existing business');
                    },
                    isPartner() {
                        return this.typeName.includes('partner') || this.categoryName.includes('partner');
                    }
                },

                methods: {
                    isService(selectedVal, type) {
                        if (!selectedVal && selectedVal !== 0) return false;
                        let label = (this.services && this.services[selectedVal]) 
                            ? this.services[selectedVal] 
                            : String(selectedVal);
                        let lower = label.toLowerCase();
                        
                        if (type === 'chit') {
                            return lower.includes('chit');
                        }
                        if (type === 'loan') {
                            return lower.includes('loan') || lower.includes('lap');
                        }
                        if (type === 'insurance') {
                            return lower.includes('insurance');
                        }
                        return false;
                    },
                    saveProfile(params, { setErrors }) {
                        this.$axios.put("{{ route('admin.leads.attributes.update', $lead->id) }}", params)
                            .then((response) => {
                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                // Reload page to reflect new ID and updated fields
                                setTimeout(() => {
                                    window.location.reload();
                                }, 500);
                            })
                            .catch((error) => {
                                if (error.response.status == 422) {
                                    setErrors(error.response.data.errors);
                                } else {
                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                                }
                            });
                    }
                },

                mounted() {
                    if (window.emitter) {
                        window.emitter.on('on-attribute-change', (data) => {
                            if (data.name === 'lead_type_id') {
                                this.typeName = (data.label || '').toLowerCase();
                            }
                        });
                    }
                }
            });
        </script>
        <script type="module">
            const leadId = {{ $lead->id }};
            const currentUserId = {{ auth()->guard('user')->id() ?? 'null' }};
            const currentUserName = "{{ addslashes(auth()->guard('user')->user()?->name ?? 'Agent') }}";
            const presenceChannel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('crm_lead_presence') : null;

            // Heartbeat function
            const sendHeartbeat = () => {
                if (document.visibilityState === 'hidden') return;

                axios.post("{{ route('admin.lead_presence.heartbeat', $lead->id) }}")
                    .then((res) => {
                        if (presenceChannel) {
                            presenceChannel.postMessage({
                                type: 'viewing',
                                lead_id: leadId,
                                user_id: currentUserId,
                                user_name: currentUserName
                            });
                        }
                    })
                    .catch(() => {});
            };

            // Instant Leave function (Fires when closing tab, navigating away, or minimizing)
            const sendLeave = () => {
                if (presenceChannel) {
                    presenceChannel.postMessage({
                        type: 'leave',
                        lead_id: leadId,
                        user_id: currentUserId
                    });
                }

                const leaveUrl = "{{ route('admin.lead_presence.leave', $lead->id) }}";
                if (navigator.sendBeacon) {
                    const formData = new FormData();
                    formData.append('_token', "{{ csrf_token() }}");
                    if (currentUserId) formData.append('user_id', currentUserId);
                    navigator.sendBeacon(leaveUrl, formData);
                } else {
                    axios.post(leaveUrl).catch(() => {});
                }
            };

            // Immediate heartbeat on load
            sendHeartbeat();

            // Periodic heartbeat every 15 seconds
            const presenceTimer = setInterval(sendHeartbeat, 15000);

            // Instant leave on window unload / navigation / tab close
            window.addEventListener('beforeunload', sendLeave);
            window.addEventListener('pagehide', sendLeave);

            // Handle switching browser tabs
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    sendLeave();
                } else {
                    sendHeartbeat();
                }
            });

            // Record agent activity (WhatsApp, Email, Call, Note, Follow-up)
            window.recordLeadActivity = function(leadId, activityType = 'action') {
                fetch("{{ route('admin.dashboard.record_lead_activity', 'replaceId') }}".replace('replaceId', leadId), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ type: activityType })
                })
                .then(r => r.json())
                .then(data => {
                    if (presenceChannel) {
                        presenceChannel.postMessage({ type: 'lead_activity_recorded', leadId: leadId, activityType: activityType });
                    }
                })
                .catch(() => {});
            };

            // Global listener for activities created on this lead
            document.addEventListener('submit', (e) => {
                const action = (e.target?.action || '').toLowerCase();
                let activityType = 'action';
                if (action.includes('whatsapp')) {
                    activityType = 'whatsapp_reply';
                } else if (action.includes('mail')) {
                    activityType = 'email_reply';
                } else if (action.includes('stage')) {
                    activityType = 'stage_change';
                } else if (action.includes('note') || action.includes('activit')) {
                    activityType = 'note';
                }
                window.recordLeadActivity({{ $lead->id }}, activityType);
            });


        </script>
    @endPushOnce
</x-admin::layouts>
