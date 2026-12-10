<!-- Merge Lead Action Button -->
<div>
    <button
        type="button"
        style="background-color: #ede9fe; color: #5b21b6;"
        class="flex h-[60px] w-[72px] text-xs flex-col items-center justify-center gap-1 rounded-lg border border-transparent font-medium transition-all hover:opacity-90 hover:shadow-xs"
        @click="$refs.mergeLeadComponent.openModal()"
        title="Merge this duplicate lead into another lead"
    >
        <svg class="h-5 w-5" style="color: #5b21b6;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="18" cy="18" r="3"></circle>
            <circle cx="6" cy="6" r="3"></circle>
            <path d="M6 9v12"></path>
            <path d="M21 9a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L6 3"></path>
        </svg>

        <span>Merge</span>
    </button>

    <!-- Merge Lead Vue Component -->
    <v-lead-merge
        ref="mergeLeadComponent"
        :lead="{{ json_encode($lead) }}"
        search-url="{{ route('admin.leads.search_merge_targets', $lead->id) }}"
        merge-url="{{ route('admin.leads.merge', $lead->id) }}"
    ></v-lead-merge>
</div>

@pushOnce('scripts')
    <script type="text/x-template" id="v-lead-merge-template">
        <Teleport to="body">
            <x-admin::modal 
                ref="mergeModal"
                position="top-center"
            >
                <x-slot:header>
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-purple-50 border border-purple-200 text-purple-700 dark:bg-purple-950/80 dark:border-purple-800 dark:text-purple-300 shadow-xs shrink-0">
                            <svg class="h-5 w-5 text-purple-700 dark:text-purple-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="18" cy="18" r="3"></circle>
                                <circle cx="6" cy="6" r="3"></circle>
                                <path d="M6 9v12"></path>
                                <path d="M21 9a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L6 3"></path>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                Merge Duplicate Lead (#@{{ lead.id }})
                            </h3>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                Consolidate WhatsApp chats, emails, notes, calls, and files into a primary master lead
                            </p>
                        </div>
                    </div>
                </x-slot>

                <x-slot:content>
                    <div class="space-y-3">
                        <!-- Source Lead Info (Will be merged and closed) -->
                        <div class="p-2.5 px-3 rounded-lg border border-amber-200/90 bg-amber-50/60 dark:border-amber-900/60 dark:bg-amber-950/20">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-mono text-[10px] font-bold bg-amber-200/80 text-amber-900 dark:bg-amber-900/70 dark:text-amber-200 px-1.5 py-0.5 rounded">
                                        #@{{ lead.id }}
                                    </span>
                                    <span class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                        @{{ lead.title }}
                                    </span>
                                    <span v-if="lead.person" class="text-[11px] text-gray-600 dark:text-gray-400 truncate">
                                        • @{{ lead.person.name }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span v-if="lead.stage" class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        @{{ lead.stage.name }}
                                    </span>
                                    <span class="text-[10px] font-semibold text-amber-800 dark:text-amber-400 uppercase tracking-wider">
                                        Source (Duplicate)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Search Target Lead Input -->
                        <div>
                            <div class="relative">
                                <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none; z-index: 1;" class="text-gray-400">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    @input="onSearchInput"
                                    placeholder="Search by Lead ID (#1024), Title, Customer Name, Phone, or Email..."
                                    style="padding-left: 36px; padding-right: 32px;"
                                    class="w-full text-xs py-2 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all shadow-2xs"
                                />
                                <button
                                    v-if="searchQuery"
                                    @click="searchQuery = ''; fetchCandidates('')"
                                    type="button"
                                    style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);"
                                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                >
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                </button>
                                <span v-else-if="isSearching" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);" class="text-xs text-gray-400">
                                    <x-admin::spinner />
                                </span>
                            </div>
                        </div>

                        <!-- Candidates List (Max 5 items, compact no-scroll layout) -->
                        <div v-if="candidates.length > 0 && !selectedTargetLead" class="space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-semibold text-gray-500 dark:text-gray-400 px-0.5">
                                <span>@{{ searchQuery ? 'Search Results' : 'Suggested Matching Leads' }} (@{{ candidates.length }}):</span>
                                <span class="text-[10px] text-gray-400">Click a lead to select as target</span>
                            </div>

                            <div class="space-y-1.5">
                                <div
                                    v-for="candidate in candidates"
                                    :key="candidate.id"
                                    @click="selectTargetLead(candidate)"
                                    class="group p-2 px-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 hover:border-indigo-400 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/30 cursor-pointer transition-all flex items-center justify-between gap-3 shadow-2xs"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-mono text-[10px] font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/80 px-1.5 py-0.2 rounded border border-indigo-200 dark:border-indigo-800">
                                                #@{{ candidate.id }}
                                            </span>
                                            <span class="text-xs font-bold text-gray-900 dark:text-white truncate group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                                @{{ candidate.title }}
                                            </span>
                                            <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[10px] font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 shrink-0">
                                                @{{ candidate.stage_name }}
                                            </span>
                                        </div>

                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 flex items-center gap-3 truncate">
                                            <span class="inline-flex items-center gap-1 shrink-0">
                                                <svg class="w-3 h-3 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                                    <circle cx="12" cy="7" r="4"></circle>
                                                </svg>
                                                @{{ candidate.person_name }}
                                            </span>

                                            <span v-if="candidate.phone" class="inline-flex items-center gap-1 shrink-0">
                                                <svg class="w-3 h-3 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                                </svg>
                                                @{{ candidate.phone }}
                                            </span>

                                            <span v-if="candidate.email" class="inline-flex items-center gap-1 truncate">
                                                <svg class="w-3 h-3 text-gray-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                                    <polyline points="22,6 12,13 2,6"></polyline>
                                                </svg>
                                                @{{ candidate.email }}
                                            </span>

                                            <span v-if="candidate.lead_value" class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 shrink-0">
                                                @{{ candidate.lead_value }}
                                            </span>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        class="shrink-0 px-2.5 py-1 text-[11px] font-semibold rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 group-hover:bg-indigo-600 group-hover:text-white group-hover:border-indigo-600 transition-all shadow-2xs"
                                    >
                                        Select ➔
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="!isSearching && candidates.length === 0 && !selectedTargetLead" class="p-4 text-center text-xs text-gray-500 dark:text-gray-400 border border-dashed border-gray-300 dark:border-gray-700 rounded-lg">
                            No matching leads found. Try searching with a Lead ID, phone number, or name.
                        </div>

                        <!-- Selected Target Lead Card -->
                        <div v-if="selectedTargetLead" class="p-3 rounded-lg border-2 border-indigo-500 bg-indigo-50/60 dark:bg-indigo-950/40 space-y-2.5 shadow-2xs">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-indigo-950 dark:text-indigo-200 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Selected Master Target Lead</span>
                                    <span class="font-mono text-[11px] bg-indigo-200 text-indigo-900 dark:bg-indigo-900 dark:text-indigo-200 px-2 py-0.5 rounded-md font-semibold">
                                        #@{{ selectedTargetLead.id }}
                                    </span>
                                </span>

                                <button
                                    type="button"
                                    @click="selectedTargetLead = null"
                                    class="text-xs font-semibold text-indigo-700 hover:text-indigo-900 dark:text-indigo-300 underline cursor-pointer"
                                >
                                    Change Target
                                </button>
                            </div>

                            <div class="text-xs font-bold text-gray-900 dark:text-white">
                                @{{ selectedTargetLead.title }}
                            </div>

                            <div class="text-[11px] text-gray-600 dark:text-gray-400 flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    @{{ selectedTargetLead.person_name }}
                                </span>

                                <span v-if="selectedTargetLead.phone" class="inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                    </svg>
                                    @{{ selectedTargetLead.phone }}
                                </span>

                                <span v-if="selectedTargetLead.email" class="inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                        <polyline points="22,6 12,13 2,6"></polyline>
                                    </svg>
                                    @{{ selectedTargetLead.email }}
                                </span>

                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900/80 dark:text-indigo-200">
                                    @{{ selectedTargetLead.stage_name }} (@{{ selectedTargetLead.pipeline_name }})
                                </span>

                                <span v-if="selectedTargetLead.lead_value" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                    @{{ selectedTargetLead.lead_value }}
                                </span>
                            </div>

                            <!-- Consolidation preview box -->
                            <div class="pt-2 border-t border-indigo-200/80 dark:border-indigo-800 text-[11px] text-gray-700 dark:text-gray-300 space-y-1">
                                <div class="font-bold text-indigo-950 dark:text-indigo-200">Consolidation Summary:</div>
                                <ul class="space-y-0.5 text-gray-600 dark:text-gray-300 text-[11px]">
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-indigo-500 font-bold">•</span>
                                        <span>All WhatsApp chats, emails, calls, notes, quotes, and files will move to <strong>Lead #@{{ selectedTargetLead.id }}</strong>.</span>
                                    </li>
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-indigo-500 font-bold">•</span>
                                        <span>The activity timeline will display all interactions ordered chronologically by timestamp.</span>
                                    </li>
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-indigo-500 font-bold">•</span>
                                        <span>Customer phone numbers and email addresses will be merged in the contact profile.</span>
                                    </li>
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-indigo-500 font-bold">•</span>
                                        <span>Duplicate source Lead <strong>#@{{ lead.id }}</strong> will be safely closed.</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end gap-2 w-full">
                        <button
                            type="button"
                            @click="$refs.mergeModal.close()"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-all"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            @click="executeMerge"
                            :disabled="!selectedTargetLead || isMerging"
                            style="background-color: #4f46e5; color: #ffffff;"
                            class="px-4 py-1.5 text-xs font-bold rounded-md hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed transition-all flex items-center gap-1.5 cursor-pointer shadow-xs"
                        >
                            <span v-if="isMerging" class="inline-block animate-spin">
                                <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </span>
                            <span>@{{ isMerging ? 'Merging Leads...' : 'Confirm & Merge into #' + (selectedTargetLead ? selectedTargetLead.id : 'Target') }}</span>
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </Teleport>
    </script>

    <script type="module">
        app.component('v-lead-merge', {
            template: '#v-lead-merge-template',

            props: ['lead', 'searchUrl', 'mergeUrl'],

            data() {
                return {
                    searchQuery: '',
                    candidates: [],
                    selectedTargetLead: null,
                    isSearching: false,
                    isMerging: false,
                    searchTimeout: null,
                };
            },

            methods: {
                openModal() {
                    this.selectedTargetLead = null;
                    this.searchQuery = '';
                    this.fetchCandidates('');
                    this.$refs.mergeModal.open();
                },

                onSearchInput() {
                    clearTimeout(this.searchTimeout);
                    this.searchTimeout = setTimeout(() => {
                        this.fetchCandidates(this.searchQuery);
                    }, 300);
                },

                fetchCandidates(query) {
                    this.isSearching = true;
                    this.$axios.get(this.searchUrl, {
                        params: { query: query }
                    })
                    .then((res) => {
                        this.isSearching = false;
                        this.candidates = res.data.data || [];
                    })
                    .catch(() => {
                        this.isSearching = false;
                        this.candidates = [];
                    });
                },

                selectTargetLead(candidate) {
                    this.selectedTargetLead = candidate;
                },

                executeMerge() {
                    if (!this.selectedTargetLead) return;

                    this.isMerging = true;

                    this.$axios.post(this.mergeUrl, {
                        target_lead_id: this.selectedTargetLead.id,
                    })
                    .then((res) => {
                        this.isMerging = false;
                        this.$emitter.emit('add-flash', {
                            type: 'success',
                            message: res.data.message || 'Lead merged successfully.'
                        });

                        if (res.data.redirect_url) {
                            window.location.href = res.data.redirect_url;
                        } else {
                            window.location.reload();
                        }
                    })
                    .catch((err) => {
                        this.isMerging = false;
                        const errorMsg = err.response?.data?.message || 'Failed to merge lead.';
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: errorMsg
                        });
                    });
                }
            }
        });
    </script>
@endPushOnce
