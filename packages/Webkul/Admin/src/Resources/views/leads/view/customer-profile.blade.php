{!! view_render_event('admin.leads.view.customer_profile.before', ['lead' => $lead]) !!}

@php
    $allLeadAttributes = app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
        'entity_type' => 'leads',
        ['code', 'NOTIN', ['title', 'description', 'lead_pipeline_id', 'lead_pipeline_stage_id']]
    ]);

    $typeName = strtolower($lead->type?->name ?? '');
    $categoryName = strtolower($lead->lead_category ?? '');
    $isCustomer = str_contains($typeName, 'customer') || str_contains($categoryName, 'customer') || str_contains($typeName, 'new business') || str_contains($typeName, 'existing business');
    $isPartner = str_contains($typeName, 'partner') || str_contains($categoryName, 'partner');

    // Customer Profile: Intent, Occupation, Monthly Income (below Occupation), First Call Date, Last Call Date, Auura Services (at the bottom)
    $customerCodes = [
        'scheme_intent',
        'intent',
        'employment_type',
        'occupation',
        'monthly_income_range',
        'monthly_income',
        'monthly_income_turnover',
        'first_call_date',
        'last_call_date',
        'primary_service_interest',
        'auura_services',
    ];

    $customerAttributes = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $customerCodes))
        ->sortBy(function ($a) use ($customerCodes) {
            $index = array_search($a->code, $customerCodes);
            return $index !== false ? $index : 999;
        })
        ->values();

    // 1st field is Chit Type
    $chitCodes = ['chit_type', 'chit_value', 'chit_duration', 'chit_monthly_payment', 'chit_plan'];
    $chitAttributes = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $chitCodes))
        ->sortBy(fn ($a) => array_search($a->code, $chitCodes))
        ->values();

    // 1st field is Loan Type
    $loanCodes = ['loan_type', 'loan_required_value', 'loan_duration', 'loan_cibil_score', 'loan_rate_of_interest'];
    $loanAttributes = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $loanCodes))
        ->sortBy(fn ($a) => array_search($a->code, $loanCodes))
        ->values();

    // 1st field is Insurance Type
    $insuranceCodes = ['insurance_type', 'insurance_sum_assured', 'insurance_yearly_premium', 'insurance_monthly_premium'];
    $insuranceAttributes = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $insuranceCodes))
        ->sortBy(fn ($a) => array_search($a->code, $insuranceCodes))
        ->values();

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
    $renderedCustomerAttributes = $isChitsLockedForAgent
        ? $customerAttributes->reject(fn ($a) => in_array($a->code, ['primary_service_interest', 'auura_services']))
        : $customerAttributes;
@endphp

@if ($customerAttributes->count() > 0)
    <div class="flex w-full flex-col gap-4 border-b border-gray-300 p-4 dark:border-gray-800">
        <x-admin::accordion class="select-none !border-none">
            <x-slot:header class="!p-0">
                <div class="flex w-full items-center justify-between gap-4 font-semibold dark:text-white">
                    <h4>Customer Profile</h4>
                </div>
            </x-slot>

            <x-slot:content class="mt-4 !px-0 !pb-0">
                <x-admin::form
                    v-slot="{ meta, errors, handleSubmit, resetForm, values }"
                    as="div"
                >
                    <form @submit="handleSubmit($event, saveProfile)" class="flex flex-col gap-4">
                        <x-admin::form.control-group class="!mb-0">
                            <x-admin::form.control-group.label>
                                Customer ID
                            </x-admin::form.control-group.label>

                            <x-admin::form.control-group.control
                                type="text"
                                name="existing_customer_id"
                                :value="$lead->existing_customer_id ?? 'Will be generated upon save'"
                                disabled="disabled"
                                class="!bg-gray-100 !text-gray-500 cursor-not-allowed"
                            />
                        </x-admin::form.control-group>

                        <x-admin::attributes
                            :custom-attributes="$renderedCustomerAttributes"
                            :entity="$lead"
                        />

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

                        {{-- Chits Service Fields --}}
                        <div 
                            v-if="isService(values?.primary_service_interest ?? values?.auura_services ?? '{{ $lead->primary_service_interest }}', 'chit')"
                            class="flex flex-col gap-3 rounded-lg border border-indigo-200 bg-indigo-50/50 p-4 transition-all dark:border-indigo-900/50 dark:bg-indigo-950/20"
                        >
                            <div class="flex items-center gap-2 border-b border-indigo-100 pb-2 text-sm font-semibold text-indigo-900 dark:border-indigo-900/40 dark:text-indigo-300">
                                <span class="icon-attribute text-lg text-indigo-600 dark:text-indigo-400"></span>
                                <span>Chit Details</span>
                            </div>

                            <x-admin::attributes
                                :custom-attributes="$chitAttributes"
                                :entity="$lead"
                            />
                        </div>

                        {{-- Loans Service Fields --}}
                        <div 
                            v-if="isService(values?.primary_service_interest ?? values?.auura_services ?? '{{ $lead->primary_service_interest }}', 'loan')"
                            class="flex flex-col gap-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 transition-all dark:border-emerald-900/50 dark:bg-emerald-950/20"
                        >
                            <div class="flex items-center gap-2 border-b border-emerald-100 pb-2 text-sm font-semibold text-emerald-900 dark:border-emerald-900/40 dark:text-emerald-300">
                                <span class="icon-attribute text-lg text-emerald-600 dark:text-emerald-400"></span>
                                <span>Loan Details</span>
                            </div>

                            <x-admin::attributes
                                :custom-attributes="$loanAttributes"
                                :entity="$lead"
                            />
                        </div>

                        {{-- Insurance Service Fields --}}
                        <div 
                            v-if="isService(values?.primary_service_interest ?? values?.auura_services ?? '{{ $lead->primary_service_interest }}', 'insurance')"
                            class="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50/50 p-4 transition-all dark:border-amber-900/50 dark:bg-amber-950/20"
                        >
                            <div class="flex items-center gap-2 border-b border-amber-100 pb-2 text-sm font-semibold text-amber-900 dark:border-amber-900/40 dark:text-amber-300">
                                <span class="icon-attribute text-lg text-amber-600 dark:text-amber-400"></span>
                                <span>Insurance Details</span>
                            </div>

                            <x-admin::attributes
                                :custom-attributes="$insuranceAttributes"
                                :entity="$lead"
                            />
                        </div>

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

{!! view_render_event('admin.leads.view.customer_profile.after', ['lead' => $lead]) !!}
