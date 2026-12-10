<!-- Stages Navigation -->
{!! view_render_event('admin.leads.view.stages.before', ['lead' => $lead]) !!}

@php
    $allPipelines = app(\Webkul\Lead\Repositories\PipelineRepository::class)->with('stages')->all();
    $leadSchemes = $lead->products->map(function ($p) {
        return [
            'name' => $p->name ?? $p->product?->name,
            'partner_name' => $p->product?->partner_name,
            'chit_value' => $p->product?->chit_value ?? $p->price,
            'chit_type' => $p->product?->chit_type,
            'start_date' => $p->product?->start_date ? \Carbon\Carbon::parse($p->product->start_date)->format('d M Y') : null,
            'price' => $p->price,
        ];
    });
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
    if (! $currentBranchName) {
        $branchAttrVal = $lead->attribute_values
            ->first(fn ($v) => in_array($v->attribute?->code, ['branch', 'branches', 'lead_branch']));
        if ($branchAttrVal) {
            $rawVal = $branchAttrVal->integer_value ?? $branchAttrVal->text_value;
            if ($rawVal) {
                $foundBranch = $allBranches->firstWhere('id', $rawVal);
                if (! $foundBranch) {
                    $branchOpt = \Webkul\Attribute\Models\AttributeOption::find($rawVal);
                    if ($branchOpt) {
                        $foundBranch = $allBranches->first(fn ($g) => stripos($branchOpt->name, $g->name) !== false || stripos($g->name, $branchOpt->name) !== false);
                    }
                }
                if ($foundBranch) {
                    $currentBranchId = $foundBranch->id;
                    $currentBranchName = $foundBranch->name;
                }
            }
        }
    }
    if (! $currentBranchName && $lead->user && $lead->user->groups->isNotEmpty()) {
        $firstGrp = $lead->user->groups->first();
        $currentBranchId = $firstGrp->id;
        $currentBranchName = $firstGrp->name;
    }
    if (! $currentBranchName) {
        $lastRouteAct = $lead->activities()
            ->where('title', 'like', '%Branch Routed%')
            ->orderBy('id', 'desc')
            ->first();
        if ($lastRouteAct && preg_match('/Branch Routed:\s*(.+)/i', $lastRouteAct->title, $m)) {
            $routedName = trim($m[1]);
            $matched = $allBranches->first(fn ($g) => strcasecmp($g->name, $routedName) === 0 || stripos($g->name, $routedName) !== false || stripos($routedName, $g->name) !== false);
            if ($matched) {
                $currentBranchId = $matched->id;
                $currentBranchName = $matched->name;
            }
        }
    }

    $allUsers = \Webkul\User\Models\User::with('groups:id,name')
        ->where('status', 1)
        ->select('id', 'name')
        ->orderBy('name')
        ->get()
        ->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'group_ids' => $u->groups->pluck('id')->map(fn ($id) => (int) $id)->toArray(),
                'group_names' => $u->groups->pluck('name')->toArray(),
            ];
        });
    $currentUser = auth()->guard('user')->user();
    $currentUserId = $currentUser?->id;
    $currentUserName = $currentUser?->name ?? '';
    $currentUserGroupIds = $currentUser?->groups->pluck('id')->map(fn ($id) => (int) $id)->toArray() ?? [];
    $currentUserGroupNames = $currentUser?->groups->pluck('name')->toArray() ?? [];

    $person = $lead->person;
    $primaryEmail = null;
    if ($person && ! empty($person->emails)) {
        $rawEmails = is_string($person->emails) ? json_decode($person->emails, true) : $person->emails;
        if (is_array($rawEmails)) {
            foreach ($rawEmails as $e) {
                $val = is_array($e) ? ($e['value'] ?? '') : (string) $e;
                if (! empty($val) && filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $primaryEmail = $val;
                    break;
                }
            }
        }
    }
    $primaryPhone = null;
    if ($person && ! empty($person->contact_numbers)) {
        $rawPhones = is_string($person->contact_numbers) ? json_decode($person->contact_numbers, true) : $person->contact_numbers;
        if (is_array($rawPhones)) {
            foreach ($rawPhones as $p) {
                $val = is_array($p) ? ($p['value'] ?? '') : (string) $p;
                $digits = preg_replace('/\D/', '', (string) $val);
                if (strlen($digits) >= 10) {
                    $primaryPhone = substr($digits, -10);
                    break;
                }
            }
        }
    }
@endphp

<!-- Stages Vue Component -->
<v-lead-stages>
    <x-admin::shimmer.leads.view.stages :count="max(0, ($lead->pipeline?->stages?->count() ?? 1) - 1)" />
</v-lead-stages>

{!! view_render_event('admin.leads.view.stages.after', ['lead' => $lead]) !!}

@pushOnce('scripts')
    <script type="text/x-template" id="v-lead-stages-template">
        <div class="flex flex-col gap-2.5 w-full">
            <!-- Pipeline Switcher Bar -->
            <div class="flex items-center justify-between gap-3 bg-white dark:bg-gray-900 px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-800 shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pipeline:</span>
                    
                    <div class="relative">
                        <button
                            type="button"
                            :disabled="isPipelineLocked"
                            @click="!isPipelineLocked && (isPipelineDropdownOpen = !isPipelineDropdownOpen)"
                            class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-gray-50 px-3 py-1.5 text-xs font-bold text-gray-800 shadow-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            :class="isPipelineLocked ? 'opacity-70 cursor-not-allowed' : 'hover:bg-gray-100'"
                            :title="isPipelineLockedReason"
                        >
                            <span class="h-2 w-2 rounded-full" :class="isClosedLead ? (currentStage && currentStage.code === 'won' ? 'bg-emerald-500' : 'bg-red-500') : 'bg-emerald-500'"></span>
                            <span>@{{ currentPipeline ? currentPipeline.name : '' }}</span>
                            <span v-if="!isPipelineLocked" class="icon-down-arrow text-sm"></span>
                            <svg v-else class="w-3.5 h-3.5 text-gray-400 dark:text-gray-500 shrink-0 inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </button>

                        <div
                            v-if="!isPipelineLocked && isPipelineDropdownOpen"
                            style="position: absolute; left: 0; top: 100%; z-index: 50; margin-top: 4px; min-width: 220px; border-radius: 8px; border: 1px solid #e5e7eb; background: #ffffff; padding: 4px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);"
                            class="dark:border-gray-800 dark:bg-gray-900"
                        >
                            <div
                                v-for="pipe in allowedPipelines"
                                :key="pipe.id"
                                @click="switchPipeline(pipe)"
                                style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; font-size: 12px; font-weight: 600; border-radius: 6px; cursor: pointer;"
                                :class="[
                                    (currentPipeline && pipe.id === currentPipeline.id)
                                        ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 font-bold'
                                        : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'
                                ]"
                            >
                                <span>@{{ pipe.name }}</span>
                                <span v-if="currentPipeline && pipe.id === currentPipeline.id" class="text-emerald-600 dark:text-emerald-400 text-xs font-bold">✓ Active</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stage Locked Badge -->
                    <span
                        v-if="isClosedLead"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold"
                        :class="currentStage && currentStage.code === 'won' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950 dark:text-emerald-300 dark:border-emerald-800' : 'bg-red-100 text-red-800 border border-red-300 dark:bg-red-950 dark:text-red-300 dark:border-red-800'"
                    >
                        <svg class="w-3.5 h-3.5 text-current shrink-0 inline-block opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="5" y="11" width="14" height="10" rx="2" />
                            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                        </svg>
                        <span>Stage Locked (@{{ currentStage ? currentStage.name : '' }})</span>
                    </span>

                    <!-- Dedicated Pipeline Locked Badge -->
                    <span
                        v-else-if="currentPipeline && !currentPipeline.is_default"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700"
                        title="This lead is dedicated to this pipeline and locked"
                    >
                        <svg class="w-3.5 h-3.5 text-gray-500 dark:text-gray-400 shrink-0 inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span>Pipeline Locked</span>
                    </span>
                </div>

                <div class="text-xs text-gray-400">
                    <span>@{{ stages ? stages.length : 0 }} stages in pipeline</span>
                </div>
            </div>

            <!-- Stages Container -->
            <div
                class="grid gap-y-4 w-full max-w-full min-w-0"
                style="grid-template-columns: repeat(4, minmax(0, 1fr));"
                :class="{'opacity-50 pointer-events-none': isUpdating || isClosedLead}"
            >
                <!-- Stages Item -->
                <template v-for="(stage, index) in stages">
                    {!! view_render_event('admin.leads.view.stages.items.before', ['lead' => $lead]) !!}

                    <div
                        class="stage relative flex h-7 min-w-0 items-center justify-center bg-white pr-4 dark:bg-gray-900"
                        :class="{
                            'cursor-not-allowed opacity-60': isClosedLead || isStageDisabled(stage),
                            'cursor-pointer': !isClosedLead && !isStageDisabled(stage),
                            '!bg-green-500 text-white dark:text-gray-900 ltr:after:bg-green-500 rtl:before:bg-green-500': currentStage && currentStage.sort_order >= stage.sort_order,
                            '!bg-red-500 text-white dark:text-gray-900 ltr:after:bg-red-500 rtl:before:bg-red-500': currentStage && currentStage.code == 'lost',
                            'ltr:rounded-l-lg rtl:rounded-r-lg pl-4': index % 4 === 0,
                            'pl-7': index % 4 !== 0,
                            'ltr:rounded-r-lg rtl:rounded-l-lg overflow-hidden': index % 4 === 3 || index === stages.length - 1
                        }"
                        v-if="! ['won', 'lost'].includes(stage.code)"
                        @click="!isClosedLead && !isStageDisabled(stage) && update(stage)"
                    >
                        <span class="z-20 truncate px-1 text-[11px] font-bold tracking-tight dark:text-white" :title="isStageDisabled(stage) ? 'Cannot move back to previous stages from Prospect' : stage.name">
                            @{{ stage.name }}
                        </span>
                    </div>

                    {!! view_render_event('admin.leads.view.stages.items.after', ['lead' => $lead]) !!}
                </template>

                {!! view_render_event('admin.leads.view.stages.items.dropdown.before', ['lead' => $lead]) !!}

                <!-- Won/Lost Stage Item -->
                <x-admin::dropdown position="bottom-right">
                    <x-slot:toggle>
                        {!! view_render_event('admin.leads.view.stages.items.dropdown.toggle.before', ['lead' => $lead]) !!}

                        <div
                            class="relative flex h-7 min-w-24 items-center justify-center rounded-r-lg bg-white pl-7 pr-4 dark:bg-gray-900"
                            :class="{
                                'cursor-not-allowed': isClosedLead,
                                'cursor-pointer': !isClosedLead,
                                '!bg-green-500 text-white dark:text-gray-900 after:bg-green-500': currentStage && ['won', 'lost'].includes(currentStage.code) && currentStage.code == 'won',
                                '!bg-red-500 text-white dark:text-gray-900 after:bg-red-500': currentStage && ['won', 'lost'].includes(currentStage.code) && currentStage.code == 'lost',
                            }"
                            @click="!isClosedLead && (stageToggler = ! stageToggler)"
                        >
                            <span 
                                class="z-20 truncate px-1 text-sm font-medium dark:text-white flex items-center gap-1" 
                                :title="isClosedLead ? (currentStage.name + ' (Locked)') : wonLostStageNames"
                            >
                                 <svg v-if="isClosedLead" class="w-3.5 h-3.5 text-current shrink-0 inline-block opacity-85" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                     <rect x="5" y="11" width="14" height="10" rx="2" />
                                     <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                 </svg>
                                 @{{ isClosedLead ? currentStage.name : wonLostStageNames }}
                            </span>

                            <span
                                v-if="!isClosedLead"
                                class="text-2xl dark:text-gray-900"
                                :class="{'icon-up-arrow': stageToggler, 'icon-down-arrow': ! stageToggler}"
                            ></span>
                        </div>

                        {!! view_render_event('admin.leads.view.stages.items.dropdown.toggle.after', ['lead' => $lead]) !!}
                    </x-slot>

                    <x-slot:menu>
                        <template v-if="!isClosedLead">
                            {!! view_render_event('admin.leads.view.stages.items.dropdown.menu_item.before', ['lead' => $lead]) !!}

                            <x-admin::dropdown.menu.item
                                v-for="stage in wonLostStages"
                                @click="openModal(stage)"
                            >
                                @{{ stage.name }}
                            </x-admin::dropdown.menu.item>

                            {!! view_render_event('admin.leads.view.stages.items.dropdown.menu_item.after', ['lead' => $lead]) !!}
                        </template>
                    </x-slot>
                </x-admin::dropdown>

                {!! view_render_event('admin.leads.view.stages.items.dropdown.after', ['lead' => $lead]) !!}

                {!! view_render_event('admin.leads.view.stages.form_controls.before', ['lead' => $lead]) !!}

                <x-admin::form
                    v-slot="{ meta, errors, handleSubmit }"
                    as="div"
                    ref="stageUpdateForm"
                    >
                    <form @submit="handleSubmit($event, handleFormSubmit)">
                        {!! view_render_event('admin.leads.view.stages.form_controls.modal.before', ['lead' => $lead]) !!}

                        <x-admin::modal ref="stageUpdateModal">
                            <x-slot:header>
                                {!! view_render_event('admin.leads.view.stages.form_controls.modal.header.before', ['lead' => $lead]) !!}

                                <h3 class="text-base font-semibold dark:text-white">
                                    @lang('admin::app.leads.view.stages.need-more-info')
                                </h3>

                                {!! view_render_event('admin.leads.view.stages.form_controls.modal.header.after', ['lead' => $lead]) !!}
                            </x-slot>

                            <x-slot:content>
                                {!! view_render_event('admin.leads.view.stages.form_controls.modal.content.before', ['lead' => $lead]) !!}

                                <template v-if="nextStage">
                                    <!-- Error Alert Box from Backend Validation -->
                                    <div v-if="stageModalError" class="mb-4 rounded-xl border border-red-300/80 bg-red-50/80 p-3.5 text-xs text-red-900 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200 flex items-start gap-2.5 shadow-2xs">
                                        <svg class="w-4 h-4 text-red-600 dark:text-red-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-semibold text-red-900 dark:text-red-200">
                                                Cannot Update Stage
                                            </h4>
                                            <p class="mt-1 text-xs text-red-800 dark:text-red-300 leading-relaxed font-normal">@{{ stageModalError }}</p>

                                            <div v-if="hasOpenEnquiries || stageModalError.toLowerCase().includes('enquir')" class="mt-2.5">
                                                <button
                                                    type="button"
                                                    class="secondary-button inline-flex items-center gap-1.5 !px-3 !py-1.5 text-xs font-semibold text-red-900 border-red-300 bg-white hover:bg-red-100 hover:text-red-950 dark:bg-gray-900 dark:text-red-200 dark:border-red-800 dark:hover:bg-red-950/60 transition-all cursor-pointer shadow-2xs"
                                                    @click="navigateToAuuraTab"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-current shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                                    </svg>
                                                    Close Enquiries
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Agent Assignment Required Guardrail Alert -->
                                    <div v-if="!leadUserId && nextStage && ['won', 'lost'].includes(nextStage.code)" class="mb-4 rounded-xl border border-amber-300/80 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200 flex items-start gap-2.5 shadow-2xs">
                                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                                Agent Assignment Required
                                            </h4>
                                            <p class="mt-1 text-xs text-amber-800 dark:text-amber-300 leading-relaxed font-normal">
                                                Please assign an Auura Agent to this lead before marking it as @{{ nextStage.name }}.
                                            </p>
                                            <div class="mt-2.5 flex items-center gap-2">
                                                <select
                                                    class="rounded-md border border-amber-300 bg-white px-2.5 py-1 text-xs text-gray-800 focus:outline-none focus:ring-1 focus:ring-amber-500 dark:border-amber-800 dark:bg-gray-900 dark:text-white"
                                                    :disabled="isAssigningAgent"
                                                    v-model="selectedAgentToAssign"
                                                    @change="assignAgentFromModal"
                                                >
                                                    <option :value="null">-- Select & Assign Agent --</option>
                                                    <option v-for="user in modalAvailableUsers" :key="user.id" :value="user.id">
                                                        @{{ user.id == currentUserId ? user.name + ' (Me)' : user.name }}
                                                    </option>
                                                </select>
                                                <span v-if="isAssigningAgent" class="text-xs text-amber-700 dark:text-amber-300 font-medium animate-pulse">
                                                    Assigning...
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Stage Progression Guardrail Alert when enquiries are open -->
                                    <div v-if="hasOpenEnquiries && nextStage && ['won', 'lost'].includes(nextStage.code)" class="mb-4 rounded-xl border border-amber-300/80 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200 flex items-start gap-2.5 shadow-2xs">
                                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                                Stage Progression Guardrail
                                            </h4>
                                            <p class="mt-1 text-xs text-amber-800 dark:text-amber-300 leading-relaxed font-normal">
                                                All enquiries on this lead must be updated to <span class="font-semibold text-amber-950 dark:text-white">Closed - Won</span> or <span class="font-semibold text-amber-950 dark:text-white">Closed - Lost</span> before moving this lead to the @{{ nextStage.name }} stage.
                                            </p>

                                            <div class="mt-2.5">
                                                <button
                                                    type="button"
                                                    class="secondary-button inline-flex items-center gap-1.5 !px-3 !py-1.5 text-xs font-semibold text-amber-900 border-amber-300 bg-white hover:bg-amber-100 hover:text-amber-950 dark:bg-gray-900 dark:text-amber-200 dark:border-amber-800 dark:hover:bg-amber-950/60 transition-all cursor-pointer shadow-2xs"
                                                    @click="navigateToAuuraTab"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-current shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                                    </svg>
                                                    Close Enquiries 
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Won Stage Controls -->
                                    <template v-if="nextStage.code == 'won'">
                                        <!-- Partner Pipeline Onboarding Contact Fields (Only show if email or phone is missing) -->
                                        <template v-if="hasMissingPartnerContact">
                                            <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50/70 p-3.5 dark:border-blue-900/60 dark:bg-blue-950/40 shadow-2xs">
                                                <div class="flex items-center gap-2 mb-1.5">
                                                    <span class="icon-contact text-base text-brandColor"></span>
                                                    <span class="text-xs font-bold text-gray-800 dark:text-white">
                                                        Partner Contact Details
                                                    </span>
                                                    <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold text-brandColor dark:bg-blue-900 dark:text-blue-200">
                                                        Required for Auura Onboarding
                                                    </span>
                                                </div>
                                                <p class="text-[11px] text-gray-600 dark:text-gray-300 mb-3">
                                                    <span v-if="isMissingPartnerEmail && isMissingPartnerPhone">
                                                        Both Email and a 10-digit Mobile Number are required to onboard this partner in Auura. Please fill them below.
                                                    </span>
                                                    <span v-else-if="isMissingPartnerEmail">
                                                        Partner Email is missing and required to onboard this partner in Auura. Please enter it below.
                                                    </span>
                                                    <span v-else-if="isMissingPartnerPhone">
                                                        Partner Mobile Number is missing and required to onboard this partner in Auura. Please enter it below.
                                                    </span>
                                                </p>

                                                <div :class="{'grid grid-cols-2 gap-3': isMissingPartnerEmail && isMissingPartnerPhone, 'space-y-3': !(isMissingPartnerEmail && isMissingPartnerPhone)}">
                                                    <x-admin::form.control-group v-if="isMissingPartnerEmail" class="!mb-0">
                                                        <x-admin::form.control-group.label class="required">
                                                            Partner Email
                                                        </x-admin::form.control-group.label>

                                                        <x-admin::form.control-group.control
                                                            type="email"
                                                            name="person_email"
                                                            rules="required|email"
                                                            label="Partner Email"
                                                            ::value="partnerEmailInput"
                                                            v-model="partnerEmailInput"
                                                            placeholder="partner@example.com"
                                                        />

                                                        <x-admin::form.control-group.error control-name="person_email"/>
                                                    </x-admin::form.control-group>

                                                    <x-admin::form.control-group v-if="isMissingPartnerPhone" class="!mb-0">
                                                        <x-admin::form.control-group.label class="required">
                                                            Partner Mobile No
                                                        </x-admin::form.control-group.label>

                                                        <x-admin::form.control-group.control
                                                            type="text"
                                                            name="person_phone"
                                                            rules="required|phone"
                                                            label="Partner Mobile No"
                                                            ::value="partnerPhoneInput"
                                                            v-model="partnerPhoneInput"
                                                            placeholder="10-digit mobile number"
                                                            maxlength="10"
                                                        />

                                                        <x-admin::form.control-group.error control-name="person_phone"/>
                                                    </x-admin::form.control-group>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Reason / Remarks for Default and Partner Onboarding Pipelines -->
                                        <template v-if="isRemarksWonPipeline">
                                            <x-admin::form.control-group>
                                                <x-admin::form.control-group.label class="required">
                                                    @{{ modalWonRemarksLabel }}
                                                </x-admin::form.control-group.label>

                                                <x-admin::form.control-group.control
                                                    type="textarea"
                                                    name="remarks"
                                                    rules="required"
                                                    ::label="modalWonRemarksLabel"
                                                    ::value="nextStage.remarks || ''"
                                                    v-model="nextStage.remarks"
                                                    ::placeholder="'Enter ' + modalWonRemarksLabel.toLowerCase()"
                                                    rows="3"
                                                />

                                                <x-admin::form.control-group.error control-name="remarks"/>
                                            </x-admin::form.control-group>
                                        </template>

                                        <!-- Amount & Schemes for Product Pipelines (Chits, Loans, Insurance) -->
                                        <template v-else>
                                            <!-- Assigned Schemes Details (Static) -->
                                            <template v-if="products && products.length">
                                                <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-900/60">
                                                    <div class="flex items-center justify-between mb-2">
                                                        <div class="flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                            <span class="icon-product text-base text-brandColor"></span>
                                                            Assigned Scheme Details
                                                        </div>
                                                        <div class="flex items-center gap-2">
                                                            <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-brandColor dark:bg-blue-950 dark:text-blue-300">
                                                                @{{ products.length }} Assigned
                                                            </span>
                                                            <button
                                                                type="button"
                                                                class="text-[11px] font-medium text-brandColor hover:underline cursor-pointer"
                                                                @click="openSchemeModal"
                                                            >
                                                                + Add Scheme
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div class="space-y-2">
                                                        <div
                                                            v-for="(prod, idx) in products"
                                                            :key="idx"
                                                            class="flex items-center justify-between rounded-md border border-gray-200/80 bg-white p-2.5 text-xs dark:border-gray-800 dark:bg-gray-900 shadow-xs"
                                                        >
                                                            <div class="flex flex-col gap-0.5">
                                                                <span class="font-semibold text-gray-900 dark:text-white">
                                                                    @{{ prod.name || prod.product?.name || 'Scheme' }}
                                                                </span>
                                                                <span v-if="prod.partner_name || prod.product?.partner_name" class="text-gray-500 text-[11px]">
                                                                    Partner: @{{ prod.partner_name || prod.product?.partner_name }}
                                                                </span>
                                                                <span v-if="prod.chit_type || prod.product?.chit_type" class="text-gray-400 text-[11px]">
                                                                    Type: @{{ prod.chit_type || prod.product?.chit_type }}
                                                                </span>
                                                            </div>

                                                            <div class="text-right">
                                                                <span class="text-[11px] text-gray-400 block">Chit Value</span>
                                                                <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400">
                                                                    ₹@{{ Number(prod.chit_value || prod.price || 0).toLocaleString('en-IN') }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <!-- Validation Notice if NO Scheme Assigned (Only for Chit Pipeline) -->
                                            <template v-else-if="isChitPipeline">
                                                <div class="mb-4 rounded-xl border border-amber-300/80 bg-amber-50/80 p-4 text-xs dark:border-amber-900/60 dark:bg-amber-950/40 shadow-xs">
                                                    <div class="flex items-start gap-3">
                                                        <div class="rounded-lg bg-amber-100 p-2 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300 shrink-0">
                                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                                                <line x1="2" y1="10" x2="22" y2="10" />
                                                            </svg>
                                                        </div>
                                                        <div class="flex-1 min-w-0">
                                                            <h4 class="text-sm font-bold text-amber-900 dark:text-amber-200">
                                                                Scheme Assignment Required
                                                            </h4>
                                                            <p class="text-xs text-amber-800 dark:text-amber-300 mt-1">
                                                                At least one scheme must be assigned to this lead before marking it as Won.
                                                            </p>
                                                            <div class="mt-2.5">
                                                                <button
                                                                    type="button"
                                                                    class="secondary-button inline-flex items-center gap-1.5 !px-3 !py-1.5 text-xs font-semibold text-brandColor border-brandColor/40 hover:bg-brandColor hover:text-white transition-all cursor-pointer"
                                                                    @click="openSchemeModal"
                                                                >
                                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                                                                        <line x1="16" y1="2" x2="16" y2="6" />
                                                                        <line x1="8" y1="2" x2="8" y2="6" />
                                                                        <line x1="3" y1="10" x2="21" y2="10" />
                                                                    </svg>
                                                                    Choose Scheme
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <x-admin::form.control-group>
                                                <x-admin::form.control-group.label class="required">
                                                    @{{ modalWonValueLabel }}
                                                </x-admin::form.control-group.label>

                                                <x-admin::form.control-group.control
                                                    type="price"
                                                    name="lead_value"
                                                    rules="required|min_value:0"
                                                    ::label="modalWonValueLabel"
                                                    ::value="nextStage.lead_value"
                                                    v-model="nextStage.lead_value"
                                                    ::placeholder="'Enter ' + modalWonValueLabel.toLowerCase()"
                                                />

                                                <x-admin::form.control-group.error control-name="lead_value"/>
                                            </x-admin::form.control-group>
                                        </template>
                                    </template>

                                    <!-- Lost Reason -->
                                    <template v-else>
                                        <x-admin::form.control-group>
                                            <x-admin::form.control-group.label class="required">
                                                @{{ modalLostReasonLabel }}
                                            </x-admin::form.control-group.label>

                                            <x-admin::form.control-group.control
                                                type="textarea"
                                                name="lost_reason"
                                                rules="required"
                                                ::label="modalLostReasonLabel"
                                                v-model="nextStage.lost_reason"
                                                ::placeholder="'Enter ' + modalLostReasonLabel.toLowerCase()"
                                            />

                                            <x-admin::form.control-group.error control-name="lost_reason"/>
                                        </x-admin::form.control-group>
                                    </template>

                                    <!-- Closed At (Won / Lost Date) -->
                                    <x-admin::form.control-group>
                                        <x-admin::form.control-group.label class="required">
                                            @{{ modalDateLabel }}
                                        </x-admin::form.control-group.label>

                                        <x-admin::form.control-group.control
                                            type="date"
                                            name="closed_at"
                                            rules="required"
                                            ::min-date="'{{ now()->subMonths(2)->format('Y-m-d') }}'"
                                            ::max-date="'{{ now()->addMonths(2)->format('Y-m-d') }}'"
                                            ::label="modalDateLabel"
                                            v-model="nextStage.closed_at"
                                        />

                                        <x-admin::form.control-group.error control-name="closed_at"/>
                                    </x-admin::form.control-group>
                                </template>

                                {!! view_render_event('admin.leads.view.stages.form_controls.modal.content.after', ['lead' => $lead]) !!}
                            </x-slot>

                            <x-slot:footer>
                                {!! view_render_event('admin.leads.view.stages.form_controls.modal.footer.before', ['lead' => $lead]) !!}

                                <button
                                    type="submit"
                                    class="primary-button"
                                    :disabled="isUpdating || (!leadUserId && nextStage && ['won', 'lost'].includes(nextStage.code)) || (hasOpenEnquiries && nextStage && ['won', 'lost'].includes(nextStage.code)) || (nextStage && nextStage.code == 'won' && !isRemarksWonPipeline && isChitPipeline && (!products || !products.length))"
                                    :class="{ 'opacity-50 cursor-not-allowed': (!leadUserId && nextStage && ['won', 'lost'].includes(nextStage.code)) || (hasOpenEnquiries && nextStage && ['won', 'lost'].includes(nextStage.code)) || (nextStage && nextStage.code == 'won' && !isRemarksWonPipeline && isChitPipeline && (!products || !products.length)) }"
                                >
                                    <span v-if="isUpdating">Saving...</span>
                                    <span v-else>@lang('admin::app.leads.view.stages.save-btn')</span>
                                </button>

                                {!! view_render_event('admin.leads.view.stages.form_controls.modal.footer.after', ['lead' => $lead]) !!}
                            </x-slot>
                        </x-admin::modal>

                        {!! view_render_event('admin.leads.view.stages.form_controls.modal.after', ['lead' => $lead]) !!}
                    </form>
                </x-admin::form>

                <!-- Scheme Selection Modal for Won Stage -->
                <x-admin::modal ref="stagesSchemeModal" size="extra-large">
                    <x-slot:header>
                        <div class="flex items-center gap-2">
                            <span class="icon-product text-2xl text-brandColor"></span>
                            <div class="flex flex-col">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    Choose Scheme for Won Lead
                                </h3>
                                <span class="text-xs text-gray-500">
                                    <span v-if="isChitPipeline">Select a chit scheme to assign before marking this lead as Won</span>
                                    <span v-else>Scheme management for the @{{ currentPipeline?.name || 'current' }} pipeline</span>
                                </span>
                            </div>
                        </div>
                    </x-slot>

                    <x-slot:content>
                        <!-- Non-Chit Pipeline Notice (Loans, Insurance, etc.) -->
                        <div v-if="!isChitPipeline" class="flex flex-col items-center justify-center py-12 px-4 text-center">
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 mb-3 shadow-xs">
                                <span class="icon-product text-3xl"></span>
                            </div>
                            <h4 class="text-base font-bold text-gray-900 dark:text-white">
                                There are no specific schemes for this pipeline.
                            </h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 max-w-sm leading-relaxed">
                                Schemes for the <strong>@{{ currentPipeline?.name || 'current' }}</strong> pipeline are not available in this release. Specific schemes for this pipeline will be available in an upcoming release.
                            </p>
                        </div>

                        <!-- Chit Pipeline Schemes Content -->
                        <div v-else class="flex flex-col gap-4" @keydown.enter.prevent.stop="submitSearch">
                            <!-- Search Bar -->
                            <div class="relative flex items-center">
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    @input="onSearchInput"
                                    @keydown.enter.prevent.stop="submitSearch"
                                    placeholder="Search by Scheme Name, Partner Name, Chit Value (₹), Chit Type, Auction Method... (Press Enter to search)"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-brandColor focus:outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white"
                                />
                                <span class="absolute right-3 flex items-center">
                                    <span v-if="isLoadingSchemes" class="icon-spinner text-lg animate-spin text-brandColor"></span>
                                    <span v-else class="icon-search text-lg text-gray-400 cursor-pointer" @click="submitSearch"></span>
                                </span>
                            </div>

                            <!-- Schemes Table -->
                            <div class="max-h-[380px] overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-800">
                                <table class="w-full text-left text-xs">
                                    <thead class="sticky top-0 bg-gray-50 text-gray-600 dark:bg-gray-900 dark:text-gray-300 border-b border-gray-200 dark:border-gray-800">
                                        <tr>
                                            <th class="px-3 py-2.5 font-bold">Scheme Name</th>
                                            <th class="px-3 py-2.5 font-bold">Partner Name</th>
                                            <th class="px-3 py-2.5 font-bold text-right">Chit Value (₹)</th>
                                            <th class="px-3 py-2.5 font-bold text-center">Chit Type</th>
                                            <th class="px-3 py-2.5 font-bold text-center">Auction Method</th>
                                            <th class="px-3 py-2.5 font-bold text-center">Start Date</th>
                                            <th class="px-3 py-2.5 font-bold text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                        <tr v-if="isLoadingSchemes">
                                            <td colspan="7" class="py-8 text-center text-gray-500">
                                                <span class="icon-spinner text-2xl animate-spin text-brandColor inline-block"></span>
                                                <p class="mt-2 text-xs">Loading available chit schemes...</p>
                                            </td>
                                        </tr>
                                        <tr v-else-if="!availableSchemes.length">
                                            <td colspan="7" class="py-8 text-center text-gray-500">
                                                No schemes found matching your criteria.
                                            </td>
                                        </tr>
                                        <tr
                                            v-else
                                            v-for="scheme in availableSchemes"
                                            :key="scheme.id"
                                            class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                                        >
                                            <td class="px-3 py-2.5 font-medium text-gray-900 dark:text-white">
                                                @{{ scheme.name }}
                                                <div v-if="scheme.auura_scheme_id" class="text-[11px] font-mono text-gray-400">
                                                    ID: @{{ scheme.auura_scheme_id }}
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5 text-gray-600 dark:text-gray-400">
                                                @{{ scheme.partner_name || '-' }}
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-semibold text-gray-900 dark:text-white">
                                                ₹@{{ Number(scheme.chit_value || scheme.price || 0).toLocaleString('en-IN') }}
                                            </td>
                                            <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-400">
                                                @{{ scheme.chit_type || '-' }}
                                            </td>
                                            <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-400">
                                                @{{ scheme.auction_method || '-' }}
                                            </td>
                                            <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-400">
                                                @{{ scheme.start_date || '-' }}
                                            </td>
                                            <td class="px-3 py-2.5 text-right">
                                                <span
                                                    v-if="isSchemeSelected(scheme)"
                                                    class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-1 text-[11px] font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                                >
                                                    <i class="icon-done text-xs"></i>
                                                    Assigned
                                                </span>
                                                <button
                                                    v-else
                                                    type="button"
                                                    class="primary-button !px-2.5 !py-1 text-xs cursor-pointer"
                                                    @click="selectAndAssignScheme(scheme)"
                                                >
                                                    Select & Assign
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination Bar -->
                            <div class="flex items-center justify-between pt-2 border-t border-gray-200 dark:border-gray-800 text-xs text-gray-500">
                                <div>
                                    Showing @{{ pagination.from || 0 }} to @{{ pagination.to || 0 }} of @{{ pagination.total || 0 }} schemes
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        class="secondary-button !px-2.5 !py-1 text-xs cursor-pointer"
                                        :disabled="pagination.current_page <= 1"
                                        :class="{ 'opacity-50 cursor-not-allowed': pagination.current_page <= 1 }"
                                        @click="changePage(pagination.current_page - 1)"
                                    >
                                        Previous
                                    </button>
                                    <span class="font-medium text-gray-700 dark:text-gray-300">
                                        Page @{{ pagination.current_page }} of @{{ pagination.last_page }}
                                    </span>
                                    <button
                                        type="button"
                                        class="secondary-button !px-2.5 !py-1 text-xs cursor-pointer"
                                        :disabled="pagination.current_page >= pagination.last_page"
                                        :class="{ 'opacity-50 cursor-not-allowed': pagination.current_page >= pagination.last_page }"
                                        @click="changePage(pagination.current_page + 1)"
                                    >
                                        Next
                                    </button>
                                </div>
                            </div>
                        </div>
                    </x-slot>

                    <x-slot:footer>
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.stagesSchemeModal.close()"
                        >
                            Close
                        </button>
                    </x-slot>
                </x-admin::modal>

                {!! view_render_event('admin.leads.view.stages.form_controls.after', ['lead' => $lead]) !!}
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-lead-stages', {
            template: '#v-lead-stages-template',

            data() {
                return {
                    isUpdating: false,

                    isPipelineDropdownOpen: false,

                    stageModalError: null,

                    leadUserId: @json($lead->user_id),

                    availableUsers: @json($allUsers),

                    currentUserId: {{ $currentUserId ?? 'null' }},

                    currentUserName: @json($currentUserName),

                    currentUserGroupIds: @json($currentUserGroupIds),

                    currentUserGroupNames: @json($currentUserGroupNames),

                    leadBranchId: @json($currentBranchId ?? null),

                    leadBranchName: @json($currentBranchName ?? null),

                    selectedAgentToAssign: null,

                    isAssigningAgent: false,

                    leadTypeId: @json($lead->lead_type_id),

                    leadTypeName: @json($lead->type?->name ?? ''),

                    currentPipeline: @json($lead->pipeline ?? $allPipelines->first()),

                    pipelines: @json($allPipelines),

                    currentStage: @json($lead->stage ?? $lead->pipeline?->stages?->first() ?? $allPipelines->first()?->stages?->first()),

                    nextStage: null,

                    stages: @json($lead->pipeline?->stages ?? $allPipelines->first()?->stages ?? []),

                    stageToggler: false,

                    products: @json($lead->products ? $lead->products->whereNotNull('product_id')->values() : []),

                    searchQuery: '',

                    availableSchemes: [],

                    isLoadingSchemes: false,

                    pagination: {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        from: 0,
                        to: 0,
                    },

                    debounceTimeout: null,

                    enquiries: @json($lead->enquiry_schemes ?? []),

                    personEmail: @json($primaryEmail ?? ''),

                    personPhone: @json($primaryPhone ?? ''),

                    partnerEmailInput: @json($primaryEmail ?? ''),

                    partnerPhoneInput: @json($primaryPhone ?? ''),
                }
            },

            mounted() {
                if (window.__AUURA_ENQUIRIES_CACHE__ && window.__AUURA_ENQUIRIES_CACHE__['{{ $lead->id }}']) {
                    this.enquiries = window.__AUURA_ENQUIRIES_CACHE__['{{ $lead->id }}'];
                }

                if (window.__LEAD_USER_ID__ && !this.leadUserId) {
                    this.leadUserId = window.__LEAD_USER_ID__;
                }

                this.handleLeadAgentUpdated = (payload) => {
                    if (payload && (payload.lead_id === undefined || payload.lead_id == '{{ $lead->id }}')) {
                        this.leadUserId = payload.user_id ?? null;
                        if (payload.branch_id) {
                            this.leadBranchId = payload.branch_id;
                        }
                        if (payload.branch_name) {
                            this.leadBranchName = payload.branch_name;
                        }
                    }
                };

                this.handleLeadBranchUpdated = (payload) => {
                    if (payload && (payload.lead_id === undefined || payload.lead_id == '{{ $lead->id }}')) {
                        if (payload.branch_id) {
                            this.leadBranchId = payload.branch_id;
                        }
                        if (payload.branch_name) {
                            this.leadBranchName = payload.branch_name;
                        }
                    }
                };

                this.$emitter.on('lead-agent-updated', this.handleLeadAgentUpdated);
                this.$emitter.on('lead-branch-updated', this.handleLeadBranchUpdated);
                if (window.emitter) {
                    window.emitter.on('lead-agent-updated', this.handleLeadAgentUpdated);
                    window.emitter.on('lead-branch-updated', this.handleLeadBranchUpdated);
                }

                this.$emitter.on('lead-products-updated', (products) => {
                    this.products = products || [];
                    if (this.nextStage && this.nextStage.code === 'won' && this.products.length && !this.nextStage.lead_value) {
                        const total = this.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || p.amount || 0), 0);
                        if (total > 0) this.nextStage.lead_value = total;
                    }
                });

                this.$emitter.on('lead-product-added', (product) => {
                    if (!product) return;
                    if (!this.products) this.products = [];
                    const exists = this.products.some(p => (p.product_id && p.product_id === product.product_id) || p.id === product.id);
                    if (!exists) {
                        this.products.push(product);
                    }
                    if (this.nextStage && this.nextStage.code === 'won' && this.products.length && !this.nextStage.lead_value) {
                        const total = this.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || p.amount || 0), 0);
                        if (total > 0) this.nextStage.lead_value = total;
                    }
                });

                this.$emitter.on('auura-enquiry-status-updated', (payload) => {
                    if (payload && payload.lead_user_id) {
                        this.leadUserId = payload.lead_user_id;
                        window.__LEAD_USER_ID__ = payload.lead_user_id;
                    }

                    if (this.enquiries && Array.isArray(this.enquiries)) {
                        const found = this.enquiries.find(e => e.id == payload.enquiry_id);
                        if (found) {
                            found.status = payload.status;
                        } else {
                            this.enquiries.push({ id: payload.enquiry_id, status: payload.status });
                        }
                    }

                    if (payload.products && Array.isArray(payload.products)) {
                        this.products = payload.products;
                    } else if (payload.assigned_product) {
                        if (!this.products) this.products = [];
                        const exists = this.products.some(p => (p.product_id && p.product_id === payload.assigned_product.product_id) || p.id === payload.assigned_product.id);
                        if (!exists) {
                            this.products.push(payload.assigned_product);
                        }
                    }

                    if (this.nextStage && this.nextStage.code === 'won' && this.products.length && !this.nextStage.lead_value) {
                        const total = this.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || p.amount || 0), 0);
                        if (total > 0) this.nextStage.lead_value = total;
                    }
                });
            },

            computed: {
                modalAvailableUsers() {
                    let users = this.availableUsers || [];
                    const currentId = this.currentUserId;
                    const userGroupIds = Array.isArray(this.currentUserGroupIds) ? this.currentUserGroupIds.map(Number) : [];
                    const userGroupNames = Array.isArray(this.currentUserGroupNames)
                        ? this.currentUserGroupNames.map(n => (n || '').toLowerCase().trim()).filter(Boolean)
                        : [];

                    let leadBranchId = this.leadBranchId ? Number(this.leadBranchId) : null;
                    let leadBranchName = (this.leadBranchName || '').toLowerCase().trim();

                    const matchesBranch = (candidate, branchId, branchName) => {
                        if (!candidate) return false;
                        if (branchId && Array.isArray(candidate.group_ids) && candidate.group_ids.map(Number).includes(branchId)) {
                            return true;
                        }
                        if (branchName && Array.isArray(candidate.group_names)) {
                            return candidate.group_names.some(gn => {
                                const g = (gn || '').toLowerCase().trim();
                                return g === branchName || g.includes(branchName) || branchName.includes(g);
                            });
                        }
                        return false;
                    };

                    let filtered = [];

                    // 1. If logged-in user belongs to branch group(s) ("for me and the branch (me)")
                    // e.g. "if i am madurai agent need to show only madurai agents"
                    if (userGroupIds.length > 0 || userGroupNames.length > 0) {
                        filtered = users.filter(user => {
                            if (currentId && user.id == currentId) {
                                return true;
                            }

                            if (userGroupIds.length > 0 && Array.isArray(user.group_ids)) {
                                const hasMatchingId = user.group_ids.some(gid => userGroupIds.includes(Number(gid)));
                                if (hasMatchingId) return true;
                            }

                            if (userGroupNames.length > 0 && Array.isArray(user.group_names)) {
                                const hasMatchingName = user.group_names.some(gn => {
                                    const g = (gn || '').toLowerCase().trim();
                                    return userGroupNames.some(ugn => g === ugn || g.includes(ugn) || ugn.includes(g));
                                });
                                if (hasMatchingName) return true;
                            }

                            return false;
                        });
                    }
                    // 2. If logged-in user has no branch (e.g. Super Admin), but lead has a branch
                    else if (leadBranchId || leadBranchName) {
                        filtered = users.filter(user => {
                            if (currentId && user.id == currentId) {
                                return true;
                            }

                            return matchesBranch(user, leadBranchId, leadBranchName);
                        });
                    }
                    // 3. Fallback: Super Admin with no lead branch
                    else {
                        filtered = users;
                    }

                    return filtered.sort((a, b) => {
                        if (a.id == currentId) return -1;
                        if (b.id == currentId) return 1;
                        return (a.name || '').localeCompare(b.name || '');
                    });
                },

                hasOpenEnquiries() {
                    if (!this.enquiries || !this.enquiries.length) return false;
                    return this.enquiries.some(e => !['Closed - Won', 'Closed - Lost'].includes(e.status));
                },

                isChitPipeline() {
                    const name = (this.currentPipeline?.name || '').toLowerCase();
                    return name.includes('chit');
                },

                isPartnerPipeline() {
                    const name = (this.currentPipeline?.name || '').toLowerCase();
                    return name.includes('partner')
                        || this.currentPipeline?.id === 161
                        || this.currentPipeline?.id === 7
                        || this.currentPipeline?.id === 26
                        || (this.leadTypeName || '').toLowerCase().includes('partner')
                        || this.leadTypeId == 1;
                },

                isMissingPartnerEmail() {
                    const email = (this.personEmail || '').trim();
                    return !email || !email.includes('@');
                },

                isMissingPartnerPhone() {
                    const phone = (this.personPhone || '').toString();
                    const cleanDigits = phone.replace(/\D/g, '');
                    return cleanDigits.length < 10;
                },

                hasMissingPartnerContact() {
                    return this.isPartnerPipeline && (this.isMissingPartnerEmail || this.isMissingPartnerPhone);
                },

                isRemarksWonPipeline() {
                    const name = (this.currentPipeline?.name || '').toLowerCase();
                    const isDefault = Boolean(this.currentPipeline?.is_default) || this.currentPipeline?.id === 1 || name.includes('default');
                    const isPartner = this.isPartnerPipeline;
                    return isDefault || isPartner;
                },

                modalWonRemarksLabel() {
                    return 'Reason / Remarks';
                },

                modalWonValueLabel() {
                    return (this.currentPipeline && this.currentPipeline.won_value_label)
                        ? this.currentPipeline.won_value_label
                        : "@lang('admin::app.leads.view.stages.won-value')";
                },

                modalLostReasonLabel() {
                    return (this.currentPipeline && this.currentPipeline.lost_reason_label)
                        ? this.currentPipeline.lost_reason_label
                        : "@lang('admin::app.leads.view.stages.lost-reason')";
                },

                modalDateLabel() {
                    if (this.nextStage && this.nextStage.code === 'won') {
                        return (this.currentPipeline && this.currentPipeline.won_date_label)
                            ? this.currentPipeline.won_date_label
                            : "@lang('admin::app.leads.view.stages.closed-at')";
                    }

                    return (this.currentPipeline && this.currentPipeline.lost_date_label)
                        ? this.currentPipeline.lost_date_label
                        : "@lang('admin::app.leads.view.stages.closed-at')";
                },

                wonLostStageNames() {
                    if (!this.stages || !Array.isArray(this.stages)) return '';
                    return this.stages.filter(stage => stage && ['won', 'lost'].includes(stage.code)).map(stage => stage.name).join('/');
                },

                wonLostStages() {
                    if (!this.stages || !Array.isArray(this.stages)) return [];
                    return this.stages.filter(stage => stage && ['won', 'lost'].includes(stage.code));
                },

                isClosedLead() {
                    return !!(this.currentStage && ['won', 'lost'].includes(this.currentStage.code));
                },

                isProspectLead() {
                    if (!this.currentStage) return false;
                    const code = (this.currentStage.code || '').toLowerCase();
                    const name = (this.currentStage.name || '').toLowerCase();
                    return code.includes('prospect') || name.includes('prospect');
                },

                isPipelineLocked() {
                    if (this.isClosedLead || this.isProspectLead) {
                        return true;
                    }

                    if (this.currentPipeline && !this.currentPipeline.is_default) {
                        return true;
                    }

                    return false;
                },

                allowedPipelines() {
                    if (!this.pipelines || !Array.isArray(this.pipelines)) return [];

                    // If currently in a dedicated pipeline, locked to this pipeline
                    if (this.currentPipeline && !this.currentPipeline.is_default) {
                        return this.pipelines.filter(p => p.id === this.currentPipeline.id);
                    }

                    const isPartner = this.leadTypeId == 1 || (this.leadTypeName || '').toLowerCase().includes('partner');
                    const isCustomer = this.leadTypeId == 2 || (this.leadTypeName || '').toLowerCase().includes('customer');

                    if (isPartner) {
                        // Partner leads can only be in Default Pipeline and Partners Onboarding
                        return this.pipelines.filter(p => p.is_default || p.id == 1 || (p.name || '').toLowerCase().includes('partner'));
                    }

                    if (isCustomer) {
                        // Customer leads can only be in Default Pipeline and Product pipelines (Chits, Loans, Insurance)
                        return this.pipelines.filter(p => p.is_default || p.id == 1 || !(p.name || '').toLowerCase().includes('partner'));
                    }

                    return this.pipelines;
                },

                isPipelineLockedReason() {
                    if (this.isClosedLead) {
                        return 'This lead is finalized as ' + (this.currentStage ? this.currentStage.name : 'Closed') + ' and its pipeline cannot be switched.';
                    }

                    if (this.isProspectLead) {
                        return 'Leads in Prospect stage cannot switch pipelines.';
                    }

                    if (this.currentPipeline && !this.currentPipeline.is_default) {
                        return 'This lead is locked to the "' + this.currentPipeline.name + '" pipeline and cannot be transferred to another pipeline.';
                    }

                    return 'Click to switch pipeline';
                },
            },

            methods: {
                isStageDisabled(stage) {
                    if (this.isClosedLead) return true;
                    if (!this.isProspectLead || !stage) return false;
                    const targetCode = (stage.code || '').toLowerCase();
                    const targetName = (stage.name || '').toLowerCase();
                    const isTargetProspectOrBeyond = targetCode.includes('prospect') || targetName.includes('prospect') || ['won', 'lost'].includes(targetCode);
                    return !isTargetProspectOrBeyond;
                },

                switchPipeline(pipeline) {
                    this.isPipelineDropdownOpen = false;

                    if (this.isClosedLead) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'This lead is finalized as ' + this.currentStage.name + ' and its pipeline cannot be switched.'
                        });
                        return;
                    }

                    if (this.isProspectLead) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Leads in Prospect stage cannot switch pipelines.'
                        });
                        return;
                    }

                    if (this.currentPipeline && !this.currentPipeline.is_default && this.currentPipeline.id !== pipeline?.id) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'This lead is locked to the "' + this.currentPipeline.name + '" pipeline and cannot be transferred to another pipeline.'
                        });
                        return;
                    }

                    if (!pipeline || (this.currentPipeline && this.currentPipeline.id === pipeline.id)) {
                        return;
                    }

                    const isTargetPartner = (pipeline.name || '').toLowerCase().includes('partner') || pipeline.id === 161;
                    const isTargetProduct = !pipeline.is_default && pipeline.id !== 1 && !isTargetPartner;

                    const isPartner = this.leadTypeId == 1 || (this.leadTypeName || '').toLowerCase().includes('partner');
                    const isCustomer = this.leadTypeId == 2 || (this.leadTypeName || '').toLowerCase().includes('customer');

                    if (isPartner && isTargetProduct) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Partner leads cannot be moved to product pipelines (Chits, Loans, Insurance). They can only be moved to Partners Onboarding.'
                        });
                        return;
                    }

                    if (isCustomer && isTargetPartner) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Customer leads cannot be moved to Partners Onboarding. They can only be moved to product pipelines (Chits, Loans, Insurance).'
                        });
                        return;
                    }

                    let confirmMessage = `Move this lead to the "${pipeline.name}" pipeline?`;
                    if (isTargetPartner && this.products && this.products.length > 0) {
                        confirmMessage = `Move this lead to the "${pipeline.name}" pipeline? Any chit scheme(s) attached to this lead will be automatically detached. Proceed?`;
                    }

                    if (!confirm(confirmMessage)) {
                        return;
                    }

                    this.isUpdating = true;
                    const firstStage = (pipeline.stages && pipeline.stages.length) ? pipeline.stages[0] : null;

                    this.$axios
                        .put("{{ route('admin.leads.pipeline.update', $lead->id) }}", {
                            'lead_pipeline_id': pipeline.id,
                            'lead_pipeline_stage_id': firstStage ? firstStage.id : null,
                        })
                        .then((response) => {
                            this.isUpdating = false;

                            if (response.data.schemes_detached) {
                                this.products = [];
                                this.$emitter.emit('lead-products-updated', []);
                            }

                            if (response.data.schemes_detached || isTargetPartner || isPartner) {
                                window.location.reload();
                                return;
                            }

                            this.currentPipeline = response.data.pipeline || pipeline;
                            this.stages = (response.data.pipeline && response.data.pipeline.stages)
                                ? response.data.pipeline.stages
                                : (pipeline.stages || []);
                            
                            const targetStageId = response.data.stage_id;
                            const matchedStage = this.stages.find(s => s.id === targetStageId);
                            this.currentStage = matchedStage || firstStage || this.currentStage;

                            if (response.data.lead_type_id) {
                                this.leadTypeId = response.data.lead_type_id;
                            }
                            if (response.data.lead_type_name) {
                                this.leadTypeName = response.data.lead_type_name;
                            }

                            if (this.$parent && this.$parent.$refs && this.$parent.$refs.activities) {
                                this.$parent.$refs.activities.get();
                            }

                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: response.data.message || `Moved to ${pipeline.name} pipeline!`
                            });
                        })
                        .catch((error) => {
                            this.isUpdating = false;
                            const msg = error.response && error.response.data && error.response.data.message
                                ? error.response.data.message
                                : 'Failed to switch pipeline.';
                            this.$emitter.emit('add-flash', { type: 'error', message: msg });
                        });
                },

                openModal(stage) {
                    if (this.isClosedLead) {
                        return;
                    }

                    if (this.currentStage && this.currentStage.code == stage.code) {
                        return;
                    }

                    // Dynamically synchronize any scheme assigned via Closed - Won enquiry
                    if (this.enquiries && Array.isArray(this.enquiries)) {
                        const wonEnquiries = this.enquiries.filter(e => e.status === 'Closed - Won' && e.scheme_id);
                        if (wonEnquiries.length > 0) {
                            if (!this.products) this.products = [];
                            wonEnquiries.forEach(e => {
                                const exists = this.products.some(p => 
                                    (p.product_id && (p.product_id === e.scheme_id || p.product_id == e.id)) || 
                                    (p.auura_scheme_id && p.auura_scheme_id === e.scheme_id)
                                );
                                if (!exists) {
                                    this.products.push({
                                        product_id: e.scheme_id,
                                        auura_scheme_id: e.scheme_id,
                                        name: e.scheme_name || 'Chit Scheme',
                                        partner_name: e.partner_name,
                                        chit_value: e.chit_value || 0,
                                        price: e.chit_value || 0,
                                        amount: e.chit_value || 0,
                                    });
                                }
                            });
                        }
                    }

                    this.stageModalError = null;
                    this.nextStage = { ...stage };

                    if (!this.leadUserId) {
                        if (window.__LEAD_USER_ID__) {
                            this.leadUserId = window.__LEAD_USER_ID__;
                        } else {
                            this.$axios.get("{{ route('admin.leads.view', $lead->id) }}", {
                                headers: { 'Accept': 'application/json' }
                            })
                            .then(response => {
                                if (response.data?.data?.user_id) {
                                    this.leadUserId = response.data.data.user_id;
                                    window.__LEAD_USER_ID__ = this.leadUserId;
                                }
                            })
                            .catch(() => {});
                        }
                    }
                    let initialVal = parseFloat('{{ (float)$lead->lead_value }}');
                    if ((!initialVal || initialVal <= 0) && this.leadSchemes && this.leadSchemes.length > 0) {
                        const schemeVal = parseFloat(this.leadSchemes[0].chit_value || this.leadSchemes[0].price || 0);
                        if (schemeVal > 0) {
                            initialVal = schemeVal;
                        }
                    }

                    this.nextStage.lead_value = initialVal > 0 ? initialVal : '';
                    this.nextStage.closed_at = '{{ now()->format('Y-m-d') }}';
                    this.nextStage.lost_reason = '';
                    this.nextStage.remarks = '';

                    if (stage.code === 'won') {
                        if (this.isPartnerPipeline) {
                            this.partnerEmailInput = this.personEmail || '';
                            this.partnerPhoneInput = this.personPhone || '';
                        }

                        if (this.isRemarksWonPipeline) {
                            this.nextStage.lead_value = 0;
                        } else if (this.products && this.products.length > 0) {
                            const chitTotal = this.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || p.amount || 0), 0);
                            if (chitTotal > 0) {
                                this.nextStage.lead_value = chitTotal;
                            }
                        }
                    }

                    this.$refs.stageUpdateModal.open();
                },

                openSchemeModal() {
                    this.$refs.stagesSchemeModal.open();
                    if (this.isChitPipeline && !this.availableSchemes.length) {
                        this.fetchSchemes(1);
                    }
                },

                onSearchInput() {
                    if (!this.isChitPipeline) return;
                    clearTimeout(this.debounceTimeout);
                    this.debounceTimeout = setTimeout(() => {
                        this.fetchSchemes(1);
                    }, 300);
                },

                submitSearch() {
                    if (!this.isChitPipeline) return;
                    clearTimeout(this.debounceTimeout);
                    this.fetchSchemes(1);
                },

                changePage(page) {
                    if (!this.isChitPipeline) return;
                    if (page >= 1 && page <= this.pagination.last_page) {
                        this.fetchSchemes(page);
                    }
                },

                fetchSchemes(page = 1, sync = false) {
                    if (!this.isChitPipeline) {
                        this.availableSchemes = [];
                        return;
                    }

                    this.isLoadingSchemes = true;
                    const params = {
                        query: this.searchQuery,
                        page: page,
                        limit: 5,
                        pipeline_id: this.currentPipeline?.id,
                        lead_id: @json($lead->id),
                    };
                    if (sync) {
                        params.sync = 1;
                    }
                    this.$axios.get("{{ route('admin.products.search') }}", { params })
                        .then(response => {
                            const resData = response.data;
                            this.availableSchemes = resData.data || [];
                            if (resData.meta) {
                                this.pagination = {
                                    current_page: resData.meta.current_page,
                                    last_page: resData.meta.last_page,
                                    total: resData.meta.total,
                                    from: resData.meta.from,
                                    to: resData.meta.to,
                                };
                            } else {
                                this.pagination = {
                                    current_page: page,
                                    last_page: 1,
                                    total: this.availableSchemes.length,
                                    from: this.availableSchemes.length ? 1 : 0,
                                    to: this.availableSchemes.length,
                                };
                            }
                        })
                        .catch(error => {
                            console.error('Failed to fetch schemes:', error);
                            this.availableSchemes = [];
                        })
                        .finally(() => {
                            this.isLoadingSchemes = false;
                        });
                },

                isSchemeSelected(scheme) {
                    if (!this.products || !this.products.length) return false;
                    return this.products.some(p => 
                        p.product_id == scheme.id || 
                        p.id == scheme.id || 
                        (scheme.auura_scheme_id && (p.auura_scheme_id == scheme.auura_scheme_id || p.product_id == scheme.auura_scheme_id))
                    );
                },

                selectAndAssignScheme(scheme) {
                    const price = parseFloat(scheme.chit_value || scheme.price || 0);

                    this.$axios.post('{{ route('admin.leads.product.add', $lead->id) }}', {
                        _method: 'PUT',
                        product_id: scheme.id,
                        name: scheme.name,
                        price: price,
                        quantity: 1,
                        amount: price,
                        partner_name: scheme.partner_name || null,
                        chit_type: scheme.chit_type || null,
                        auction_method: scheme.auction_method || null,
                        chit_value: scheme.chit_value || null,
                        start_date: scheme.start_date || null,
                        auura_scheme_id: scheme.auura_scheme_id || null,
                    })
                    .then(response => {
                        const newProduct = {
                            id: response.data.data.id,
                            product_id: scheme.id,
                            name: scheme.name,
                            price: price,
                            quantity: 1,
                            amount: price,
                            partner_name: scheme.partner_name || null,
                            chit_type: scheme.chit_type || null,
                            auction_method: scheme.auction_method || null,
                            chit_value: scheme.chit_value || null,
                            start_date: scheme.start_date || null,
                            auura_scheme_id: scheme.auura_scheme_id || null,
                            auura_assignment_id: response.data.data.auura_assignment_id || null,
                        };

                        if (!this.products) this.products = [];
                        const exists = this.products.some(p => 
                            (p.product_id && (p.product_id == scheme.id || (scheme.auura_scheme_id && p.auura_scheme_id == scheme.auura_scheme_id))) || 
                            p.id == response.data.data.id
                        );
                        if (!exists) {
                            this.products.push(newProduct);
                        } else {
                            const idx = this.products.findIndex(p => 
                                (p.product_id && (p.product_id == scheme.id || (scheme.auura_scheme_id && p.auura_scheme_id == scheme.auura_scheme_id))) || 
                                p.id == response.data.data.id
                            );
                            if (idx !== -1) {
                                this.products[idx] = newProduct;
                            }
                        }

                        const total = this.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || p.amount || 0), 0);
                        if (total > 0) {
                            this.nextStage.lead_value = total;
                        }

                        this.$refs.stagesSchemeModal.close();
                        this.$emitter.emit('lead-products-updated', this.products);
                        this.$emitter.emit('add-flash', { type: 'success', message: 'Scheme assigned successfully.' });
                    })
                    .catch(error => {
                        console.error('Error assigning scheme:', error);
                        this.$emitter.emit('add-flash', { type: 'error', message: 'Failed to assign scheme.' });
                    });
                },

                handleFormSubmit(params) {
                    if (this.isUpdating) {
                        return;
                    }

                    let payload = {
                        'lead_pipeline_stage_id': this.nextStage ? this.nextStage.id : null,
                        'user_id': this.leadUserId,
                        ...params
                    };

                    if (this.nextStage && this.nextStage.code == 'won') {
                        if (this.isPartnerPipeline) {
                            if (this.isMissingPartnerEmail) {
                                payload.person_email = params.person_email ?? this.partnerEmailInput;
                            } else {
                                payload.person_email = this.personEmail;
                            }

                            if (this.isMissingPartnerPhone) {
                                payload.person_phone = params.person_phone ?? this.partnerPhoneInput;
                            } else {
                                payload.person_phone = this.personPhone;
                            }
                        }

                        if (this.isRemarksWonPipeline) {
                            payload.remarks = params.remarks ?? (this.nextStage.remarks ?? '');
                            payload.lost_reason = payload.remarks;
                            payload.lead_value = 0;
                        } else {
                            payload.lead_value = params.lead_value ?? (this.nextStage.lead_value ?? null);
                        }
                        payload.closed_at = params.closed_at ?? (this.nextStage.closed_at ?? null);
                    } else if (this.nextStage && this.nextStage.code == 'lost') {
                        payload.lost_reason = params.lost_reason ?? (this.nextStage.lost_reason ?? null);
                        payload.closed_at = params.closed_at ?? (this.nextStage.closed_at ?? null);
                    }

                    this.update(this.nextStage, payload);
                },

                update(stage, params = null) {
                    if (this.isClosedLead) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'This lead is finalized as ' + this.currentStage.name + ' and cannot be moved to another stage.'
                        });
                        return;
                    }

                    if (this.currentStage && this.currentStage.code == stage.code) {
                        return;
                    }

                    if (!this.leadUserId && stage && ['won', 'lost'].includes(stage.code)) {
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: 'Please assign an agent to this lead before marking it as ' + (stage.name || stage.code) + '.'
                        });
                        return;
                    }

                    this.isUpdating = true;
                    this.stageModalError = null;

                    this.$axios
                        .put("{{ route('admin.leads.stage.update', $lead->id) }}", params ?? {
                            'lead_pipeline_stage_id': stage.id,
                            'user_id': this.leadUserId
                        })
                        .then ((response) => {
                            this.isUpdating = false;
                            this.$refs.stageUpdateModal.close();

                            this.currentStage = stage;

                            if (params && params.person_email) {
                                this.personEmail = params.person_email;
                            }
                            if (params && params.person_phone) {
                                this.personPhone = params.person_phone;
                            }

                            if (response.data && response.data.products) {
                                this.products = response.data.products;
                                this.$emitter.emit('lead-products-updated', response.data.products);
                            }

                            this.$emitter.emit('lead-stage-updated', stage);

                            if (this.$parent && this.$parent.$refs && this.$parent.$refs.activities) {
                                this.$parent.$refs.activities.get();
                            }

                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                            if (window.recordLeadActivity) {
                                window.recordLeadActivity({{ $lead->id }}, 'stage_change');
                            }
                        })
                        .catch ((error) => {
                            this.isUpdating = false;
                            const errorMsg = error.response?.data?.message || 'Failed to update stage.';
                            this.stageModalError = errorMsg;
                            this.$emitter.emit('add-flash', { type: 'error', message: errorMsg });
                        });
                },

                assignAgentFromModal() {
                    if (!this.selectedAgentToAssign) return;
                    this.isAssigningAgent = true;
                    const selectedUser = this.availableUsers.find(u => u.id == this.selectedAgentToAssign);
                    const userName = selectedUser ? selectedUser.name : '';

                    this.$axios.put("{{ route('admin.leads.attributes.update', $lead->id) }}", {
                        user_id: this.selectedAgentToAssign,
                    })
                    .then((res) => {
                        this.leadUserId = this.selectedAgentToAssign;
                        this.isAssigningAgent = false;
                        window.__LEAD_USER_ID__ = this.selectedAgentToAssign;

                        const payload = {
                            user_id: this.selectedAgentToAssign,
                            user_name: userName,
                            branch_id: res.data?.branch_id,
                            branch_name: res.data?.branch_name,
                            lead_id: '{{ $lead->id }}',
                        };

                        if (this.$emitter) {
                            this.$emitter.emit('lead-agent-updated', payload);
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: userName ? 'Auura Agent assigned to ' + userName : 'Agent assigned.',
                            });
                        }
                        if (window.emitter) {
                            window.emitter.emit('lead-agent-updated', payload);
                        }
                    })
                    .catch((err) => {
                        this.isAssigningAgent = false;
                        const msg = err.response?.data?.message || 'Failed to assign agent.';
                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', { type: 'error', message: msg });
                        }
                    });
                },

                navigateToAuuraTab() {
                    this.$refs.stageUpdateModal.close();

                    this.$emitter.emit('change-activity-tab', 'auura_app');

                    this.$nextTick(() => {
                        const auuraTabBtn = document.querySelector('[data-tab-name="auura_app"]');
                        if (auuraTabBtn) {
                            auuraTabBtn.click();
                        }

                        setTimeout(() => {
                            const targetElement = document.getElementById('auura-guardrail-banner')
                                || document.querySelector('[data-tab-name="auura_app"]');
                            if (targetElement) {
                                targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }, 150);
                    });
                },
            },
        });
    </script>
@endPushOnce
