{!! view_render_event('admin.leads.view.partner_profile.before', ['lead' => $lead]) !!}

@php
    $allLeadAttributes = app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
        'entity_type' => 'leads',
        ['code', 'NOTIN', ['title', 'description', 'lead_pipeline_id', 'lead_pipeline_stage_id']]
    ]);

    $typeName = strtolower($lead->type?->name ?? '');
    $categoryName = strtolower($lead->lead_category ?? '');
    $isCustomer = str_contains($typeName, 'customer') || str_contains($categoryName, 'customer') || str_contains($typeName, 'new business') || str_contains($typeName, 'existing business');
    $isPartner = str_contains($typeName, 'partner') || str_contains($categoryName, 'partner');

    $partnerCodes = [
        'primary_service_interest',
        'partner_agency_name',
        'partner_address',
        'partner_branches',
        'partner_years_of_service',
        'partner_commission_type',
        'partner_commission_percentage',
        'partner_preferred_customer',
    ];
    $partnerAttributes = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $partnerCodes))
        ->sortBy(fn ($a) => array_search($a->code, $partnerCodes));

    $isSuperAdmin = auth()->guard('user')->user()?->role?->permission_type === 'all';
    $serviceAttr = $allLeadAttributes->first(fn ($a) => in_array($a->code, ['primary_service_interest', 'auura_services']));
    $chitOption = $serviceAttr?->options?->first(fn ($opt) => stripos($opt->name, 'chit') !== false);
    $currentServiceVal = $lead->primary_service_interest ?? $lead->auura_services ?? null;

    $isChitsSelected = false;
    if ($currentServiceVal) {
        if ($chitOption && (string) $currentServiceVal === (string) $chitOption->id) {
            $isChitsSelected = true;
        } elseif (stripos((string) $currentServiceVal, 'chit') !== false) {
            $isChitsSelected = true;
        }
    }

    $isChitsLockedForAgent = $isChitsSelected && ! $isSuperAdmin;
    $renderedPartnerAttributes = $isChitsLockedForAgent
        ? $partnerAttributes->reject(fn ($a) => in_array($a->code, ['primary_service_interest', 'auura_services']))
        : $partnerAttributes;
@endphp

@if ($partnerAttributes->count() > 0)
    <div class="flex w-full flex-col gap-4 border-b border-gray-300 p-4 dark:border-gray-800">
        <x-admin::accordion class="select-none !border-none">
            <x-slot:header class="!p-0">
                <div class="flex w-full items-center justify-between gap-4 font-semibold dark:text-white">
                    <h4>Partner Profile</h4>
                </div>
            </x-slot>

            <x-slot:content class="mt-4 !px-0 !pb-0">
                <x-admin::form
                    v-slot="{ meta, errors, handleSubmit, resetForm }"
                    as="div"
                >
                    <form @submit="handleSubmit($event, saveProfile)" class="flex flex-col gap-4">
                        <x-admin::form.control-group class="!mb-0">
                            <x-admin::form.control-group.label>
                                Partner ID
                            </x-admin::form.control-group.label>

                            <x-admin::form.control-group.control
                                type="text"
                                name="existing_partner_id"
                                :value="$lead->existing_partner_id ?? 'Will be generated upon save'"
                                disabled="disabled"
                                class="!bg-gray-100 !text-gray-500 cursor-not-allowed"
                            />
                        </x-admin::form.control-group>

                        @if ($isChitsLockedForAgent)
                            <div class="mb-2.5 w-full">
                                <label class="block text-xs font-semibold text-gray-800 dark:text-white mb-1.5">
                                    {{ $serviceAttr?->name ?? 'Auura Services' }}
                                </label>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-bold border border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300 shadow-2xs">
                                        <span>Chits</span>
                                        <svg class="w-3.5 h-3.5 text-current shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="5" y="11" width="14" height="10" rx="2" />
                                            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                        </svg>
                                    </span>
                                    <input type="hidden" name="{{ $serviceAttr?->code ?? 'primary_service_interest' }}" value="{{ $chitOption?->id ?? $currentServiceVal }}">
                                </div>
                            </div>
                        @endif

                        <x-admin::attributes
                            :custom-attributes="$renderedPartnerAttributes"
                            :entity="$lead"
                        />

                        <div class="mt-4 flex gap-4">
                            <button 
                                type="submit" 
                                class="primary-button"
                                :disabled="!meta.dirty"
                                :class="{ 'opacity-50 cursor-not-allowed': !meta.dirty }"
                            >
                                Save
                            </button>
                            <button 
                                type="reset" 
                                class="transparent-button"
                                :disabled="!meta.dirty"
                                :class="{ 'opacity-50 cursor-not-allowed': !meta.dirty }"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </x-admin::form>
            </x-slot>
        </x-admin::accordion>
    </div>
@endif

{!! view_render_event('admin.leads.view.partner_profile.after', ['lead' => $lead]) !!}
