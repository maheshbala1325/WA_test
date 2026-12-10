@php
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
@endphp

{!! view_render_event('admin.leads.index.kanban.before') !!}

<!-- Kanban Vue Component -->
<v-leads-kanban ref="leadsKanban">
    <div class="flex flex-col gap-4">
        <!-- Shimmer -->
        <x-admin::shimmer.leads.index.kanban />
    </div>
</v-leads-kanban>

{!! view_render_event('admin.leads.index.kanban.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-leads-kanban-template"
    >
        <template v-if="isLoading">
            <div class="flex flex-col gap-4">
                <x-admin::shimmer.leads.index.kanban />
            </div>
        </template>

        <template v-else>
            <div class="flex flex-col gap-4">
                @include('admin::leads.index.kanban.toolbar')

                {!! view_render_event('admin.leads.index.kanban.content.before') !!}

                <div class="flex gap-2.5 overflow-x-auto max-h-[calc(100vh-300px)]">
                    <!-- Stage Cards -->
                    <div
                        class="flex min-w-[275px] max-w-[275px] flex-col gap-1 rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900"
                        v-for="(stage, index) in stageLeads"
                    >
                        {!! view_render_event('admin.leads.index.kanban.content.stage.header.before') !!}

                        <!-- Stage Header -->
                        <div class="flex flex-col px-2 py-3">
                            <!-- Stage Title and Action -->
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-xs font-semibold dark:text-white">
                                        @{{ stage.name }} (@{{ stage.leads.meta.total }})
                                    </span>
                                    <span v-if="stage.lead_value && parseFloat(stage.lead_value) > 0" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                        @{{ stage.formatted_lead_value }}
                                    </span>
                                </div>

                                @if (bouncer()->hasPermission('leads.create'))
                                    <a
                                        :href="'{{ route('admin.leads.create') }}' + '?stage_id=' + stage.id"
                                        class="icon-add cursor-pointer rounded p-1 text-lg text-gray-600 transition-all hover:bg-gray-200 hover:text-gray-800 dark:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-white"
                                        target="_blank"
                                    >
                                    </a>
                                @endif
                            </div>
                        </div>

                        {!! view_render_event('admin.leads.index.kanban.content.stage.header.after') !!}

                        {!! view_render_event('admin.leads.index.kanban.content.stage.body.before') !!}

                        <!-- Draggable Stage Lead Cards -->
                        <draggable
                            class="flex h-[calc(100vh-317px)] flex-col gap-2 overflow-y-auto p-2"
                            :class="{ 'justify-center': stage.leads.data.length === 0 }"
                            ghost-class="draggable-ghost"
                            handle=".lead-item"
                            v-bind="{animation: 200}"
                            :list="stage.leads.data"
                            item-key="id"
                            :group="{ name: 'leads', pull: !['won', 'lost'].includes(stage.code) }"
                            @scroll="handleScroll(stage, $event)"
                            @change="handleUpdate(stage, $event)"
                        >
                            <template #header>
                                <div
                                    class="flex flex-col items-center justify-center"
                                    v-if="! stage.leads.data.length"
                                >
                                    <img
                                        class="dark:mix-blend-exclusion dark:invert"
                                        src="{{ vite()->asset('images/empty-placeholders/pipedrive.svg') }}"
                                    >

                                    <div class="flex flex-col items-center gap-4">
                                        <div class="flex flex-col items-center gap-2">
                                            <p class="!text-base font-semibold dark:text-white">
                                                @lang('admin::app.leads.index.kanban.empty-list')
                                            </p>

                                            <p class="!text-sm text-gray-400 dark:text-gray-400">
                                                @lang('admin::app.leads.index.kanban.empty-list-description')
                                            </p>
                                        </div>

                                        @if (bouncer()->hasPermission('leads.create'))
                                            <a
                                                :href="'{{ route('admin.leads.create') }}' + '?stage_id=' + stage.id"
                                                class="secondary-button"
                                            >
                                                @lang('admin::app.leads.index.kanban.create-lead-btn')
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </template>

                            <!-- Lead Card -->
                            <template #item="{ element, index }">
                                {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.before') !!}

                                <a
                                    class="flex flex-col gap-5 rounded-lg border border-gray-300 shadow-xl shadow-slate-200 bg-gray-100 p-2 dark:border-gray-400 dark:bg-gray-400"
                                    :class="{
                                        'lead-item cursor-pointer': !['won', 'lost'].includes(stage.code),
                                        'cursor-default': ['won', 'lost'].includes(stage.code)
                                    }"
                                    :href="'{{ route('admin.leads.view', 'replaceId', false) }}'.replace('replaceId', element.id)"
                                >
                                    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.header.before') !!}

                                    <!-- Header -->
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center gap-1">
                                            <x-admin::avatar ::name="element.person ? element.person.name : 'Unknown'" />

                                            <div class="flex flex-col gap-0.5">
                                                <span class="text-xs font-medium">
                                                    @{{ element.person ? element.person.name : 'Unknown' }}
                                                </span>

                                                <span class="text-[10px] leading-normal">
                                                    @{{ element.person && element.person.organization ? element.person.organization.name : '' }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <span class="rounded bg-gray-200/90 px-1.5 py-0.5 text-[10px] font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                                #@{{ element.id }}
                                            </span>

                                            <div
                                                class="group relative"
                                                v-if="element.rotten_days > 0"
                                            >
                                                <span class="icon-rotten cursor-default text-xl text-rose-600"></span>

                                                <div class="absolute -top-1 right-7 hidden w-max flex-col items-center group-hover:flex">
                                                    <span class="whitespace-no-wrap relative rounded-md bg-black px-4 py-2 text-xs leading-none text-white shadow-lg">
                                                        @{{ "@lang('admin::app.leads.index.kanban.rotten-days', ['days' => 'replaceDays'])".replace('replaceDays', Math.floor(element.rotten_days)) }}
                                                    </span>

                                                    <div class="absolute -right-1 top-2 h-3 w-3 rotate-45 bg-black"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.header.after') !!}

                                    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.title.before') !!}

                                    <!-- Lead Title / Appropriate Enquiry Content -->
                                    <p
                                        class="text-xs font-medium text-gray-800 dark:text-gray-200"
                                        v-if="getLeadDisplayTitle(element)"
                                    >
                                        @{{ getLeadDisplayTitle(element) }}
                                    </p>

                                    {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.title.after') !!}

                                    <div class="flex flex-wrap gap-1">
                                        <!-- Amount / Chit Value Pill -->
                                        <div
                                            class="flex items-center gap-1 rounded-xl bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 shadow-2xs"
                                            v-if="element.lead_value && parseFloat(element.lead_value) > 0"
                                            title="Chit / Lead Value"
                                        >
                                            <span>₹</span> @{{ element.formatted_lead_value ? element.formatted_lead_value.replace(/[^0-9,.]/g, '') : Number(element.lead_value).toLocaleString('en-IN') }}
                                        </div>

                                        <div
                                            class="flex items-center gap-1 rounded-xl bg-gray-200 px-2 py-1 text-xs font-medium dark:bg-gray-800 dark:text-white"
                                            v-if="element.user"
                                        >
                                            <span class="icon-settings-user text-sm"></span>

                                            @{{ element.user.name }}
                                        </div>

                                        <!-- Active Viewers (Presence) -->
                                        <div
                                            class="flex items-center gap-1 rounded-xl bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-200 cursor-help"
                                            v-if="Array.isArray(element.active_viewers) && element.active_viewers.length > 0"
                                            :title="'Currently viewing: ' + element.active_viewers.map(v => v.name || v.user_name || 'Agent').join(', ')"
                                        >
                                            <span>👁️</span> @{{ element.active_viewers.length }}
                                        </div>



                                        <div
                                            class="rounded-xl bg-gray-200 px-2 py-1 text-xs font-medium dark:bg-gray-800 dark:text-white"
                                            v-if="element.source"
                                        >
                                            @{{ element.source.name }}
                                        </div>

                                        <div
                                            class="rounded-xl bg-gray-200 px-2 py-1 text-xs font-medium dark:bg-gray-800 dark:text-white"
                                            v-if="element.type"
                                        >
                                            @{{ element.type.name }}
                                        </div>

                                        <!-- Tags -->
                                        <template v-for="tag in element.tags">
                                            {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.tag.before') !!}

                                            <div
                                                class="rounded-xl bg-gray-200 px-2 py-1 text-xs font-medium dark:bg-gray-800"
                                                :style="{
                                                    backgroundColor: tag.color,
                                                    color: tagTextColor[tag.color]
                                                }"
                                            >
                                                @{{ tag.name }}
                                            </div>

                                            {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.tag.after') !!}
                                        </template>
                                    </div>
                                </a>

                                {!! view_render_event('admin.leads.index.kanban.content.stage.body.card.after') !!}
                            </template>
                        </draggable>

                        {!! view_render_event('admin.leads.index.kanban.content.stage.body.after') !!}
                    </div>
                </div>

                {!! view_render_event('admin.leads.index.kanban.content.after') !!}
            </div>

            <!-- Show modal for additional information while updating the leads into won or lost stage. -->
            <x-admin::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
                ref="stageUpdateForm"
                >
                <form @submit="handleSubmit($event, handleFormSubmit)">
                    <!-- Modal -->
                    <x-admin::modal
                        ref="stageUpdateModal"
                        @toggle="handleCloseModal"
                    >
                        <!-- Header -->
                        <x-slot:header>
                            <h3 class="text-base font-semibold dark:text-white">
                                @lang('admin::app.leads.index.kanban.stages.need-more-info')
                            </h3>
                        </x-slot>

                        <!-- Content -->
                        <x-slot:content>
                            <template v-if="finalized.stage">
                                <x-admin::form.control-group.control
                                    type="hidden"
                                    name="lead_pipeline_stage_id"
                                    ::value="finalized.stage.id"
                                />

                                <!-- Error Alert Box from Backend Validation -->
                                <div v-if="finalized.error" class="mb-4 rounded-xl border border-red-300/80 bg-red-50/80 p-3.5 text-xs text-red-900 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200 flex items-start gap-2.5 shadow-2xs">
                                    <svg class="w-4 h-4 text-red-600 dark:text-red-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-semibold text-red-900 dark:text-red-200">
                                            Cannot Update Stage
                                        </h4>
                                        <p class="mt-1 text-xs text-red-800 dark:text-red-300 leading-relaxed font-normal">@{{ finalized.error }}</p>

                                        <div v-if="hasOpenEnquiries(finalized.lead) || (finalized.error && finalized.error.toLowerCase().includes('enquir'))" class="mt-2.5">
                                            <button
                                                type="button"
                                                class="secondary-button inline-flex items-center gap-1.5 !px-3 !py-1.5 text-xs font-semibold text-red-900 border-red-300 bg-white hover:bg-red-100 hover:text-red-950 dark:bg-gray-900 dark:text-red-200 dark:border-red-800 dark:hover:bg-red-950/60 transition-all cursor-pointer shadow-2xs"
                                                @click="navigateToAuuraTab(finalized.lead?.id)"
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
                                <div v-if="(!finalized.lead || !finalized.lead.user_id) && finalized.stage && ['won', 'lost'].includes(finalized.stage.code)" class="mb-4 rounded-xl border border-amber-300/80 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200 flex items-start gap-2.5 shadow-2xs">
                                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                            Agent Assignment Required
                                        </h4>
                                        <p class="mt-1 text-xs text-amber-800 dark:text-amber-300 leading-relaxed font-normal">
                                            Please assign an Auura Agent to this lead before marking it as @{{ finalized.stage.name }}.
                                        </p>
                                        <div class="mt-2.5 flex items-center gap-2">
                                            <select
                                                class="rounded-md border border-amber-300 bg-white px-2.5 py-1 text-xs text-gray-800 focus:outline-none focus:ring-1 focus:ring-amber-500 dark:border-amber-800 dark:bg-gray-900 dark:text-white"
                                                :disabled="isAssigningAgent"
                                                v-model="selectedAgentToAssign"
                                                @change="assignAgentFromKanbanModal"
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
                                <div v-if="hasOpenEnquiries(finalized.lead) && ['won', 'lost'].includes(finalized.stage.code)" class="mb-4 rounded-xl border border-amber-300/80 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200 flex items-start gap-2.5 shadow-2xs">
                                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                            Stage Progression Guardrail
                                        </h4>
                                        <p class="mt-1 text-xs text-amber-800 dark:text-amber-300 leading-relaxed font-normal">
                                            All enquiries on this lead must be updated to <span class="font-semibold text-amber-950 dark:text-white">Closed - Won</span> or <span class="font-semibold text-amber-950 dark:text-white">Closed - Lost</span> before moving this lead to the @{{ finalized.stage.name }} stage.
                                        </p>

                                        <div class="mt-2.5">
                                            <button
                                                type="button"
                                                class="secondary-button inline-flex items-center gap-1.5 !px-3 !py-1.5 text-xs font-semibold text-amber-900 border-amber-300 bg-white hover:bg-amber-100 hover:text-amber-950 dark:bg-gray-900 dark:text-amber-200 dark:border-amber-800 dark:hover:bg-amber-950/60 transition-all cursor-pointer shadow-2xs"
                                                @click="navigateToAuuraTab(finalized.lead?.id)"
                                            >
                                                <svg class="w-3.5 h-3.5 text-current shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                                </svg>
                                                Close Enquiries
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Won Value & Scheme Details -->
                                <template v-if="finalized.stage.code == 'won'">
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
                                                        ::value="finalized.person_email"
                                                        v-model="finalized.person_email"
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
                                                        ::value="finalized.person_phone"
                                                        v-model="finalized.person_phone"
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
                                                ::value="finalized.lead?.remarks || finalized.lead?.lost_reason || ''"
                                                ::placeholder="'Enter ' + modalWonRemarksLabel.toLowerCase()"
                                                rows="3"
                                            />

                                            <x-admin::form.control-group.error control-name="remarks"/>
                                        </x-admin::form.control-group>
                                    </template>

                                    <!-- Amount & Schemes for Product Pipelines (Chits, Loans, Insurance) -->
                                    <template v-else>
                                        <!-- Assigned Schemes Details (Static) -->
                                        <template v-if="finalized.lead?.products && finalized.lead.products.length">
                                            <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-900/60">
                                                <div class="flex items-center justify-between mb-2">
                                                    <div class="flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        <span class="icon-product text-base text-brandColor"></span>
                                                        Assigned Scheme Details
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-brandColor dark:bg-blue-950 dark:text-blue-300">
                                                            @{{ finalized.lead.products.length }} Assigned
                                                        </span>
                                                        <button
                                                            type="button"
                                                            class="text-[11px] font-medium text-brandColor hover:underline cursor-pointer"
                                                            @click="openKanbanSchemeModal"
                                                        >
                                                            + Add Scheme
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="space-y-2">
                                                    <div
                                                        v-for="(prod, idx) in finalized.lead.products"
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
                                            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/50 dark:bg-amber-950/30">
                                                <div class="flex items-start gap-3">
                                                    <span class="icon-warning text-xl text-amber-600 dark:text-amber-400 mt-0.5"></span>
                                                    <div class="flex-1">
                                                        <h4 class="text-sm font-semibold text-amber-800 dark:text-amber-300">
                                                            Scheme Assignment Required
                                                        </h4>
                                                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-1">
                                                            At least one scheme must be assigned to this lead before marking it as Won.
                                                        </p>
                                                        <div class="mt-3">
                                                            <button
                                                                type="button"
                                                                class="secondary-button inline-flex items-center gap-1.5 !px-3 !py-1.5 text-xs font-semibold text-brandColor border-brandColor/40 hover:bg-brandColor hover:text-white transition-all cursor-pointer"
                                                                @click="openKanbanSchemeModal"
                                                            >
                                                                <i class="icon-product text-sm"></i>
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
                                                ::value="parseFloat(finalized.lead?.lead_value) > 0 ? parseFloat(finalized.lead.lead_value) : (parseFloat(finalized.lead?.products?.[0]?.chit_value || finalized.lead?.products?.[0]?.price || 0) > 0 ? parseFloat(finalized.lead.products[0].chit_value || finalized.lead.products[0].price) : '')"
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
                                    />

                                    <x-admin::form.control-group.error control-name="closed_at"/>
                                </x-admin::form.control-group>
                            </template>
                        </x-slot>

                        <!-- Footer -->
                        <x-slot:footer>
                            <x-admin::button
                                class="primary-button"
                                :title="trans('admin::app.leads.index.kanban.stages.save-btn')"
                                ::loading="finalized.updating"
                                ::disabled="finalized.updating || (hasOpenEnquiries(finalized.lead) && ['won', 'lost'].includes(finalized.stage?.code)) || (finalized.stage?.code == 'won' && !isRemarksWonPipeline && isChitPipeline && (!finalized.lead?.products || !finalized.lead.products.length)) || ((!finalized.lead || !finalized.lead.user_id) && finalized.stage && ['won', 'lost'].includes(finalized.stage?.code))"
                            />
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>

            <!-- Scheme Selection Modal for Kanban Won Stage -->
            <x-admin::modal ref="kanbanSchemeModal" size="extra-large">
                <x-slot:header>
                    <div class="flex items-center gap-2">
                        <span class="icon-product text-2xl text-brandColor"></span>
                        <div class="flex flex-col">
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Choose Scheme for Won Lead
                            </h3>
                            <span class="text-xs text-gray-500">
                                <span v-if="isChitPipeline">Select a chit scheme to assign before marking this lead as Won</span>
                                <span v-else>Scheme management for the @{{ pipeline?.name || 'current' }} pipeline</span>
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
                            Schemes for the <strong>@{{ pipeline?.name || 'current' }}</strong> pipeline are not available in this release. Specific schemes for this pipeline will be available in an upcoming release.
                        </p>
                    </div>

                    <!-- Chit Pipeline Schemes Content -->
                    <div v-else class="flex flex-col gap-4" @keydown.enter.prevent.stop="submitKanbanSchemeSearch">
                        <!-- Search Bar -->
                        <div class="relative flex items-center">
                            <input
                                type="text"
                                v-model="schemeSearchQuery"
                                @input="onKanbanSchemeSearchInput"
                                @keydown.enter.prevent.stop="submitKanbanSchemeSearch"
                                placeholder="Search by Scheme Name, Partner Name, Chit Value (₹), Chit Type, Auction Method... (Press Enter to search)"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-brandColor focus:outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white"
                            />
                            <span class="absolute right-3 flex items-center">
                                <span v-if="isLoadingSchemes" class="icon-spinner text-lg animate-spin text-brandColor"></span>
                                <span v-else class="icon-search text-lg text-gray-400 cursor-pointer" @click="submitKanbanSchemeSearch"></span>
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
                                                v-if="isKanbanSchemeSelected(scheme)"
                                                class="inline-flex items-center gap-1 rounded bg-emerald-100 px-2 py-1 text-[11px] font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                            >
                                                <i class="icon-done text-xs"></i>
                                                Assigned
                                            </span>
                                            <button
                                                v-else
                                                type="button"
                                                class="primary-button !px-2.5 !py-1 text-xs cursor-pointer"
                                                @click="selectAndAssignKanbanScheme(scheme)"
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
                                Showing @{{ schemePagination.from || 0 }} to @{{ schemePagination.to || 0 }} of @{{ schemePagination.total || 0 }} schemes
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="secondary-button !px-2.5 !py-1 text-xs cursor-pointer"
                                    :disabled="schemePagination.current_page <= 1"
                                    :class="{ 'opacity-50 cursor-not-allowed': schemePagination.current_page <= 1 }"
                                    @click="changeKanbanSchemePage(schemePagination.current_page - 1)"
                                >
                                    Previous
                                </button>
                                <span class="font-medium text-gray-700 dark:text-gray-300">
                                    Page @{{ schemePagination.current_page }} of @{{ schemePagination.last_page }}
                                </span>
                                <button
                                    type="button"
                                    class="secondary-button !px-2.5 !py-1 text-xs cursor-pointer"
                                    :disabled="schemePagination.current_page >= schemePagination.last_page"
                                    :class="{ 'opacity-50 cursor-not-allowed': schemePagination.current_page >= schemePagination.last_page }"
                                    @click="changeKanbanSchemePage(schemePagination.current_page + 1)"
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
                        @click="$refs.kanbanSchemeModal.close()"
                    >
                        Close
                    </button>
                </x-slot:footer>
            </x-admin::modal>
        </template>
    </script>

    <script type="module">
        app.component('v-leads-kanban', {
            template: '#v-leads-kanban-template',

            data() {
                return {
                    pipeline: @json($pipeline),

                    availableUsers: @json($allUsers),

                    currentUserId: {{ $currentUserId ?? 'null' }},

                    currentUserName: @json($currentUserName),

                    currentUserGroupIds: @json($currentUserGroupIds),

                    currentUserGroupNames: @json($currentUserGroupNames),

                    selectedAgentToAssign: null,

                    isAssigningAgent: false,

                    leadScope: @json($activeLeadScope ?? 'mine'),

                    available: {
                        columns: @json($columns),
                    },

                    applied: {
                        filters: {
                            columns: [],
                        }
                    },

                    finalized: {
                        lead: null,
                        stage: null,
                        updating: false,
                        error: null,
                        person_email: '',
                        person_phone: '',
                    },

                    stages: @json($pipeline?->stages?->toArray() ?? []),

                    stageLeads: {},

                    isLoading: true,

                    isLoadingMore: false,

                    tagTextColor: {
                        '#FEE2E2': '#DC2626',
                        '#FFEDD5': '#EA580C',
                        '#FEF3C7': '#D97706',
                        '#FEF9C3': '#CA8A04',
                        '#ECFCCB': '#65A30D',
                        '#DCFCE7': '#16A34A',
                    },

                    schemeSearchQuery: '',

                    availableSchemes: [],

                    isLoadingSchemes: false,

                    schemePagination: {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        from: 0,
                        to: 0,
                    },

                    schemeDebounceTimeout: null,
                };
            },

            computed: {
                /**
                 * Computes the total amount of leads across all stages.
                 *
                 * @return {number} The total amount of leads.
                 */
                totalStagesAmount() {
                    let totalAmount = 0;

                    for (let [key, stage] of Object.entries(this.stageLeads)) {
                        totalAmount += parseFloat(stage.lead_value);
                    }

                    return totalAmount;
                },

                isChitPipeline() {
                    const name = (this.pipeline?.name || '').toLowerCase();
                    return name.includes('chit');
                },

                isPartnerPipeline() {
                    const name = (this.pipeline?.name || '').toLowerCase();
                    const leadType = (this.finalized?.lead?.type?.name || '').toLowerCase();
                    return name.includes('partner')
                        || this.pipeline?.id === 161
                        || this.pipeline?.id === 7
                        || this.pipeline?.id === 26
                        || leadType.includes('partner')
                        || this.finalized?.lead?.lead_type_id == 1;
                },

                isMissingPartnerEmail() {
                    const email = (this.finalized?.person_email || '').trim();
                    return !email || !email.includes('@');
                },

                isMissingPartnerPhone() {
                    const phone = (this.finalized?.person_phone || '').toString();
                    const cleanDigits = phone.replace(/\D/g, '');
                    return cleanDigits.length < 10;
                },

                hasMissingPartnerContact() {
                    return this.isPartnerPipeline && (this.isMissingPartnerEmail || this.isMissingPartnerPhone);
                },

                isRemarksWonPipeline() {
                    const name = (this.pipeline?.name || '').toLowerCase();
                    const isDefault = Boolean(this.pipeline?.is_default) || this.pipeline?.id === 1 || name.includes('default');
                    const isPartner = this.isPartnerPipeline;
                    return isDefault || isPartner;
                },

                modalWonRemarksLabel() {
                    return 'Reason / Remarks';
                },

                modalWonValueLabel() {
                    return (this.pipeline && this.pipeline.won_value_label)
                        ? this.pipeline.won_value_label
                        : "@lang('admin::app.leads.index.kanban.stages.won-value')";
                },

                modalLostReasonLabel() {
                    return (this.pipeline && this.pipeline.lost_reason_label)
                        ? this.pipeline.lost_reason_label
                        : "@lang('admin::app.leads.index.kanban.stages.lost-reason')";
                },

                modalDateLabel() {
                    if (this.finalized && this.finalized.stage && this.finalized.stage.code === 'won') {
                        return (this.pipeline && this.pipeline.won_date_label)
                            ? this.pipeline.won_date_label
                            : "@lang('admin::app.leads.index.kanban.stages.closed-at')";
                    }

                    return (this.pipeline && this.pipeline.lost_date_label)
                        ? this.pipeline.lost_date_label
                        : "@lang('admin::app.leads.index.kanban.stages.closed-at')";
                },

                modalAvailableUsers() {
                    let users = this.availableUsers || [];
                    const currentId = this.currentUserId;
                    const userGroupIds = Array.isArray(this.currentUserGroupIds) ? this.currentUserGroupIds.map(Number) : [];
                    const userGroupNames = Array.isArray(this.currentUserGroupNames)
                        ? this.currentUserGroupNames.map(n => (n || '').toLowerCase().trim()).filter(Boolean)
                        : [];

                    const lead = this.finalized.lead;
                    let leadBranchId = lead ? (lead.branch_id || lead.branch) : null;
                    let leadBranchName = lead ? (lead.branch_name || '').toLowerCase().trim() : '';

                    if (leadBranchId && !isNaN(Number(leadBranchId))) {
                        leadBranchId = Number(leadBranchId);
                    }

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
            },

            mounted () {
                this.boot();

                this.$emitter.on('reload-datagrids', () => {
                    this.get()
                        .then(response => {
                            for (let [sortOrder, data] of Object.entries(response.data)) {
                                this.stageLeads[sortOrder] = data;
                            }
                        });
                });

                this.pollActiveViewersInterval = setInterval(() => {
                    this.pollActiveViewers();
                }, 5000);
            },

            beforeUnmount() {
                if (this.pollActiveViewersInterval) {
                    clearInterval(this.pollActiveViewersInterval);
                }
            },

            methods: {
                getLeadDisplayTitle(element) {
                    if (! element) return '';

                    // 1. If element has attached enquiry schemes, prioritize showing the actual scheme details
                    if (Array.isArray(element.enquiry_schemes) && element.enquiry_schemes.length > 0) {
                        const enquiry = element.enquiry_schemes[0];
                        const schemeLabel = enquiry.scheme_name || (enquiry.scheme_id ? `Scheme ${enquiry.scheme_id}` : '');
                        const planLabel = enquiry.plan ? ` • ${enquiry.plan} Plan` : '';
                        const valueLabel = element.formatted_lead_value && element.lead_value > 0 ? ` (${element.formatted_lead_value})` : '';

                        if (schemeLabel) {
                            return `${schemeLabel}${planLabel}${valueLabel}`;
                        }
                    }

                    const title = element.title || '';
                    const personName = element.person ? element.person.name : '';

                    // Check if title is redundant with person name (e.g. "Auura App - Joker - Chits" or "Joker - Chits")
                    const isRedundant = personName && (
                        title === personName ||
                        title.startsWith(personName + ' -') ||
                        title.startsWith('Auura App - ' + personName) ||
                        title.startsWith('Lead - ' + personName)
                    );

                    if (title && ! isRedundant) {
                        return title;
                    }

                    if (element.formatted_lead_value && element.lead_value > 0) {
                        return `Enquiry (${element.formatted_lead_value})`;
                    }

                    return '';
                },

                pollActiveViewers() {
                    let pipelineId = "{{ request('pipeline_id') }}";
                    this.$axios.get("{{ route('admin.leads.active_viewers') }}", { params: { pipeline_id: pipelineId } })
                        .then(response => {
                            let viewersMap = response.data;
                            if (! viewersMap || typeof viewersMap !== 'object' || typeof viewersMap === 'string') {
                                return;
                            }

                            for (let [sortOrder, stage] of Object.entries(this.stageLeads)) {
                                if (stage && stage.leads && Array.isArray(stage.leads.data)) {
                                    stage.leads.data.forEach(lead => {
                                        lead.active_viewers = Array.isArray(viewersMap[lead.id]) ? viewersMap[lead.id] : [];
                                    });
                                }
                            }
                        })
                        .catch(error => {
                            if (error?.response && error.response.status === 401) {
                                if (this.pollActiveViewersInterval) {
                                    clearInterval(this.pollActiveViewersInterval);
                                    this.pollActiveViewersInterval = null;
                                }
                            }
                        });
                },

                /**
                 * Initialization: This function checks for any previously saved filters in local storage and applies them as needed.
                 *
                 * @returns {void}
                 */
                boot() {
                    let kanbans = this.getKanbans();

                    if (kanbans?.length) {
                        const currentKanban = kanbans.find(({ src }) => src === this.src);

                        if (currentKanban) {
                            this.applied.filters = currentKanban.applied.filters;

                            this.get()
                                .then(response => {
                                    for (let [sortOrder, data] of Object.entries(response.data)) {
                                        this.stageLeads[sortOrder] = data;
                                    }
                                });

                            return;
                        }
                    }

                    this.get()
                        .then(response => {
                            for (let [sortOrder, data] of Object.entries(response.data)) {
                                this.stageLeads[sortOrder] = data;
                            }
                        });
                },

                /**
                 * Fetches the leads based on the applied filters.
                 *
                 * @param {object} requestedParams - The requested parameters.
                 * @returns {Promise} The promise object representing the request.
                 */
                get(requestedParams = {}) {
                    let params = {
                        search: '',
                        searchFields: '',
                        searchJoin: 'and',
                        pipeline_id: "{{ request('pipeline_id') }}",
                        lead_scope: this.leadScope,
                        limit: 10,
                    };

                    this.applied.filters.columns.forEach((column) => {
                        if (column.index === 'all') {
                            if (! column.value.length) {
                                return;
                            }

                            params['search_term'] = column.value.join(',');

                            return;
                        }

                        /**
                         * Date range filters are sent as a dedicated parameter, not through the search
                         * string, so the server can resolve them the same way the datagrid does. A quick
                         * filter, such as `last_month`, is applied as a plain string, whereas a custom
                         * range is applied as a `[[from, to]]` pair.
                         */
                        if (column.type === 'date' || column.type === 'datetime') {
                            if (column.value.length) {
                                params[column.index] = column.value;
                            }

                            return;
                        }

                        /**
                         * If the column is a searchable dropdown, then we need to append the column value
                         * with the column label. Otherwise, we can directly append the column value.
                         */
                        params['search'] += column.filterable_type === 'searchable_dropdown'
                            ? `${column.index}:${column.value.map(option => option.value).join(',')};`
                            : `${column.index}:${column.value.join(',')};`;

                        params['searchFields'] += `${column.index}:${column.search_field};`;
                    });

                    return this.$axios
                        .get("{{ route('admin.leads.get') }}", {
                            params: {
                                ...params,

                                ...requestedParams,
                            }
                        })
                        .then(response => {
                            this.isLoading = false;

                            this.updateKanbans();

                            return response;
                        })
                        .catch(error => {
                            console.log(error)
                        });
                },

                /**
                 * Filters the leads based on the applied filters.
                 *
                 * @param {object} filters - The filters to be applied.
                 * @returns {void}
                 */
                filter(filters) {
                    this.applied.filters.columns = [
                        ...(this.applied.filters.columns.filter((column) => column.index === 'all')),
                        ...filters.columns,
                    ];

                    this.get()
                        .then(response => {
                            for (let [sortOrder, data] of Object.entries(response.data)) {
                                this.stageLeads[sortOrder] = data;
                            }
                        });
                },

                /**
                 * Searches the leads based on the applied filters.
                 *
                 * @param {object} filters - The filters to be applied.
                 * @returns {void}
                 */
                search(filters) {
                    this.applied.filters.columns = [
                        ...(this.applied.filters.columns.filter((column) => column.index !== 'all')),
                        ...filters.columns,
                    ];

                    this.get()
                        .then(response => {
                            for (let [sortOrder, data] of Object.entries(response.data)) {
                                this.stageLeads[sortOrder] = data;
                            }
                        });
                },

                /**
                 * Switch between 'mine' and 'branch' lead scopes.
                 *
                 * @param {string} scope
                 * @returns {void}
                 */
                setLeadScope(scope) {
                    if (this.leadScope === scope) {
                        return;
                    }

                    this.leadScope = scope;
                    this.isLoading = true;

                    try {
                        const url = new URL(window.location.href);
                        url.searchParams.set('lead_scope', scope);
                        window.history.replaceState({}, '', url);
                    } catch (e) {}

                    this.get({ lead_scope: scope })
                        .then(response => {
                            if (response && response.data) {
                                for (let [sortOrder, data] of Object.entries(response.data)) {
                                    this.stageLeads[sortOrder] = data;
                                }
                            }

                            this.isLoading = false;
                        })
                        .catch(() => {
                            this.isLoading = false;
                        });
                },

                /**
                 * Appends the leads to the stage.
                 *
                 * @param {object} params - The parameters to be appended.
                 * @returns {Promise}
                 */
                append(params) {
                    return this.get(params)
                        .then(response => {
                            for (let [sortOrder, data] of Object.entries(response.data)) {
                                if (! this.stageLeads[sortOrder]) {
                                    this.stageLeads[sortOrder] = data;
                                } else {
                                    this.stageLeads[sortOrder].leads.data = this.stageLeads[sortOrder].leads.data.concat(data.leads.data);

                                    this.stageLeads[sortOrder].leads.meta = data.leads.meta;
                                }
                            }
                        });
                },

                /**
                 * Updates the stage with the latest lead data.
                 *
                 * @param {object} stage - The stage object.
                 * @param {object} event - The event object.
                 * @returns {void}
                 */
                handleUpdate(stage, event) {
                    if (event.moved) {
                        return;
                    }

                    if (
                        (stage.code === "won" || stage.code === "lost")
                        && event.added
                        && event.added.element
                    ) {
                        this.finalized.lead = event.added.element;

                        this.finalized.stage = stage;
                        this.selectedAgentToAssign = this.finalized.lead?.user_id || null;
                        this.isAssigningAgent = false;

                        const person = this.finalized.lead?.person;
                        let email = '';
                        if (person && person.emails) {
                            const rawEmails = Array.isArray(person.emails) ? person.emails : (typeof person.emails === 'string' ? JSON.parse(person.emails) : []);
                            for (let e of rawEmails) {
                                let val = typeof e === 'object' ? (e.value || '') : String(e || '');
                                if (val && val.includes('@')) {
                                    email = val;
                                    break;
                                }
                            }
                        }
                        let phone = '';
                        if (person && person.contact_numbers) {
                            const rawPhones = Array.isArray(person.contact_numbers) ? person.contact_numbers : (typeof person.contact_numbers === 'string' ? JSON.parse(person.contact_numbers) : []);
                            for (let p of rawPhones) {
                                let val = typeof p === 'object' ? (p.value || '') : String(p || '');
                                let digits = val.replace(/\D/g, '');
                                if (digits.length >= 10) {
                                    phone = digits.slice(-10);
                                    break;
                                }
                            }
                        }
                        this.finalized.person_email = email;
                        this.finalized.person_phone = phone;

                        if (!this.finalized.lead.user_id) {
                            this.$axios.get("{{ route('admin.leads.view', '__LEAD_ID__') }}".replace('__LEAD_ID__', this.finalized.lead.id), {
                                headers: { 'Accept': 'application/json' }
                            })
                            .then(response => {
                                if (response.data?.data?.user_id) {
                                    this.finalized.lead.user_id = response.data.data.user_id;
                                    this.finalized.lead.user = response.data.data.user;
                                }
                            })
                            .catch(() => {});
                        }

                        if (stage.code === 'won' && this.finalized.lead) {
                            if (!this.finalized.lead.products) this.finalized.lead.products = [];
                            if (Array.isArray(this.finalized.lead.enquiry_schemes)) {
                                const wonEnquiries = this.finalized.lead.enquiry_schemes.filter(e => e.status === 'Closed - Won' && e.scheme_id);
                                wonEnquiries.forEach(e => {
                                    const exists = this.finalized.lead.products.some(p => 
                                        (p.product_id && (p.product_id === e.scheme_id || p.product_id == e.id)) || 
                                        (p.auura_scheme_id && p.auura_scheme_id === e.scheme_id)
                                    );
                                    if (!exists) {
                                        this.finalized.lead.products.push({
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

                            if (this.finalized.lead.products.length > 0) {
                                const chitTotal = this.finalized.lead.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || 0), 0);
                                if (chitTotal > 0) {
                                    this.finalized.lead.lead_value = chitTotal;
                                    this.finalized.lead.formatted_lead_value = '₹' + Number(chitTotal).toLocaleString('en-IN');
                                }
                            }
                        }

                        this.toggleStageUpdateModal();

                        return;
                    }

                    if (event.removed) {
                        return;
                    }

                    this.updateStage("{{ route('admin.leads.stage.update', '__LEAD_ID__') }}".replace('__LEAD_ID__', event.added.element.id), {
                        'lead_pipeline_stage_id': stage.id
                    })
                        .then(response => {
                            this.get()
                                .then(response => {
                                    for (let [sortOrder, data] of Object.entries(response.data)) {
                                        this.stageLeads[sortOrder] = data;
                                    }
                                });

                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                        })
                        .catch(error => {
                            this.get()
                                .then(response => {
                                    for (let [sortOrder, data] of Object.entries(response.data)) {
                                        this.stageLeads[sortOrder] = data;
                                    }
                                });

                            this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                        });
                },

                /**
                 * Updates the stage with the latest lead data.
                 *
                 * @param {string} url - The URL to update the stage.
                 * @param {object} params - The parameters to be updated.
                 *
                 * @returns {Promise} The promise object representing the request.
                 */
                updateStage(url, params) {
                    return this.$axios.put(url, params);
                },

                handleFormSubmit(params) {
                    if (this.finalized.updating) {
                        return;
                    }

                    if ((!this.finalized.lead || !this.finalized.lead.user_id) && this.finalized.stage && ['won', 'lost'].includes(this.finalized.stage.code)) {
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: 'Please assign an agent to this lead before marking it as ' + (this.finalized.stage.name || this.finalized.stage.code) + '.'
                        });
                        return;
                    }

                    this.finalized.updating = true;
                    this.finalized.error = null;

                    let submitPayload = {
                        ...params,
                        lead_pipeline_stage_id: this.finalized.stage.id,
                        user_id: this.finalized.lead.user_id,
                    };

                    if (this.finalized.stage && this.finalized.stage.code === 'won') {
                        if (this.isPartnerPipeline) {
                            if (this.isMissingPartnerEmail) {
                                submitPayload.person_email = params.person_email ?? this.finalized.person_email;
                            } else {
                                submitPayload.person_email = this.finalized.person_email;
                            }

                            if (this.isMissingPartnerPhone) {
                                submitPayload.person_phone = params.person_phone ?? this.finalized.person_phone;
                            } else {
                                submitPayload.person_phone = this.finalized.person_phone;
                            }
                        }

                        if (this.isRemarksWonPipeline) {
                            submitPayload.remarks = params.remarks ?? '';
                            submitPayload.lost_reason = submitPayload.remarks;
                            submitPayload.lead_value = 0;
                        }
                    }

                    this.updateStage("{{ route('admin.leads.stage.update', '__LEAD_ID__') }}".replace('__LEAD_ID__', this.finalized.lead.id), submitPayload)
                        .then(response => {
                            this.toggleStageUpdateModal();

                            this.resetFinalized();

                            this.get()
                                .then(response => {
                                    for (let [sortOrder, data] of Object.entries(response.data)) {
                                        this.stageLeads[sortOrder] = data;
                                    }
                                });

                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                        })
                        .catch(error => {
                            const errorMsg = error.response?.data?.message || 'Failed to update stage.';
                            this.finalized.error = errorMsg;
                            this.$emitter.emit('add-flash', { type: 'error', message: errorMsg });
                        }).finally(() => {
                            this.finalized.updating = false;
                        });
                },

                hasOpenEnquiries(lead) {
                    if (!lead || !lead.enquiry_schemes || !lead.enquiry_schemes.length) return false;
                    return lead.enquiry_schemes.some(e => !['Closed - Won', 'Closed - Lost'].includes(e.status));
                },

                navigateToAuuraTab(leadId) {
                    if (!leadId) return;
                    const url = "{{ route('admin.leads.view', '__LEAD_ID__', false) }}".replace('__LEAD_ID__', leadId) + '?tab=auura_app';
                    window.location.href = url;
                },

                /**
                 * Resets the finalized lead and stage data.
                 *
                 * @returns {void}
                 */
                resetFinalized() {
                    this.finalized = {
                        lead: null,
                        stage: null,
                        updating: false,
                        error: null,
                        person_email: '',
                        person_phone: '',
                    };
                    this.selectedAgentToAssign = null;
                    this.isAssigningAgent = false;
                },

                assignAgentFromKanbanModal() {
                    if (!this.selectedAgentToAssign || !this.finalized.lead) return;
                    this.isAssigningAgent = true;
                    const selectedUser = this.availableUsers.find(u => u.id == this.selectedAgentToAssign);
                    const userName = selectedUser ? selectedUser.name : '';
                    const leadId = this.finalized.lead.id;

                    const updateUrl = "{{ route('admin.leads.attributes.update', '__LEAD_ID__') }}".replace('__LEAD_ID__', leadId);

                    this.$axios.put(updateUrl, {
                        user_id: this.selectedAgentToAssign,
                    })
                    .then((res) => {
                        this.finalized.lead.user_id = this.selectedAgentToAssign;
                        this.finalized.lead.user = selectedUser ? { id: selectedUser.id, name: selectedUser.name } : null;
                        this.isAssigningAgent = false;

                        for (let [sortOrder, stage] of Object.entries(this.stageLeads)) {
                            if (stage && stage.leads && Array.isArray(stage.leads.data)) {
                                const found = stage.leads.data.find(l => l.id == leadId);
                                if (found) {
                                    found.user_id = this.selectedAgentToAssign;
                                    found.user = this.finalized.lead.user;
                                }
                            }
                        }

                        if (this.$emitter) {
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: userName ? 'Auura Agent assigned to ' + userName : 'Agent assigned.',
                            });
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

                /**
                 * Handles the close event of the modal.
                 *
                 * @returns {void}
                 */
                handleCloseModal(state) {
                    if (state.isActive) {
                        return;
                    }

                    this.resetFinalized();

                    this.get()
                        .then(response => {
                            for (let [sortOrder, data] of Object.entries(response.data)) {
                                this.stageLeads[sortOrder] = data;
                            }
                        });
                },

                /**
                 * Toggles the stage update modal.
                 *
                 * @returns {void}
                 */
                toggleStageUpdateModal() {
                    this.$refs.stageUpdateModal.toggle();
                },

                /**
                 * Handles the scroll event on the stage leads.
                 *
                 * @param {object} stage - The stage object.
                 * @param {object} event - The scroll event.
                 * @returns {void}
                 */
                handleScroll(stage, event) {
                    const bottom = event.target.scrollHeight - event.target.scrollTop - event.target.clientHeight <= 5;

                    if (! bottom) {
                        return;
                    }

                    if (this.isLoadingMore) {
                        return;
                    }

                    if (this.stageLeads[stage.sort_order].leads.meta.current_page == this.stageLeads[stage.sort_order].leads.meta.last_page) {
                        return;
                    }

                    this.isLoadingMore = true;

                    this.append({
                        pipeline_stage_id: stage.id,
                        pipeline_id: stage.lead_pipeline_id,
                        page: this.stageLeads[stage.sort_order].leads.meta.current_page + 1,
                        limit: 10,
                    }).finally(() => {
                        this.isLoadingMore = false;
                    });
                },

                //=======================================================================================
                // Support for previous applied values in kanban's. All code is based on local storage.
                //=======================================================================================

                /**
                 * Updates the kanban's stored in local storage with the latest data.
                 *
                 * @returns {void}
                 */
                updateKanbans() {
                    let kanbans = this.getKanbans();

                    if (kanbans?.length) {
                        const currentKanban = kanbans.find(({ src }) => src === this.src);

                        if (currentKanban) {
                            kanbans = kanbans.map(kanban => {
                                if (kanban.src === this.src) {
                                    return {
                                        ...kanban,
                                        requestCount: ++kanban.requestCount,
                                        available: this.available,
                                        applied: this.applied,
                                    };
                                }

                                return kanban;
                            });
                        } else {
                            kanbans.push(this.getKanbanInitialProperties());
                        }
                    } else {
                        kanbans = [this.getKanbanInitialProperties()];
                    }

                    this.setKanbans(kanbans);
                },

                /**
                 * Returns the initial properties for a kanban.
                 *
                 * @returns {object} Initial properties for a kanban.
                 */
                getKanbanInitialProperties() {
                    return {
                        src: this.src,
                        requestCount: 0,
                        available: this.available,
                        applied: this.applied,
                    };
                },

                /**
                 * Returns the storage key for kanban's in local storage.
                 *
                 * @returns {string} Storage key for kanban's.
                 */
                getKanbansStorageKey() {
                    return 'kanbans';
                },

                /**
                 * Retrieves the kanban's stored in local storage.
                 *
                 * @returns {Array} Kanban's stored in local storage.
                 */
                getKanbans() {
                    let kanbans = localStorage.getItem(
                        this.getKanbansStorageKey()
                    );

                    return JSON.parse(kanbans) ?? [];
                },

                /**
                 * Sets the kanban's in local storage.
                 *
                 * @param {Array} kanbans - Kanban's to be stored in local storage.
                 * @returns {void}
                 */
                setKanbans(kanbans) {
                    localStorage.setItem(
                        this.getKanbansStorageKey(),
                        JSON.stringify(kanbans)
                    );
                },

                /**
                 * Check if any filters other than search ('all') are applied.
                 */
                hasAnyAppliedFilters() {
                    return this.getAppliedFilterColumns().length > 0;
                },

                /**
                 * Get applied filter columns (excluding 'all').
                 */
                getAppliedFilterColumns() {
                    return this.applied?.filters?.columns?.filter((column) => column.index !== 'all' && this.hasFilterColumnValue(column)) ?? [];
                },

                /**
                 * Check if column has any non-empty value.
                 */
                hasFilterColumnValue(column) {
                    if (! column) return false;
                    if (Array.isArray(column.value)) {
                        return column.value.length > 0 && column.value.some(v => Array.isArray(v) ? v.some(Boolean) : (v !== '' && v !== null && v !== undefined));
                    }
                    return column.value !== '' && column.value !== null && column.value !== undefined;
                },

                /**
                 * Get formatted display value for active filter chips.
                 */
                getFormattedFilterDisplayValue(column) {
                    if (! column) return '';

                    const availableColumn = this.available?.columns?.find(c => c.index === column.index);

                    if (column.type === 'date' || column.type === 'datetime') {
                        if (typeof column.value === 'string') {
                            if (availableColumn?.filterable_type === 'date_range' || availableColumn?.filterable_type === 'datetime_range') {
                                const opt = availableColumn?.filterable_options?.find(o => o.name === column.value || o.value === column.value);
                                if (opt) return opt.label;
                            }
                            return column.value;
                        }
                        if (Array.isArray(column.value) && column.value.length) {
                            if (Array.isArray(column.value[0])) {
                                return column.value[0].filter(Boolean).join(' to ');
                            }
                            return column.value.join(' to ');
                        }
                    }

                    if (availableColumn?.filterable_options?.length) {
                        if (Array.isArray(column.value)) {
                            const labels = column.value.map(val => {
                                if (val && typeof val === 'object' && val.label) return val.label;
                                const opt = availableColumn.filterable_options.find(o => o.value == val || o.id == val || o.label == val);
                                return opt ? opt.label : val;
                            });
                            return labels.join(', ');
                        } else {
                            if (column.value && typeof column.value === 'object' && column.value.label) return column.value.label;
                            const opt = availableColumn.filterable_options.find(o => o.value == column.value || o.id == column.value || o.label == column.value);
                            return opt ? opt.label : column.value;
                        }
                    }

                    if (Array.isArray(column.value)) {
                        if (Array.isArray(column.value[0])) {
                            return column.value[0].filter(Boolean).join(' to ');
                        }
                        return column.value.map(val => (val && typeof val === 'object' && val.label) ? val.label : val).join(', ');
                    }

                    if (column.value && typeof column.value === 'object' && column.value.label) {
                        return column.value.label;
                    }

                    return column.value;
                },

                /**
                 * Remove a single applied filter.
                 */
                removeSingleAppliedFilter(col) {
                    this.filter({
                        columns: this.applied.filters.columns.filter(c => c.index !== col.index && c.index !== 'all')
                    });
                },

                /**
                 * Clear all applied filters.
                 */
                clearAllAppliedFilters() {
                    this.filter({
                        columns: []
                    });
                },

                openKanbanSchemeModal() {
                    this.$refs.kanbanSchemeModal.open();
                    if (this.isChitPipeline && !this.availableSchemes.length) {
                        this.fetchKanbanSchemes(1);
                    }
                },

                onKanbanSchemeSearchInput() {
                    if (!this.isChitPipeline) return;
                    clearTimeout(this.schemeDebounceTimeout);
                    this.schemeDebounceTimeout = setTimeout(() => {
                        this.fetchKanbanSchemes(1);
                    }, 300);
                },

                submitKanbanSchemeSearch() {
                    if (!this.isChitPipeline) return;
                    clearTimeout(this.schemeDebounceTimeout);
                    this.fetchKanbanSchemes(1);
                },

                changeKanbanSchemePage(page) {
                    if (!this.isChitPipeline) return;
                    if (page >= 1 && page <= this.schemePagination.last_page) {
                        this.fetchKanbanSchemes(page);
                    }
                },

                fetchKanbanSchemes(page = 1, sync = false) {
                    if (!this.isChitPipeline) {
                        this.availableSchemes = [];
                        return;
                    }

                    this.isLoadingSchemes = true;
                    const params = {
                        query: this.schemeSearchQuery,
                        page: page,
                        limit: 5,
                        pipeline_id: this.pipeline?.id,
                        lead_id: this.finalized?.lead?.id,
                    };
                    if (sync) {
                        params.sync = 1;
                    }
                    this.$axios.get("{{ route('admin.products.search') }}", { params })
                        .then(response => {
                            const resData = response.data;
                            this.availableSchemes = resData.data || [];
                            if (resData.meta) {
                                this.schemePagination = {
                                    current_page: resData.meta.current_page,
                                    last_page: resData.meta.last_page,
                                    total: resData.meta.total,
                                    from: resData.meta.from,
                                    to: resData.meta.to,
                                };
                            } else {
                                this.schemePagination = {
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

                isKanbanSchemeSelected(scheme) {
                    if (!this.finalized.lead || !this.finalized.lead.products) return false;
                    return this.finalized.lead.products.some(p => 
                        p.product_id == scheme.id || 
                        p.id == scheme.id ||
                        (scheme.auura_scheme_id && (p.auura_scheme_id == scheme.auura_scheme_id || p.product_id == scheme.auura_scheme_id))
                    );
                },

                selectAndAssignKanbanScheme(scheme) {
                    if (!this.finalized.lead) return;
                    const price = parseFloat(scheme.chit_value || scheme.price || 0);
                    const url = "{{ route('admin.leads.product.add', '__LEAD_ID__') }}".replace('__LEAD_ID__', this.finalized.lead.id);

                    this.$axios.post(url, {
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

                        if (!this.finalized.lead.products) this.finalized.lead.products = [];
                        const exists = this.finalized.lead.products.some(p => 
                            (p.product_id && (p.product_id == scheme.id || (scheme.auura_scheme_id && p.auura_scheme_id == scheme.auura_scheme_id))) || 
                            p.id == response.data.data.id
                        );
                        if (!exists) {
                            this.finalized.lead.products.push(newProduct);
                        } else {
                            const idx = this.finalized.lead.products.findIndex(p => 
                                (p.product_id && (p.product_id == scheme.id || (scheme.auura_scheme_id && p.auura_scheme_id == scheme.auura_scheme_id))) || 
                                p.id == response.data.data.id
                            );
                            if (idx !== -1) {
                                this.finalized.lead.products[idx] = newProduct;
                            }
                        }

                        const total = this.finalized.lead.products.reduce((acc, p) => acc + parseFloat(p.chit_value || p.price || 0), 0);
                        this.finalized.lead.lead_value = total;
                        this.finalized.lead.formatted_lead_value = '₹' + Number(total).toLocaleString('en-IN');

                        for (let [sortOrder, s] of Object.entries(this.stageLeads)) {
                            if (s && s.leads && Array.isArray(s.leads.data)) {
                                const found = s.leads.data.find(l => l.id == this.finalized.lead.id);
                                if (found) {
                                    found.lead_value = total;
                                    found.formatted_lead_value = '₹' + Number(total).toLocaleString('en-IN');
                                    found.products = this.finalized.lead.products;
                                }
                            }
                        }

                        this.$refs.kanbanSchemeModal.close();
                        this.$emitter.emit('add-flash', { type: 'success', message: 'Scheme assigned successfully.' });
                    })
                    .catch(error => {
                        console.error('Error assigning scheme:', error);
                        this.$emitter.emit('add-flash', { type: 'error', message: 'Failed to assign scheme.' });
                    });
                },
            }
        });
    </script>
@endPushOnce
