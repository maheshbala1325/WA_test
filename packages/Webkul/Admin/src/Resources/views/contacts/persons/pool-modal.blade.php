<v-contact-pool-modal ref="contactPoolModal"></v-contact-pool-modal>

@pushOnce('scripts')
    <script type="text/x-template" id="v-contact-pool-modal-template">
        <div>
            <!-- Lead Creation Modal -->
            <x-admin::modal ref="poolModal" size="large">
                <x-slot:header>
                    <div class="flex items-center gap-2">
                        <span class="icon-leads text-2xl text-brandColor"></span>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            Lead Creation
                        </h3>
                    </div>
                </x-slot>

                <x-slot:content>
                    <!-- Loading State -->
                    <div v-if="isLoadingStats" class="flex flex-col items-center justify-center py-10">
                        <x-admin::spinner class="text-3xl text-brandColor" />
                        <p class="mt-2 text-xs text-gray-500">Loading contact statistics...</p>
                    </div>

                    <div v-else class="flex flex-col gap-5">
                        <!-- Unified Top Stats Card -->
                        <div class="grid grid-cols-3 divide-x divide-gray-200 rounded-xl border border-gray-200 bg-gray-50/60 py-3.5 shadow-sm dark:divide-gray-800 dark:border-gray-800 dark:bg-gray-900">
                            <div class="flex flex-col px-5">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Customers</span>
                                <span class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-white">@{{ stats.total_contacts.toLocaleString() }}</span>
                            </div>

                            <div class="flex flex-col px-5">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">In Pipelines</span>
                                <span class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">@{{ stats.pipelined_count.toLocaleString() }}</span>
                            </div>

                            <div class="flex flex-col px-5">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Not in Pipelines</span>
                                <span class="mt-1 text-2xl font-extrabold text-amber-600 dark:text-amber-400">@{{ stats.fresh_count.toLocaleString() }}</span>
                            </div>
                        </div>

                        <!-- Lead Creation Form -->
                        <div class="flex flex-col gap-4">
                            <!-- Quick Lead Creation -->
                            <div class="rounded-lg border border-indigo-100 bg-indigo-50/40 p-4 dark:border-indigo-900/40 dark:bg-indigo-950/20">
                                <div class="flex items-center justify-between gap-2 border-b border-indigo-100 pb-2 dark:border-indigo-900/40">
                                    <h4 class="font-bold text-sm text-indigo-950 dark:text-indigo-200">
                                        Quick Customer Lead Creation
                                    </h4>
                                    <span class="text-xs text-indigo-700 dark:text-indigo-300">
                                        Auto-selects next available customer contacts not in pipelines
                                    </span>
                                </div>

                                <div class="mt-3 flex flex-col gap-3">
                                    <!-- Batch Size Input & Presets -->
                                    <div class="flex flex-col gap-1.5">
                                        <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                            How many customer contacts to create leads for?
                                        </label>
                                        
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input
                                                type="number"
                                                v-model="batchCount"
                                                min="1"
                                                :max="stats.fresh_count || 1"
                                                placeholder="Enter count"
                                                @input="handleBatchCountInput"
                                                @change="handleBatchCountInput"
                                                class="w-36 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-bold text-gray-900 shadow-sm focus:border-brandColor focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                                :class="{ '!border-red-500 focus:!border-red-500': isCountExceeded }"
                                            />

                                            <!-- Preset Pills -->
                                            <div class="flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    v-for="preset in [250, 500, 1000, 2500]"
                                                    :key="preset"
                                                    :disabled="stats.fresh_count > 0 && preset > stats.fresh_count"
                                                    class="rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 disabled:opacity-40 disabled:cursor-not-allowed"
                                                    :class="{ '!border-brandColor !bg-brandColor/10 !text-brandColor font-bold': Number(batchCount) === preset }"
                                                    :title="stats.fresh_count > 0 && preset > stats.fresh_count ? 'Exceeds available contacts not in pipelines (' + stats.fresh_count.toLocaleString() + ')' : ''"
                                                    @click="setBatchCount(preset)"
                                                >
                                                    @{{ preset.toLocaleString() }}
                                                </button>

                                                <button
                                                    type="button"
                                                    v-if="stats.fresh_count > 0"
                                                    class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200"
                                                    :class="{ '!border-brandColor !bg-brandColor/10 !text-brandColor font-bold': Number(batchCount) === stats.fresh_count }"
                                                    @click="setBatchCount(stats.fresh_count)"
                                                    title="Use all available contacts not in pipelines"
                                                >
                                                    All Available (@{{ stats.fresh_count.toLocaleString() }})
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Helper text below input -->
                                        <div class="flex items-center gap-2 text-xs">
                                            <span v-if="isCountExceeded" class="font-semibold text-red-600 dark:text-red-400">
                                                Count cannot exceed the @{{ stats.fresh_count.toLocaleString() }} contacts not in pipelines.
                                            </span>
                                            <span v-else-if="stats.fresh_count > 0" class="text-gray-500 dark:text-gray-400">
                                                Available not in pipelines: <strong class="text-amber-600 dark:text-amber-400">@{{ stats.fresh_count.toLocaleString() }}</strong> contacts
                                            </span>
                                            <span v-else class="font-semibold text-amber-700 dark:text-amber-400">
                                                No fresh contacts available outside pipelines.
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Target Pipelines Selection -->
                                    <div class="flex flex-col gap-1.5">
                                        <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                            Target Pipelines:
                                        </label>

                                        <div class="flex flex-wrap items-center gap-4">
                                            <label
                                                v-for="pipe in stats.pipelines"
                                                :key="pipe.id"
                                                class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-gray-800 dark:text-gray-200"
                                            >
                                                <input
                                                    type="checkbox"
                                                    :value="pipe.id"
                                                    v-model="selectedPipelineIds"
                                                    class="h-4 w-4 rounded border-gray-300 text-brandColor focus:ring-brandColor"
                                                />
                                                <span>@{{ pipe.name }}</span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Action Calculation -->
                                    <div class="rounded-md border border-amber-200/80 bg-amber-50/80 p-3 text-xs text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200">
                                        <p class="font-bold">
                                            Action:
                                        </p>
                                        <p class="mt-0.5" v-if="batchCount && Number(batchCount) > 0">
                                            Creating leads for <strong>@{{ Number(batchCount).toLocaleString() }}</strong> contacts will create 
                                            <strong>@{{ (Number(batchCount) * selectedPipelineIds.length).toLocaleString() }} leads</strong> 
                                            (@{{ Number(batchCount).toLocaleString() }} in each of the @{{ selectedPipelineIds.length }} selected pipelines) 
                                            in <strong>New Stage</strong>.
                                        </p>
                                        <p class="mt-0.5 text-amber-800 dark:text-amber-300" v-else>
                                            Enter the number of contacts above to calculate lead creation across the @{{ selectedPipelineIds.length }} selected pipelines.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Selective Checkbox Info -->
                            <div class="rounded-lg border border-gray-200 bg-gray-50/50 p-3.5 text-xs text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                                <p class="font-bold text-gray-800 dark:text-white">
                                    Selective Lead Creation
                                </p>
                                <p class="mt-1">
                                    To select specific contacts, close this modal, select table checkboxes, and choose <strong>"Push to Pipelines"</strong> from the bottom toolbar.
                                </p>
                            </div>
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.poolModal.close()"
                            :disabled="isReleasing"
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            class="primary-button inline-flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="isSubmitDisabled"
                            @click="executeBatchRelease"
                        >
                            <span v-if="isReleasing">Creating Leads...</span>
                            <span v-else-if="batchCount && Number(batchCount) > 0">Create Leads for @{{ Number(batchCount).toLocaleString() }} Contacts</span>
                            <span v-else>Create Leads for Contacts</span>
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </div>
    </script>

    <script type="module">
        app.component('v-contact-pool-modal', {
            template: '#v-contact-pool-modal-template',

            data() {
                return {
                    activeTab: 'fresh',
                    isLoadingStats: false,
                    isReleasing: false,
                    batchCount: 500,
                    selectedPipelineIds: [],
                    stats: {
                        total_contacts: 0,
                        pipelined_count: 0,
                        fresh_count: 0,
                        pipelines: [],
                    },
                };
            },

            computed: {
                isCountExceeded() {
                    return Boolean(
                        this.stats.fresh_count > 0 &&
                        this.batchCount !== '' &&
                        this.batchCount !== null &&
                        Number(this.batchCount) > this.stats.fresh_count
                    );
                },

                isSubmitDisabled() {
                    const num = Number(this.batchCount);
                    return (
                        this.isReleasing ||
                        this.isLoadingStats ||
                        this.batchCount === '' ||
                        this.batchCount === null ||
                        this.batchCount === undefined ||
                        isNaN(num) ||
                        num <= 0 ||
                        this.isCountExceeded ||
                        this.stats.fresh_count <= 0 ||
                        this.selectedPipelineIds.length === 0
                    );
                },
            },

            watch: {
                batchCount(newVal) {
                    if (newVal === '' || newVal === null || newVal === undefined) {
                        return;
                    }
                    const num = Number(newVal);
                    if (!isNaN(num) && this.stats.fresh_count > 0 && num > this.stats.fresh_count) {
                        this.$nextTick(() => {
                            this.batchCount = this.stats.fresh_count;
                        });
                    }
                },
            },

            mounted() {
                this.loadStats();

                this.$emitter.on('open-contact-pool-modal', () => {
                    this.open();
                });
            },

            methods: {
                open() {
                    this.loadStats();
                    this.$refs.poolModal.open();
                },

                close() {
                    this.$refs.poolModal.close();
                },

                handleBatchCountInput(e) {
                    const raw = e.target.value;
                    if (raw === '' || raw === null) {
                        this.batchCount = '';
                        return;
                    }
                    let val = parseInt(raw, 10);
                    if (isNaN(val)) {
                        this.batchCount = '';
                        e.target.value = '';
                        return;
                    }
                    if (val < 1) {
                        val = 1;
                        e.target.value = 1;
                    }
                    if (this.stats.fresh_count > 0 && val > this.stats.fresh_count) {
                        val = this.stats.fresh_count;
                        e.target.value = val;
                    }
                    this.batchCount = val;
                },

                setBatchCount(preset) {
                    if (this.stats.fresh_count <= 0) {
                        return;
                    }
                    this.batchCount = Math.min(preset, this.stats.fresh_count);
                },

                loadStats() {
                    this.isLoadingStats = true;
                    this.$axios.get("{{ route('admin.contacts.pool.stats') }}")
                        .then(response => {
                            this.stats = response.data;
                            if (this.selectedPipelineIds.length === 0 && this.stats.pipelines.length > 0) {
                                this.selectedPipelineIds = this.stats.pipelines.map(p => p.id);
                            }

                            if (this.stats.fresh_count > 0) {
                                if (this.batchCount === '' || this.batchCount === null || Number(this.batchCount) > this.stats.fresh_count) {
                                    this.batchCount = Math.min(500, this.stats.fresh_count);
                                }
                            } else {
                                this.batchCount = '';
                            }

                            this.isLoadingStats = false;
                        })
                        .catch(error => {
                            this.isLoadingStats = false;
                        });
                },

                executeBatchRelease() {
                    if (this.isSubmitDisabled) {
                        return;
                    }

                    this.isReleasing = true;

                    this.$axios.post("{{ route('admin.contacts.pool.release_batch') }}", {
                        count: Number(this.batchCount),
                        pipeline_ids: this.selectedPipelineIds,
                    })
                    .then(response => {
                        this.isReleasing = false;
                        this.$refs.poolModal.close();
                        this.$emitter.emit('add-flash', {
                            type: 'success',
                            message: response.data.message || 'Contacts successfully released to pipelines.'
                        });
                        this.$emitter.emit('reload-datagrids');
                        this.loadStats();
                    })
                    .catch(error => {
                        this.isReleasing = false;
                        const msg = error.response?.data?.message || 'Failed to release contacts to pipelines.';
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: msg,
                        });
                    });
                }
            }
        });
    </script>
@endPushOnce
