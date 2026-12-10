{!! view_render_event('admin.leads.view.attributes.before', ['lead' => $lead]) !!}

@php
    $allLeadAttributes = app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
        'entity_type' => 'leads',
        ['code', 'NOTIN', ['title', 'description', 'lead_pipeline_id', 'lead_pipeline_stage_id']]
    ]);

    $typeName = strtolower($lead->type?->name ?? '');
    $categoryName = strtolower($lead->lead_category ?? '');
    $isPartner = str_contains($typeName, 'partner') || str_contains($categoryName, 'partner');
    $isCustomer = str_contains($typeName, 'customer') || str_contains($categoryName, 'customer') || str_contains($typeName, 'new business') || str_contains($typeName, 'existing business');

    $allLeadTypes = \Webkul\Lead\Models\Type::select('id', 'name')->orderBy('id')->get();
    $currentUser = auth()->guard('user')->user();
    $isSuperAdmin = $currentUser?->role?->permission_type === 'all';
    $isLeadTypeLocked = ! empty($lead->lead_type_id) || ($lead->pipeline && ! $lead->pipeline->is_default);

    // 1. About Lead: Auura Agent, Lead Source (Lead Type handled separately with lock)
    $universalCodesPart1 = ['user_id'];
    $universalCodesPart2 = ['lead_source_id'];

    // 2. Customer Profile: Customer ID, Intent, Occupation, Monthly Income, Call Dates, Auura Services
    $customerCodes = [
        'existing_customer_id',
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

    // 3. Partner Profile: Partner ID, Partner Agency Name, Address, Branches, Years of service, Commission, Commission Percentage, Preferred customer
    $partnerCodes = [
        'existing_partner_id',
        'partner_agency_name',
        'partner_address',
        'partner_branches',
        'partner_years_of_service',
        'partner_commission_type',
        'partner_commission_percentage',
        'partner_preferred_customer',
        'contact_reason',
        'partner_contact_reason',
        'reason_for_contact',
        'reason',
    ];

    $universalAttributesPart1 = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $universalCodesPart1))
        ->sortBy(fn ($a) => array_search($a->code, $universalCodesPart1));

    $universalAttributesPart2 = $allLeadAttributes
        ->filter(fn ($a) => in_array($a->code, $universalCodesPart2))
        ->sortBy(fn ($a) => array_search($a->code, $universalCodesPart2));

    $usersWithGroups = app('Webkul\User\Repositories\UserRepository')->with('groups')->all()->mapWithKeys(function ($user) {
        return [$user->id => $user->groups->pluck('name')->join(', ') ?: '--'];
    });

    // Fetch live groups only (not hardcoded attribute options)
    $allBranches = \Webkul\User\Models\Group::select('id', 'name')->orderBy('name')->get();
    $currentBranchId = $lead->branch;
    $currentBranchName = null;
    if ($currentBranchId && $allBranches->isNotEmpty()) {
        $foundBranch = $allBranches->firstWhere('id', $currentBranchId);
        if (! $foundBranch) {
            $branchOption = \Webkul\Attribute\Models\AttributeOption::find($currentBranchId);
            if ($branchOption) {
                $foundBranch = $allBranches->first(fn ($g) => stripos($branchOption->name, $g->name) !== false || stripos($g->name, $branchOption->name) !== false);
            }
        }
        if ($foundBranch) {
            $currentBranchId = $foundBranch->id;
            $currentBranchName = $foundBranch->name;
        }
    }
    // Fallback 1: Assigned user's group
    if (! $currentBranchName && $lead->user_id && isset($usersWithGroups[$lead->user_id])) {
        $userGroupName = $usersWithGroups[$lead->user_id];
        $matched = $allBranches->firstWhere('name', $userGroupName);
        if ($matched) {
            $currentBranchId = $matched->id;
            $currentBranchName = $matched->name;
        }
    }
    // Fallback 2: Latest branch routing activity note on the lead timeline
    if (! $currentBranchName) {
        $lastRouteAct = $lead->activities()
            ->where('title', 'like', '%Branch Routed%')
            ->orderBy('id', 'desc')
            ->first();
        if ($lastRouteAct && preg_match('/Branch Routed:\s*(.+)/i', $lastRouteAct->title, $m)) {
            $routedName = trim($m[1]);
            $matched = $allBranches->first(fn ($g) => strcasecmp($g->name, $routedName) === 0 || stripos($g->name, $routedName) !== false);
            if ($matched) {
                $currentBranchId = $matched->id;
                $currentBranchName = $matched->name;
            }
        }
    }

    $allUsers = \Webkul\User\Models\User::with(['groups', 'role'])
        ->where('status', 1)
        ->select('id', 'name', 'role_id')
        ->orderBy('name')
        ->get()
        ->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'is_admin' => $u->role?->permission_type === 'all' || in_array(strtolower($u->name), ['admin', 'auura admin']),
                'groups' => $u->groups->pluck('name', 'id')->toArray(),
                'group_ids' => $u->groups->pluck('id')->map(fn ($id) => (int) $id)->toArray(),
            ];
        });
    $allSources = \Webkul\Lead\Models\Source::select('id', 'name')->orderBy('name')->get();

    $otherAttributes = $allLeadAttributes->reject(fn ($a) => in_array($a->code, array_merge(
        $universalCodesPart1,
        $universalCodesPart2,
        $customerCodes,
        $partnerCodes,
        ['lead_type_id', 'lead_category', 'branch', 'preferred_language', 'lead_value', 'expected_close_date', 'city_pincode', 'monthly_income_range', 'urgency_level', 'partner_contact_designation', 'partner_entity_type', 'org_structure_type', 'services_distributed', 'operating_regions', 'licensing_registration', 'expected_monthly_volume'],
        ['chit_type', 'chit_value', 'chit_duration', 'chit_monthly_payment', 'chit_plan', 'loan_type', 'loan_required_value', 'loan_duration', 'loan_cibil_score', 'loan_rate_of_interest', 'insurance_type', 'insurance_sum_assured', 'insurance_yearly_premium', 'insurance_monthly_premium']
    )));
@endphp

<div class="flex w-full flex-col gap-4 border-b border-gray-300 p-4 dark:border-gray-800">
    <x-admin::accordion class="select-none !border-none">
        <x-slot:header class="!p-0">
            <div class="flex w-full items-center justify-between gap-4 font-semibold dark:text-white">
                <h4>@lang('admin::app.leads.view.attributes.title')</h4>
                
                @if (bouncer()->hasPermission('leads.edit'))
                    <a
                        href="{{ route('admin.leads.edit', $lead->id) }}"
                        class="icon-edit rounded-md p-1.5 text-2xl transition-all hover:bg-gray-100 dark:hover:bg-gray-950"
                        title="Edit Lead"
                    ></a>
                @endif
            </div>
        </x-slot>

        <x-slot:content class="mt-4 !px-0 !pb-0">
            {!! view_render_event('admin.leads.view.attributes.form_controls.before', ['lead' => $lead]) !!}

            <x-admin::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
                ref="modalForm"
            >
                <form @submit="handleSubmit($event, () => {})" class="flex flex-col gap-4">
                    {!! view_render_event('admin.leads.view.attributes.form_controls.attributes.view.before', ['lead' => $lead]) !!}
        
                    <!-- 1. Universal Lead Metadata (Layer 1) -->
                    <div>
                        <!-- 1. Branch (Editable Dropdown with Branch Group Routing) -->
                        <div class="grid grid-cols-[1fr_2fr] items-center gap-1 mb-2">
                            <div class="label min-w-0 dark:text-white">Branch</div>
                            <div class="min-w-0 break-words font-medium dark:text-white">
                                <v-lead-branch-selector
                                    :lead-id="{{ $lead->id }}"
                                    :initial-branch-id="{{ $currentBranchId ? json_encode($currentBranchId) : 'null' }}"
                                    :initial-branch-name="{{ json_encode($currentBranchName) }}"
                                    :available-branches="{{ json_encode($allBranches) }}"
                                    :update-url="'{{ route('admin.leads.attributes.update', $lead->id) }}'"
                                ></v-lead-branch-selector>
                            </div>
                        </div>

                        <!-- 2. Auura Agent (Dropdown Selector) -->
                        <div class="grid grid-cols-[1fr_2fr] items-center gap-1 mb-2">
                            <div class="label min-w-0 dark:text-white">Auura Agent</div>
                            <div class="min-w-0 break-words font-medium dark:text-white">
                                <v-lead-agent-selector
                                    :lead-id="{{ $lead->id }}"
                                    :initial-user-id="{{ $lead->user_id ? json_encode($lead->user_id) : 'null' }}"
                                    :initial-user-name="{{ json_encode($lead->user?->name ?? null) }}"
                                    :initial-branch-id="{{ $currentBranchId ? json_encode($currentBranchId) : 'null' }}"
                                    :initial-branch-name="{{ json_encode($currentBranchName) }}"
                                    :available-users="{{ json_encode($allUsers) }}"
                                    :update-url="'{{ route('admin.leads.attributes.update', $lead->id) }}'"
                                ></v-lead-agent-selector>
                            </div>
                        </div>

                        <!-- 3. Lead Type (Locked once set, clean badge without redundant 'Locked' text) -->
                        <div class="grid grid-cols-[1fr_2fr] items-center gap-1 mb-2">
                            <div class="label min-w-0 dark:text-white">Type</div>
                            <div class="min-w-0 break-words font-medium dark:text-white">
                                @if (($isLeadTypeLocked && ! $isSuperAdmin) || ($lead->pipeline && ! $lead->pipeline->is_default))
                                    <div class="flex items-center gap-2">
                                        <span 
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-bold border shadow-xs"
                                            style="{{ $isPartner ? 'background-color: #faf5ff; color: #6b21a8; border-color: #e9d5ff;' : 'background-color: #eff6ff; color: #1e40af; border-color: #bfdbfe;' }}"
                                        >
                                            <span>{{ $lead->type?->name }}</span>
                                            <svg class="w-3.5 h-3.5 text-current shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" title="Lead Type cannot be modified once set">
                                                <rect x="5" y="11" width="14" height="10" rx="2" />
                                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                            </svg>
                                        </span>
                                    </div>
                                @else
                                    <v-lead-type-lock-selector
                                        :lead-id="{{ $lead->id }}"
                                        :current-type-id="{{ $lead->lead_type_id ? json_encode($lead->lead_type_id) : 'null' }}"
                                        :current-type-name="{{ json_encode($lead->type?->name ?? null) }}"
                                        :available-types="{{ json_encode($allLeadTypes) }}"
                                        :is-super-admin="{{ $isSuperAdmin ? 'true' : 'false' }}"
                                        :update-url="'{{ route('admin.leads.attributes.update', $lead->id) }}'"
                                    ></v-lead-type-lock-selector>
                                @endif
                            </div>
                        </div>

                        <!-- 4. Lead Source (Uneditable / Locked once set from any source) -->
                        <div class="grid grid-cols-[1fr_2fr] items-center gap-1 mb-1">
                            <div class="label min-w-0 dark:text-white">Source</div>
                            <div class="min-w-0 break-words font-medium dark:text-white">
                                @if (! empty($lead->lead_source_id) && ! $isSuperAdmin)
                                    <div class="flex items-center gap-2">
                                        <span 
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold border shadow-2xs"
                                            style="background-color: #eff6ff !important; color: #1e40af; border-color: #bfdbfe;"
                                        >
                                            <span>{{ $lead->source?->name ?? 'Auura App' }}</span>
                                            <svg class="w-3.5 h-3.5 text-current shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" title="Source cannot be modified once set">
                                                <rect x="5" y="11" width="14" height="10" rx="2" />
                                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                            </svg>
                                        </span>
                                    </div>
                                @else
                                    <v-lead-source-selector
                                        :lead-id="{{ $lead->id }}"
                                        :initial-source-id="{{ $lead->lead_source_id ? json_encode($lead->lead_source_id) : 'null' }}"
                                        :initial-source-name="{{ json_encode($lead->source?->name ?? null) }}"
                                        :available-sources="{{ json_encode($allSources) }}"
                                        :update-url="'{{ route('admin.leads.attributes.update', $lead->id) }}'"
                                    ></v-lead-source-selector>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- 4. Other Custom Attributes -->
                    @if ($otherAttributes->count() > 0)
                        <div class="pt-3 border-t border-gray-200 dark:border-gray-800">
                            <x-admin::attributes.view
                                :custom-attributes="$otherAttributes"
                                :entity="$lead"
                                :url="route('admin.leads.attributes.update', $lead->id)"
                                :allow-edit="true"
                            />
                        </div>
                    @endif
        
                    {!! view_render_event('admin.leads.view.attributes.form_controls.attributes.view.after', ['lead' => $lead]) !!}
                </form>
            </x-admin::form>
        
            {!! view_render_event('admin.leads.view.attributes.form_controls.after', ['lead' => $lead]) !!}
        </x-slot>
    </x-admin::accordion>
</div>

{!! view_render_event('admin.leads.view.attributes.before', ['lead' => $lead]) !!}

@pushOnce('scripts')
    <script type="text/x-template" id="v-lead-branch-selector-template">
        <div class="relative inline-block">
            <!-- Direct Click-to-Open Trigger Button -->
            <button 
                type="button"
                @click="showDropdown = !showDropdown"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border text-xs font-semibold transition-all cursor-pointer shadow-2xs hover:border-blue-500 hover:text-blue-600"
                :style="branchName ? 'background-color: #f0fdf4 !important; color: #166534; border-color: #bbf7d0;' : 'background-color: #f9fafb !important; color: #374151; border: 1px dashed #d1d5db;'"
                title="Click to select branch"
            >
                <span>@{{ branchName ? '🏢 ' + branchName : 'Click to set' }}</span>
                <span class="text-[10px] text-gray-400">▼</span>
            </button>

            <!-- Dropdown Menu -->
            <div 
                v-if="showDropdown"
                style="background-color: #ffffff !important; box-shadow: 0 12px 28px -4px rgba(0, 0, 0, 0.2), 0 8px 12px -6px rgba(0, 0, 0, 0.15); z-index: 9999;"
                class="absolute left-0 top-full mt-1.5 w-64 rounded-lg border border-gray-200 dark:border-gray-700 py-1.5 dark:!bg-gray-900"
            >
                <div class="px-3 py-1.5 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 dark:border-gray-800" style="background-color: #f9fafb !important;">
                    Select Target Branch
                </div>
                <div class="py-1 max-h-60 overflow-y-auto">
                    <button
                        v-for="branch in availableBranches"
                        :key="branch.id"
                        type="button"
                        @click="initiateSelection(branch)"
                        style="background-color: transparent;"
                        class="w-full text-left px-3 py-2 text-xs font-semibold text-gray-800 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-blue-950 hover:text-blue-600 flex items-center justify-between transition-colors cursor-pointer"
                    >
                        <span>🏢 @{{ branch.name }}</span>
                        <span v-if="branch.id == branchId" class="text-xs text-green-600 font-bold">✓ Current</span>
                        <span v-else class="text-xs text-blue-500 font-bold">➔</span>
                    </button>
                </div>
            </div>

            <!-- Confirmation Modal -->
            <Teleport to="body">
                <div 
                    v-if="showConfirmModal"
                    style="position: fixed; inset: 0; z-index: 99999; display: flex; align-items: center; justify-content: center; background-color: rgba(0, 0, 0, 0.55); padding: 16px;"
                >
                    <div 
                        style="background-color: #ffffff; width: 100%; max-width: 440px; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb; overflow: hidden;"
                        class="dark:!bg-gray-900 dark:border-gray-800"
                    >
                        <!-- Modal Header -->
                        <div style="padding: 16px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; gap: 12px; background-color: #f0fdf4;" class="dark:border-gray-800 dark:!bg-emerald-950/30">
                            <div style="display: flex; height: 38px; width: 38px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 9999px; background-color: #dcfce7; font-size: 20px;">
                                🏢
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-gray-900 dark:text-white" style="margin: 0; line-height: 1.2;">
                                    Route Lead to @{{ pendingBranch?.name }}
                                </h3>
                                <p class="text-xs text-emerald-800 dark:text-emerald-300 font-medium" style="margin: 3px 0 0 0;">
                                    Branch Transfer & Group Notification
                                </p>
                            </div>
                        </div>

                        <!-- Modal Body -->
                        <div style="padding: 16px; font-size: 12px;" class="text-gray-600 dark:text-gray-300">
                            <p style="margin: 0 0 10px 0; color: #4b5563;">
                                You are transferring this customer lead to:
                            </p>
                            <div style="padding: 12px 14px; border-radius: 8px; border: 1px solid #bbf7d0; background-color: #f0fdf4; display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;" class="dark:!bg-emerald-950/40 dark:border-emerald-900">
                                <span style="font-weight: 800; font-size: 14px; color: #166534;" class="dark:text-emerald-200">
                                    🏢 @{{ pendingBranch?.name }}
                                </span>
                                <span style="font-size: 10px; font-weight: 800; letter-spacing: 0.05em; padding: 2px 8px; border-radius: 4px; background-color: #dcfce7; color: #15803d;">
                                    TEAM ROUTING
                                </span>
                            </div>
                            <div style="padding: 10px 12px; border-radius: 6px; background-color: #eff6ff; border: 1px solid #bfdbfe; font-size: 11px; color: #1e40af; line-height: 1.45;" class="dark:!bg-blue-950/30 dark:border-blue-900/50 dark:text-blue-300">
                                🔔 <strong>What happens next:</strong> All agents in the <strong>@{{ pendingBranch?.name }}</strong> branch will receive a group notification to take over this lead. The lead will appear in their queue for self-assignment.
                            </div>
                        </div>

                        <!-- Modal Actions -->
                        <div style="padding: 12px 16px; background-color: #f9fafb; border-top: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: flex-end; gap: 10px;" class="dark:!bg-gray-800/50 dark:border-gray-800">
                            <button
                                type="button"
                                @click="cancelSelection"
                                :disabled="isSaving"
                                style="padding: 7px 14px; font-size: 12px; font-weight: 600; border-radius: 6px; border: 1px solid #d1d5db; background-color: #ffffff; color: #374151; cursor: pointer;"
                                class="hover:bg-gray-100"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="confirmAndSave"
                                :disabled="isSaving"
                                style="padding: 7px 16px; font-size: 12px; font-weight: 700; border-radius: 6px; border: 1px solid #16a34a; background-color: #16a34a; color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;"
                                class="hover:opacity-90 shadow-xs"
                            >
                                <span v-if="isSaving" class="animate-spin text-xs">↻</span>
                                <span>@{{ isSaving ? 'Routing & Notifying...' : 'Yes, Route to ' + (pendingBranch?.name || 'Branch') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Teleport>
        </div>
    </script>

    <script type="text/x-template" id="v-lead-type-lock-selector-template">
        <div>
            <!-- Mode 1: Already has a type (Super Admin view with unlock capability) -->
            <div v-if="currentTypeName && !isEditing" class="flex items-center gap-2">
                <span 
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-bold border shadow-xs"
                    :style="isPartner(currentTypeName) ? 'background-color: #faf5ff; color: #6b21a8; border-color: #e9d5ff;' : 'background-color: #eff6ff; color: #1e40af; border-color: #bfdbfe;'"
                >
                    <span>@{{ currentTypeName }}</span>
                    <svg class="w-3.5 h-3.5 text-current shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" title="Locked: Lead Type cannot be changed by agents">
                        <rect x="5" y="11" width="14" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                </span>
                <button 
                    v-if="isSuperAdmin"
                    type="button" 
                    @click="isEditing = true"
                    class="text-xs font-semibold text-blue-600 hover:text-blue-800 underline ml-1 cursor-pointer"
                    title="Super Admin Override: Click to change lead type"
                >
                    Change (Admin)
                </button>
            </div>

            <!-- Mode 2: Unset or Super Admin editing -->
            <div v-else class="relative inline-block">
                <!-- Trigger button -->
                <button 
                    type="button"
                    @click="showDropdown = !showDropdown"
                    style="background-color: #f9fafb !important;"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-dashed border-gray-300 hover:border-blue-500 text-xs font-semibold text-gray-700 hover:text-blue-600 transition-all cursor-pointer shadow-2xs"
                >
                    <span>@{{ selectedType ? selectedType.name : (currentTypeName || 'Click to set') }}</span>
                    <span class="text-[10px] text-gray-400">▼</span>
                </button>

                <!-- Dropdown Menu -->
                <div 
                    v-if="showDropdown"
                    style="background-color: #ffffff !important; box-shadow: 0 12px 28px -4px rgba(0, 0, 0, 0.2), 0 8px 12px -6px rgba(0, 0, 0, 0.15); z-index: 9999;"
                    class="absolute left-0 top-full mt-1.5 w-52 rounded-lg border border-gray-200 dark:border-gray-700 py-1.5 dark:!bg-gray-900"
                >
                    <div class="px-3 py-1.5 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 dark:border-gray-800" style="background-color: #f9fafb !important;">
                        Select Lead Type
                    </div>
                    <div class="py-1">
                        <button
                            v-for="type in availableTypes"
                            :key="type.id"
                            type="button"
                            @click="initiateSelection(type)"
                            style="background-color: transparent;"
                            class="w-full text-left px-3 py-2 text-xs font-semibold text-gray-800 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-blue-950 hover:text-blue-600 flex items-center justify-between transition-colors cursor-pointer"
                        >
                            <span>@{{ type.name }}</span>
                            <span class="text-xs text-gray-400 font-bold">➔</span>
                        </button>
                    </div>
                </div>

                <button 
                    v-if="isEditing" 
                    type="button" 
                    @click="isEditing = false; showDropdown = false;" 
                    class="ml-2 text-xs text-gray-400 hover:text-gray-600 cursor-pointer"
                >
                    Cancel
                </button>
            </div>

            <!-- Confirmation Modal -->
            <Teleport to="body">
                <div 
                    v-if="showConfirmModal"
                    style="position: fixed; inset: 0; z-index: 99999; display: flex; align-items: center; justify-content: center; background-color: rgba(0, 0, 0, 0.55); padding: 16px;"
                >
                    <div 
                        style="background-color: #ffffff; width: 100%; max-width: 420px; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.1); border: 1px solid #e5e7eb; overflow: hidden;"
                        class="dark:!bg-gray-900 dark:border-gray-800"
                    >
                        <!-- Modal Header -->
                        <div style="padding: 16px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; gap: 12px; background-color: #fffbeb;" class="dark:border-gray-800 dark:!bg-amber-950/30">
                            <div style="display: flex; height: 36px; width: 36px; flex-shrink: 0; align-items: center; justify-content: center; border-radius: 9999px; background-color: #fef3c7; font-size: 18px;">
                                ⚠️
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-gray-900 dark:text-white" style="margin: 0; line-height: 1.2;">
                                    Confirm Lead Type Selection
                                </h3>
                                <p class="text-xs text-amber-800 dark:text-amber-300 font-medium" style="margin: 3px 0 0 0;">
                                    Locked Once Saved
                                </p>
                            </div>
                        </div>

                        <!-- Modal Body -->
                        <div style="padding: 16px; font-size: 12px;" class="text-gray-600 dark:text-gray-300">
                            <p style="margin: 0 0 10px 0; color: #4b5563;">
                                You are setting this lead classification to:
                            </p>
                            <div style="padding: 12px 14px; border-radius: 8px; border: 1px solid #bfdbfe; background-color: #eff6ff; display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;" class="dark:!bg-blue-950/40 dark:border-blue-900">
                                <span style="font-weight: 800; font-size: 14px; color: #1e3a8a;" class="dark:text-blue-200">
                                    @{{ pendingType?.name }}
                                </span>
                            </div>
                            <div style="padding: 10px 12px; border-radius: 6px; background-color: #fffbeb; border: 1px solid #fde68a; font-size: 11px; color: #92400e; line-height: 1.45;" class="dark:!bg-amber-950/30 dark:border-amber-900/50 dark:text-amber-300">
                                <strong>Important:</strong> Once confirmed, this selection will be locked. Any subsequent changes will <strong>require an Admin</strong>.
                            </div>
                        </div>

                        <!-- Modal Actions -->
                        <div style="padding: 12px 16px; background-color: #f9fafb; border-top: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: flex-end; gap: 10px;" class="dark:!bg-gray-800/50 dark:border-gray-800">
                            <button
                                type="button"
                                @click="cancelSelection"
                                :disabled="isSaving"
                                style="padding: 7px 14px; font-size: 12px; font-weight: 600; border-radius: 6px; border: 1px solid #d1d5db; background-color: #ffffff; color: #374151; cursor: pointer;"
                                class="hover:bg-gray-100"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="confirmAndSave"
                                :disabled="isSaving"
                                style="padding: 7px 16px; font-size: 12px; font-weight: 700; border-radius: 6px; border: 1px solid #2563eb; background-color: #2563eb; color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;"
                                class="hover:opacity-90 shadow-xs"
                            >
                                <span v-if="isSaving" class="animate-spin text-xs">↻</span>
                                <span>@{{ isSaving ? 'Saving & Locking...' : 'Yes, Confirm & Lock' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Teleport>
        </div>
    </script>

    <script type="text/x-template" id="v-lead-agent-selector-template">
        <div class="relative inline-block">
            <!-- Trigger button -->
            <button 
                type="button"
                @click="showDropdown = !showDropdown"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border text-xs font-semibold transition-all cursor-pointer shadow-2xs hover:border-blue-500 hover:text-blue-600"
                :style="userName ? 'background-color: #eff6ff !important; color: #1e40af; border-color: #bfdbfe;' : 'background-color: #f9fafb !important; color: #374151; border: 1px dashed #d1d5db;'"
                title="Click to assign Auura Agent"
            >
                <span>@{{ userName || 'Click to set' }}</span>
                <span class="text-[10px] text-gray-400">▼</span>
            </button>

            <!-- Dropdown Menu -->
            <div 
                v-if="showDropdown"
                style="background-color: #ffffff !important; box-shadow: 0 12px 28px -4px rgba(0, 0, 0, 0.2), 0 8px 12px -6px rgba(0, 0, 0, 0.15); z-index: 9999;"
                class="absolute left-0 top-full mt-1.5 w-60 rounded-lg border border-gray-200 dark:border-gray-700 py-1.5 dark:!bg-gray-900"
            >
                <div class="px-3 py-1.5 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 dark:border-gray-800 flex items-center justify-between" style="background-color: #f9fafb !important;">
                    <span>Assign Auura Agent</span>
                    <span v-if="branchName" class="text-[10px] text-blue-600 font-semibold normal-case">(@{{ branchName }})</span>
                </div>

                <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                    <input 
                        type="text" 
                        v-model="searchQuery" 
                        placeholder="Search agents..." 
                        class="w-full px-2 py-1 text-xs rounded border border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:outline-none focus:border-blue-500"
                        @click.stop
                    />
                </div>

                <div class="py-1 max-h-56 overflow-y-auto">
                    <button
                        type="button"
                        @click="selectAgent(null)"
                        style="background-color: transparent;"
                        class="w-full text-left px-3 py-1.5 text-xs text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 flex items-center justify-between transition-colors cursor-pointer"
                    >
                        <span class="italic text-gray-400">-- Unassigned --</span>
                        <span v-if="!userId" class="text-xs text-green-600 font-bold">✓</span>
                    </button>

                    <button
                        v-for="user in filteredUsers"
                        :key="user.id"
                        type="button"
                        @click="selectAgent(user)"
                        style="background-color: transparent;"
                        class="w-full text-left px-3 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-blue-950 hover:text-blue-600 flex items-center justify-between transition-colors cursor-pointer"
                    >
                        <span>@{{ user.name }}</span>
                        <span v-if="user.id == userId" class="text-xs text-green-600 font-bold">✓</span>
                    </button>

                    <div v-if="filteredUsers.length === 0" class="px-3 py-3 text-center text-xs text-gray-400 italic">
                        No agents found @{{ branchName ? 'for ' + branchName : '' }}
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="text/x-template" id="v-lead-source-selector-template">
        <div class="relative inline-block">
            <!-- Trigger button -->
            <button 
                type="button"
                @click="showDropdown = !showDropdown"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border text-xs font-semibold transition-all cursor-pointer shadow-2xs hover:border-blue-500 hover:text-blue-600"
                :style="sourceName ? 'background-color: #eff6ff !important; color: #1e40af; border-color: #bfdbfe;' : 'background-color: #f9fafb !important; color: #374151; border: 1px dashed #d1d5db;'"
                title="Click to select source"
            >
                <span>@{{ sourceName || 'Click to set' }}</span>
                <span class="text-[10px] text-gray-400">▼</span>
            </button>

            <!-- Dropdown Menu -->
            <div 
                v-if="showDropdown"
                style="background-color: #ffffff !important; box-shadow: 0 12px 28px -4px rgba(0, 0, 0, 0.2), 0 8px 12px -6px rgba(0, 0, 0, 0.15); z-index: 9999;"
                class="absolute left-0 top-full mt-1.5 w-56 rounded-lg border border-gray-200 dark:border-gray-700 py-1.5 dark:!bg-gray-900"
            >
                <div class="px-3 py-1.5 text-[11px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 dark:border-gray-800" style="background-color: #f9fafb !important;">
                    Select Lead Source
                </div>

                <div class="py-1 max-h-56 overflow-y-auto">
                    <button
                        v-for="source in availableSources"
                        :key="source.id"
                        type="button"
                        @click="selectSource(source)"
                        style="background-color: transparent;"
                        class="w-full text-left px-3 py-1.5 text-xs font-semibold text-gray-800 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-blue-950 hover:text-blue-600 flex items-center justify-between transition-colors cursor-pointer"
                    >
                        <span>@{{ source.name }}</span>
                        <span v-if="source.id == sourceId" class="text-xs text-green-600 font-bold">✓</span>
                    </button>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-lead-branch-selector', {
            template: '#v-lead-branch-selector-template',

            props: ['leadId', 'initialBranchId', 'initialBranchName', 'availableBranches', 'updateUrl'],

            data() {
                return {
                    branchId: this.initialBranchId,
                    branchName: this.initialBranchName,
                    isEditing: false,
                    showDropdown: false,
                    showConfirmModal: false,
                    pendingBranch: null,
                    isSaving: false,
                };
            },

            mounted() {
                window.addEventListener('click', this.handleOutsideClick);

                this.handleAgentUpdated = (payload) => {
                    if (payload && (payload.lead_id === undefined || payload.lead_id == this.leadId)) {
                        if (payload.branch_id && payload.branch_name) {
                            this.branchId = payload.branch_id;
                            this.branchName = payload.branch_name;
                        }
                    }
                };

                if (window.emitter) {
                    window.emitter.on('lead-agent-updated', this.handleAgentUpdated);
                }
                if (this.$emitter) {
                    this.$emitter.on('lead-agent-updated', this.handleAgentUpdated);
                }
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleOutsideClick);

                if (this.handleAgentUpdated) {
                    if (window.emitter) {
                        window.emitter.off('lead-agent-updated', this.handleAgentUpdated);
                    }
                    if (this.$emitter) {
                        this.$emitter.off('lead-agent-updated', this.handleAgentUpdated);
                    }
                }
            },

            methods: {
                handleOutsideClick(event) {
                    if (this.showDropdown && this.$el && !this.$el.contains(event.target)) {
                        this.showDropdown = false;
                    }
                },

                closeDropdown() {
                    this.showDropdown = false;
                },

                initiateSelection(branch) {
                    if (branch.id == this.branchId) {
                        this.showDropdown = false;
                        return;
                    }
                    this.pendingBranch = branch;
                    this.showDropdown = false;
                    this.showConfirmModal = true;
                },

                cancelSelection() {
                    this.pendingBranch = null;
                    this.showConfirmModal = false;
                },

                confirmAndSave() {
                    if (!this.pendingBranch) return;

                    this.isSaving = true;

                    this.$axios.put(this.updateUrl, {
                        branch: this.pendingBranch.id,
                        entity_type: 'leads',
                    })
                    .then((res) => {
                        this.branchId = this.pendingBranch.id;
                        this.branchName = this.pendingBranch.name;
                        this.isSaving = false;
                        this.showConfirmModal = false;
                        this.isEditing = false;

                        const msg = res.data.message || 'Branch updated successfully!';
                        if (window.emitter) {
                            window.emitter.emit('add-flash', { type: 'success', message: msg });
                            window.emitter.emit('on-attribute-change', { name: 'branch', value: this.branchId, label: this.branchName });
                        } else if (this.$emitter) {
                            this.$emitter.emit('add-flash', { type: 'success', message: msg });
                        }

                        // Refresh page after short delay so unassigned status and queues update cleanly
                        setTimeout(() => {
                            window.location.reload();
                        }, 1200);
                    })
                    .catch((err) => {
                        this.isSaving = false;
                        this.showConfirmModal = false;
                        const errorMsg = err.response?.data?.message || 'Error updating branch';
                        if (window.emitter) {
                            window.emitter.emit('add-flash', { type: 'error', message: errorMsg });
                        } else if (this.$emitter) {
                            this.$emitter.emit('add-flash', { type: 'error', message: errorMsg });
                        }
                    });
                }
            }
        });

        app.component('v-lead-type-lock-selector', {
            template: '#v-lead-type-lock-selector-template',

            props: ['leadId', 'currentTypeId', 'currentTypeName', 'availableTypes', 'isSuperAdmin', 'updateUrl'],

            data() {
                return {
                    showDropdown: false,
                    showConfirmModal: false,
                    pendingType: null,
                    isSaving: false,
                    isEditing: false,
                    selectedType: null,
                };
            },

            mounted() {
                window.addEventListener('click', this.handleOutsideClick);
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleOutsideClick);
            },

            methods: {
                handleOutsideClick(event) {
                    if (this.showDropdown && this.$el && !this.$el.contains(event.target)) {
                        this.showDropdown = false;
                    }
                },

                isPartner(name) {
                    return (name || '').toLowerCase().includes('partner');
                },

                initiateSelection(type) {
                    this.pendingType = type;
                    this.showDropdown = false;
                    this.showConfirmModal = true;
                },

                cancelSelection() {
                    this.pendingType = null;
                    this.showConfirmModal = false;
                },

                confirmAndSave() {
                    if (!this.pendingType) return;

                    this.isSaving = true;

                    this.$axios.put(this.updateUrl, {
                        lead_type_id: this.pendingType.id,
                    })
                    .then((response) => {
                        this.isSaving = false;
                        this.showConfirmModal = false;
                        this.selectedType = this.pendingType;
                        this.isEditing = false;

                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: 'Lead Type confirmed as ' + this.pendingType.name + ' and locked.'
                            });
                        }

                        // Reload after a brief delay so the dynamic Customer/Partner profile sections render immediately
                        setTimeout(() => {
                            window.location.reload();
                        }, 400);
                    })
                    .catch((error) => {
                        this.isSaving = false;
                        const msg = error.response?.data?.message || 'Error updating Lead Type.';
                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: msg
                            });
                        }
                    });
                }
            }
        });

        app.component('v-lead-agent-selector', {
            template: '#v-lead-agent-selector-template',

            props: [
                'leadId',
                'initialUserId',
                'initialUserName',
                'initialBranchId',
                'initialBranchName',
                'availableUsers',
                'updateUrl'
            ],

            data() {
                return {
                    userId: this.initialUserId,
                    userName: this.initialUserName,
                    branchId: this.initialBranchId,
                    branchName: this.initialBranchName,
                    showDropdown: false,
                    searchQuery: '',
                    isSaving: false,
                };
            },

            computed: {
                filteredUsers() {
                    let users = this.availableUsers || [];

                    // Filter users by selected branch if branch is present
                    if (this.branchId || this.branchName) {
                        const bId = this.branchId;
                        const bName = (this.branchName || '').toLowerCase().trim();

                        users = users.filter(user => {
                            // Match branch ID in user group_ids
                            if (user.group_ids && bId && user.group_ids.map(Number).includes(Number(bId))) {
                                return true;
                            }

                            // Match group name
                            if (user.groups) {
                                for (const [groupId, groupName] of Object.entries(user.groups)) {
                                    const gn = (groupName || '').toLowerCase().trim();
                                    if ((bId && groupId == bId) || (bName && (gn.includes(bName) || bName.includes(gn)))) {
                                        return true;
                                    }
                                }
                            }

                            // Keep currently assigned agent so selection is not hidden
                            if (this.userId && user.id == this.userId) {
                                return true;
                            }

                            return false;
                        });
                    }

                    if (!this.searchQuery) return users;
                    const q = this.searchQuery.toLowerCase();
                    return users.filter(u => (u.name || '').toLowerCase().includes(q));
                }
            },

            mounted() {
                window.addEventListener('click', this.handleOutsideClick);

                if (this.userId) {
                    window.__LEAD_USER_ID__ = this.userId;
                    window.__LEAD_USER_NAME__ = this.userName;
                }

                this.handleAttributeChange = (data) => {
                    if (data && data.name === 'branch') {
                        this.branchId = data.value;
                        this.branchName = data.label;
                    }
                };

                this.handleAgentUpdated = (payload) => {
                    if (payload && (payload.lead_id === undefined || payload.lead_id == this.leadId)) {
                        this.userId = payload.user_id;
                        if (payload.user_name) {
                            this.userName = payload.user_name;
                        }
                    }
                };

                if (window.emitter) {
                    window.emitter.on('on-attribute-change', this.handleAttributeChange);
                    window.emitter.on('lead-agent-updated', this.handleAgentUpdated);
                }
                if (this.$emitter) {
                    this.$emitter.on('on-attribute-change', this.handleAttributeChange);
                    this.$emitter.on('lead-agent-updated', this.handleAgentUpdated);
                }
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleOutsideClick);

                if (this.handleAttributeChange) {
                    if (window.emitter) {
                        window.emitter.off('on-attribute-change', this.handleAttributeChange);
                    }
                    if (this.$emitter) {
                        this.$emitter.off('on-attribute-change', this.handleAttributeChange);
                    }
                }

                if (this.handleAgentUpdated) {
                    if (window.emitter) {
                        window.emitter.off('lead-agent-updated', this.handleAgentUpdated);
                    }
                    if (this.$emitter) {
                        this.$emitter.off('lead-agent-updated', this.handleAgentUpdated);
                    }
                }
            },

            methods: {
                handleOutsideClick(event) {
                    if (this.showDropdown && this.$el && !this.$el.contains(event.target)) {
                        this.showDropdown = false;
                    }
                },

                selectAgent(user) {
                    const newId = user ? user.id : null;
                    const newName = user ? user.name : null;

                    if (newId === this.userId) {
                        this.showDropdown = false;
                        return;
                    }

                    // Look up user primary branch from groups
                    let agentBranchId = null;
                    let agentBranchName = null;
                    if (user && user.groups) {
                        for (const [gid, gname] of Object.entries(user.groups)) {
                            agentBranchId = gid;
                            agentBranchName = gname;
                            break;
                        }
                    }

                    this.isSaving = true;

                    this.$axios.put(this.updateUrl, {
                        user_id: newId,
                    })
                    .then((response) => {
                        this.userId = newId;
                        this.userName = newName;
                        this.showDropdown = false;
                        this.isSaving = false;

                        window.__LEAD_USER_ID__ = newId;
                        window.__LEAD_USER_NAME__ = newName;

                        const bId = response.data?.branch_id || agentBranchId;
                        const bName = response.data?.branch_name || agentBranchName;

                        if (bId && bName) {
                            this.branchId = bId;
                            this.branchName = bName;
                        }

                        const payload = {
                            user_id: newId,
                            user_name: newName,
                            branch_id: bId,
                            branch_name: bName,
                            lead_id: this.leadId,
                        };

                        if (this.$emitter) {
                            this.$emitter.emit('lead-agent-updated', payload);
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: newName ? 'Auura Agent assigned to ' + newName : 'Lead unassigned.'
                            });
                        }
                        if (window.emitter) {
                            window.emitter.emit('lead-agent-updated', payload);
                        }
                    })
                    .catch((error) => {
                        this.isSaving = false;
                        const msg = error.response?.data?.message || 'Error updating Auura Agent.';
                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: msg
                            });
                        }
                    });
                }
            }
        });

        app.component('v-lead-source-selector', {
            template: '#v-lead-source-selector-template',

            props: ['leadId', 'initialSourceId', 'initialSourceName', 'availableSources', 'updateUrl'],

            data() {
                return {
                    sourceId: this.initialSourceId,
                    sourceName: this.initialSourceName,
                    showDropdown: false,
                    isSaving: false,
                };
            },

            mounted() {
                window.addEventListener('click', this.handleOutsideClick);
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleOutsideClick);
            },

            methods: {
                handleOutsideClick(event) {
                    if (this.showDropdown && this.$el && !this.$el.contains(event.target)) {
                        this.showDropdown = false;
                    }
                },

                selectSource(source) {
                    if (source.id === this.sourceId) {
                        this.showDropdown = false;
                        return;
                    }

                    this.isSaving = true;

                    this.$axios.put(this.updateUrl, {
                        lead_source_id: source.id,
                    })
                    .then((response) => {
                        this.sourceId = source.id;
                        this.sourceName = source.name;
                        this.showDropdown = false;
                        this.isSaving = false;

                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: 'Lead source updated to ' + source.name
                            });
                        }
                    })
                    .catch((error) => {
                        this.isSaving = false;
                        const msg = error.response?.data?.message || 'Error updating Lead Source.';
                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: msg
                            });
                        }
                    });
                }
            }
        });
    </script>
@endPushOnce
