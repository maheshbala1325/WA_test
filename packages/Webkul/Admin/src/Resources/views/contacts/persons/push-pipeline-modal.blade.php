@php
    $modalPipelines = \Illuminate\Support\Facades\DB::table('lead_pipelines')
        ->select('id', 'name', 'is_default')
        ->orderBy('id')
        ->get();

    $modalCurrentUser = auth()->guard('user')->user();
    $modalUserIds = bouncer()->getAuthorizedUserIds();
    $modalUsersQuery = \Webkul\User\Models\User::where('status', 1);
    if ($modalUserIds) {
        $modalUsersQuery = $modalUsersQuery->whereIn('id', $modalUserIds);
    }
    $modalAgents = $modalUsersQuery->orderBy('name', 'asc')->get(['id', 'name']);
@endphp

<v-push-pipeline-modal
    ref="pushPipelineModal"
    :pipelines="{{ json_encode($modalPipelines) }}"
    :agents="{{ json_encode($modalAgents) }}"
    :current-user="{{ json_encode($modalCurrentUser ? ['id' => $modalCurrentUser->id, 'name' => $modalCurrentUser->name] : null) }}"
></v-push-pipeline-modal>

@pushOnce('scripts')
    <script type="text/x-template" id="v-push-pipeline-modal-template">
        <div>
            <x-admin::modal ref="pipelineModal" size="medium">
                <x-slot:header>
                    <div class="flex items-center gap-2">
                        <span class="icon-leads text-2xl text-brandColor"></span>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            Push to Pipeline & Assign Auura Agent
                        </h3>
                    </div>
                </x-slot>

                <x-slot:content>
                    <div class="flex flex-col gap-4">
                        <!-- Selection Notice Banner -->
                        <div class="rounded-lg border border-brandColor/20 bg-brandColor/5 p-3 text-xs text-gray-800 dark:text-gray-200 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span>Target Contacts Selected:</span>
                                <span class="font-bold font-mono px-2 py-0.5 rounded bg-brandColor/10 text-brandColor">
                                    @{{ selectedIds.length }} Contact(s)
                                </span>
                            </div>

                            <div>
                                <span v-if="isMixedSelection" class="font-bold px-2 py-0.5 rounded bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300 text-[11px]">
                                    ⚠️ Mixed Selection (Customers + Partners)
                                </span>
                                <span v-else-if="isPartnerSelected" class="font-bold px-2 py-0.5 rounded bg-purple-100 text-purple-800 dark:bg-purple-950 dark:text-purple-300 text-[11px]">
                                    Partner Contact(s) → Partners Onboarding Only
                                </span>
                                <span v-else-if="isCustomerSelected" class="font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 text-[11px]">
                                    Customer Contact(s) → Product Pipelines Only
                                </span>
                            </div>
                        </div>

                        <!-- Case 0: Mixed selection warning -->
                        <template v-if="isMixedSelection">
                            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-xs text-red-900 dark:border-red-800 dark:bg-red-950/30 dark:text-red-200 flex items-start gap-3">
                                <span class="icon-warning text-xl text-red-600 mt-0.5 shrink-0"></span>
                                <div class="flex flex-col gap-1">
                                    <p class="font-bold text-sm">Mixed Contact Selection Detected</p>
                                    <p class="text-xs text-red-800 dark:text-red-300 leading-relaxed">
                                        You have selected both Customers and Partners. Please select either Customer contacts or Partner contacts separately:
                                        Partners can only be pushed to <strong>Partners Onboarding</strong>, while Customers can only be pushed to product pipelines (<strong>Chits, Loans, Insurance</strong>).
                                    </p>
                                </div>
                            </div>
                        </template>

                        <!-- Case 1: All Pipelines are already active for this contact -->
                        <template v-else-if="isAllPipelinesActive">
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200 flex items-start gap-3">
                                <span class="icon-warning text-xl text-amber-600 mt-0.5 shrink-0"></span>
                                <div class="flex flex-col gap-1">
                                    <p class="font-bold text-sm">All Available Pipelines Already Active</p>
                                    <p class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                                        The selected contact already has active leads across all available pipelines (@{{ alreadyActivePipelineNames.join(', ') }}). There are no new pipelines to push to.
                                    </p>
                                </div>
                            </div>
                        </template>

                        <!-- Case 2: Eligible pipelines are available -->
                        <template v-else>
                            <!-- Already Active In badge if any -->
                            <div v-if="alreadyActivePipelineNames.length" class="flex flex-wrap items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                                <span>Already active in:</span>
                                <span
                                    v-for="name in alreadyActivePipelineNames"
                                    :key="name"
                                    class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700"
                                >
                                    @{{ name }}
                                </span>
                            </div>

                            <!-- Target Pipeline (Step 1) -->
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    1. Select Target Pipeline <span class="text-red-500">*</span>
                                </label>

                                <select
                                    v-model="selectedPipelineId"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-900 shadow-sm focus:border-brandColor focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                >
                                    <option value="" disabled>-- Choose a Pipeline --</option>
                                    <option v-if="availablePipelines.length > 1" value="all">
                                        All Remaining Pipelines (@{{ availablePipelines.map(p => p.name).join(', ') }})
                                    </option>
                                    <option
                                        v-for="pipe in availablePipelines"
                                        :key="pipe.id"
                                        :value="pipe.id"
                                    >
                                        @{{ pipe.name }} Only
                                    </option>
                                </select>
                            </div>

                            <!-- Auura Agent (Step 2) -->
                            <!-- Subcase A: Contact already has an assigned agent -->
                            <template v-if="existingAgentInfo && ! showChangeAgent">
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3.5 dark:border-emerald-900/50 dark:bg-emerald-950/20 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                        <span class="text-xs text-gray-700 dark:text-gray-300">
                                            Assigned Auura Agent: <strong class="font-bold text-gray-900 dark:text-white">@{{ existingAgentInfo.name }}</strong>
                                            <span class="text-[11px] text-emerald-700 dark:text-emerald-400 font-medium ml-1.5">(Retained automatically)</span>
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        class="text-xs font-semibold text-brandColor hover:underline cursor-pointer"
                                        @click="showChangeAgent = true"
                                    >
                                        Change Agent
                                    </button>
                                </div>
                            </template>

                            <!-- Subcase B: Contact is Unassigned, or user explicitly requested to Change Agent -->
                            <template v-else>
                                <div class="flex flex-col gap-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                            2. Assign Auura Agent <span class="text-xs font-normal text-gray-400">(Optional)</span>
                                        </label>

                                        <button
                                            v-if="existingAgentInfo && showChangeAgent"
                                            type="button"
                                            class="text-xs font-medium text-gray-500 hover:text-gray-700 underline"
                                            @click="showChangeAgent = false; selectedUserId = ''"
                                        >
                                            Keep @{{ existingAgentInfo.name }}
                                        </button>
                                    </div>

                                    <select
                                        v-model="selectedUserId"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-900 shadow-sm focus:border-brandColor focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                    >
                                        <option value="">
                                            @{{ existingAgentInfo ? `Keep Existing (${existingAgentInfo.name})` : 'Unassigned (Leave in Queue)' }}
                                        </option>
                                        <option
                                            v-if="currentUser"
                                            :value="currentUser.id"
                                        >
                                            ⭐️ Assign to me (@{{ currentUser.name }})
                                        </option>
                                        <option
                                            v-for="agent in filteredAgents"
                                            :key="agent.id"
                                            :value="agent.id"
                                        >
                                            @{{ agent.name }}
                                        </option>
                                    </select>
                                </div>
                            </template>

                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Pushing creates a new lead in the chosen pipeline without modifying any existing pipeline leads.
                            </p>
                        </template>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.pipelineModal.close()"
                            :disabled="isSubmitting"
                        >
                            @{{ isAllPipelinesActive ? 'Close' : 'Cancel' }}
                        </button>

                        <button
                            v-if="! isAllPipelinesActive && ! isMixedSelection"
                            type="button"
                            class="primary-button inline-flex items-center gap-1.5"
                            @click="submitPush"
                            :disabled="isSubmitting || !selectedPipelineId || isMixedSelection"
                        >
                            <span v-if="isSubmitting">Pushing...</span>
                            <span v-else>Push to Pipeline</span>
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </div>
    </script>

    <script type="module">
        app.component('v-push-pipeline-modal', {
            template: '#v-push-pipeline-modal-template',

            props: {
                pipelines: {
                    type: Array,
                    default: () => [],
                },
                agents: {
                    type: Array,
                    default: () => [],
                },
                currentUser: {
                    type: Object,
                    default: null,
                },
            },

            data() {
                return {
                    selectedIds: [],
                    selectedRecords: [],
                    selectedPipelineId: '',
                    selectedUserId: '',
                    showChangeAgent: false,
                    isSubmitting: false,
                };
            },

            computed: {
                filteredAgents() {
                    if (! this.currentUser) {
                        return this.agents;
                    }

                    return this.agents.filter(agent => agent.id !== this.currentUser.id);
                },

                alreadyActivePipelineIds() {
                    if (! this.selectedRecords.length) {
                        return [];
                    }

                    if (this.selectedRecords.length === 1) {
                        const idsStr = this.selectedRecords[0].active_pipeline_ids || '';
                        return idsStr.split(',').map(s => parseInt(s.trim())).filter(n => !isNaN(n));
                    }

                    // For multiple contacts, find pipeline IDs that ALL selected contacts already belong to
                    let commonIds = null;
                    for (const rec of this.selectedRecords) {
                        const recIds = (rec.active_pipeline_ids || '').split(',').map(s => parseInt(s.trim())).filter(n => !isNaN(n));
                        if (commonIds === null) {
                            commonIds = recIds;
                        } else {
                            commonIds = commonIds.filter(id => recIds.includes(id));
                        }
                    }

                    return commonIds || [];
                },

                alreadyActivePipelineNames() {
                    if (! this.selectedRecords.length) {
                        return [];
                    }

                    // Collect pipeline names across selected records
                    const namesSet = new Set();
                    for (const rec of this.selectedRecords) {
                        if (rec.active_pipelines) {
                            // Strip HTML if any
                            const clean = rec.active_pipelines.replace(/<[^>]*>/g, '').trim();
                            if (clean && clean !== 'Not in Pipelines') {
                                clean.split(',').forEach(name => {
                                    const trimmed = name.trim();
                                    if (trimmed) namesSet.add(trimmed);
                                });
                            }
                        }
                    }

                    return Array.from(namesSet);
                },

                isPartnerSelected() {
                    if (! this.selectedRecords.length) return false;
                    return this.selectedRecords.some(r => {
                        const code = (r.contact_code || '').trim().toUpperCase();
                        return code.startsWith('P_') || code.startsWith('PTR-') || code.includes('PARTNER');
                    });
                },

                isCustomerSelected() {
                    if (! this.selectedRecords.length) return false;
                    return this.selectedRecords.some(r => {
                        const code = (r.contact_code || '').trim().toUpperCase();
                        return ! (code.startsWith('P_') || code.startsWith('PTR-') || code.includes('PARTNER'));
                    });
                },

                isMixedSelection() {
                    return this.isPartnerSelected && this.isCustomerSelected;
                },

                availablePipelines() {
                    if (this.isMixedSelection) {
                        return [];
                    }

                    if (this.isPartnerSelected) {
                        // Partner contacts can ONLY be pushed to Partners Onboarding (id = 161 or name contains Partner)
                        return this.pipelines.filter(p => {
                            const isPartnerPipe = (p.name || '').toLowerCase().includes('partner') || p.id === 161;
                            const isNotDefault = !p.is_default && p.id !== 1;
                            return isPartnerPipe && isNotDefault && !this.alreadyActivePipelineIds.includes(p.id);
                        });
                    }

                    // Customer contacts can ONLY be pushed to Product pipelines (Chits, Loans, Insurance)
                    return this.pipelines.filter(p => {
                        const isPartnerPipe = (p.name || '').toLowerCase().includes('partner') || p.id === 161;
                        const isNotDefault = !p.is_default && p.id !== 1;
                        return !isPartnerPipe && isNotDefault && !this.alreadyActivePipelineIds.includes(p.id);
                    });
                },

                isAllPipelinesActive() {
                    return this.selectedRecords.length > 0 && ! this.isMixedSelection && this.availablePipelines.length === 0;
                },

                existingAgentInfo() {
                    if (! this.selectedRecords.length) {
                        return null;
                    }

                    const firstRecord = this.selectedRecords[0];
                    const firstUserId = firstRecord.user_id;
                    const firstPartnerName = (firstRecord.assigned_partner || '').replace(/<[^>]*>/g, '').trim();

                    if (! firstUserId || firstPartnerName === 'Unassigned') {
                        return null;
                    }

                    const allSame = this.selectedRecords.every(r => r.user_id == firstUserId);
                    if (allSame) {
                        return {
                            id: firstUserId,
                            name: firstPartnerName,
                        };
                    }

                    return {
                        id: 'multiple',
                        name: 'Assigned Agents',
                    };
                },
            },

            mounted() {
                this.$emitter.on('open-push-pipeline-modal', (data) => {
                    this.selectedIds = data?.indices || [];
                    this.selectedRecords = data?.records || [];
                    this.selectedPipelineId = '';
                    this.selectedUserId = '';
                    this.showChangeAgent = false;

                    this.$refs.pipelineModal.open();
                });
            },

            methods: {
                submitPush() {
                    if (this.isMixedSelection || ! this.selectedPipelineId || this.isAllPipelinesActive) {
                        return;
                    }

                    this.isSubmitting = true;

                    let payload = {
                        indices: this.selectedIds,
                        user_id: this.selectedUserId || null,
                    };

                    if (this.selectedPipelineId === 'all') {
                        payload.pipeline_ids = this.availablePipelines.map(p => p.id);
                    } else {
                        payload.pipeline_id = this.selectedPipelineId;
                    }

                    this.$axios.post("{{ route('admin.contacts.pool.release_batch') }}", payload)
                    .then(response => {
                        this.$emitter.emit('add-flash', {
                            type: 'success',
                            message: response.data.message || 'Successfully pushed to pipeline and assigned agent.',
                        });

                        this.$refs.pipelineModal.close();

                        // Reload datagrid and clear selections
                        this.$emitter.emit('reload-datagrids');
                        this.$emitter.emit('clear-datagrid-selection');
                    })
                    .catch(error => {
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: error.response?.data?.message || 'Failed to push contacts to pipeline.',
                        });
                    })
                    .finally(() => {
                        this.isSubmitting = false;
                    });
                },
            },
        });
    </script>
@endpushOnce
