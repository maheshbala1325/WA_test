<v-datagrid-mass-action
    :available="available"
    :applied="applied"
>
    {{ $slot }}
</v-datagrid-mass-action>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-datagrid-mass-action-template"
    >
        <slot
            name="mass-action"
            :available="available"
            :applied="applied"
            :mass-actions="massActions"
            :validate-mass-action="validateMassAction"
            :perform-mass-action="performMassAction"
        >
            <div class="flex max-w-max items-center justify-center gap-2.5 rounded-lg bg-white p-2 px-4 shadow-[0px_10px_20px_0px_rgba(0,0,0,0.12)] dark:border-gray-800 dark:bg-gray-700 dark:text-gray-300">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-medium text-gray-800 dark:text-white whitespace-nowrap">
                        <span v-if="applied.massActions?.meta?.selectAllMatching" class="font-bold text-brandColor">
                            All @{{ available.meta?.total || applied.massActions.indices.length }} Items Selected
                        </span>
                        <span v-else>
                            @{{ "@lang('admin::app.components.datagrid.toolbar.selected')".replace(':total', applied.massActions.indices.length) }}
                        </span>
                    </p>

                    <!-- Direct "Select all matching leads" Button right in the selection bar -->
                    <template v-if="available.meta?.total > applied.massActions.indices.length && ! applied.massActions?.meta?.selectAllMatching">
                        <span class="text-gray-300 dark:text-gray-600">|</span>
                        <button
                            type="button"
                            class="text-xs font-bold text-brandColor hover:underline cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                            :disabled="isLoadingAllMatching"
                            @click="selectAllMatching"
                        >
                            <span v-if="isLoadingAllMatching" class="icon-refresh inline-block animate-spin text-xs"></span>
                            Select all @{{ available.meta?.total }} items
                        </button>
                    </template>
                    <template v-else-if="applied.massActions?.meta?.selectAllMatching">
                        <span class="text-gray-300 dark:text-gray-600">|</span>
                        <button
                            type="button"
                            class="text-xs font-semibold text-gray-500 hover:text-red-500 underline cursor-pointer whitespace-nowrap"
                            @click="clearSelection"
                        >
                            Clear selection
                        </button>
                    </template>
                </div>

                <template v-if="available.massActions.some(action => action.icon !== 'icon-delete')">
                    <template v-for="massAction in available.massActions.filter(action => action.icon !== 'icon-delete')">
                        <!-- Direct Modal Trigger for Release Batch / Push to Pipelines -->
                        <template v-if="massAction.url && (massAction.url.includes('release-batch') || massAction.url.includes('release_batch'))">
                            <button
                                type="button"
                                class="inline-flex w-full max-w-max cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border border-brandColor/40 bg-brandColor/10 px-3 py-1.5 text-center text-sm font-semibold text-brandColor transition-all hover:bg-brandColor hover:text-white dark:border-brandColor/50 dark:bg-brandColor/20"
                                @click="$emitter.emit('open-push-pipeline-modal', { indices: massActions.indices, records: (available.records || []).filter(r => massActions.indices.includes(r.id)) })"
                            >
                                <span class="icon-leads text-base"></span>
                                <span>@{{ massAction.title }}</span>
                            </button>
                        </template>

                        <!-- Direct Button for option-less mass actions (e.g. Broadcast Message) -->
                        <template v-else-if="! massAction.options || ! massAction.options.length">
                            <button
                                type="button"
                                class="inline-flex w-full max-w-max cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border border-brandColor/40 bg-brandColor/10 px-3 py-1.5 text-center text-sm font-semibold text-brandColor transition-all hover:bg-brandColor hover:text-white dark:border-brandColor/50 dark:bg-brandColor/20"
                                @click="performMassAction(massAction)"
                            >
                                <span v-if="massAction.icon" :class="massAction.icon" class="text-base"></span>
                                <span>@{{ massAction.title }}</span>
                            </button>
                        </template>

                        <!-- Standard Dropdown for other mass actions (e.g. Assign Auura Agent) -->
                        <x-admin::dropdown v-else class="rounded-lg dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400">
                            <x-slot:toggle>
                                <button
                                    type="button"
                                    class="inline-flex w-full max-w-max cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border bg-white px-2.5 py-1.5 text-center leading-6 text-gray-600 transition-all marker:shadow hover:border-gray-400 focus:border-gray-400 focus:ring-black dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                    @click="showPopup = ! showPopup"
                                >
                                    <span class="text-sm font-normal">
                                        @{{ massAction.title }}
                                    </span>
        
                                    <span
                                        class="text-2xl"
                                        :class="showPopup ? 'icon-up-arrow' : 'icon-down-arrow'"
                                    ></span>
                                </button>
                            </x-slot>
        
                            <x-slot:menu
                                class="!bottom-12 !top-auto !p-0 !z-[9999] shadow-[0_5px_20px_rgba(0,0,0,0.15)] dark:border-gray-800"
                                style="max-height: 260px !important; overflow-y: auto !important; min-width: 280px !important;"
                            >
                                <li v-for="option in massAction?.options">
                                    <a
                                        class="whitespace-no-wrap block rounded-t px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-950"
                                        href="javascript:void(0);"
                                        @click="performMassAction(massAction, option)"
                                    >
                                        @{{ option.label }}
                                    </a>
                                </li>
                            </x-slot>
                        </x-admin::dropdown>    
                    </template>
                </template>
                
                <button
                    v-if="available.massActions.find(action => action.icon === 'icon-delete')"
                    type="button"
                    class="primary-button border-red-500 !bg-red-500"
                    @click="performMassAction(available.massActions.find(action => action.icon === 'icon-delete'))"
                >
                    @{{ available.massActions.find(action => action.icon === 'icon-delete')?.title }}
                </button>

                <i 
                    class="icon-cross-large cursor-pointer rounded-md p-1 text-2xl text-gray-600 transition-all hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-950"
                    @click="massActions.indices = []; if (massActions.meta) { massActions.meta.selectAllMatching = false; massActions.meta.mode = 'none'; }"
                ></i>
            </div>
        </slot>
    </script>

    <script type="module">
        app.component('v-datagrid-mass-action', {
            template: '#v-datagrid-mass-action-template',

            props: ['available', 'applied'],

            data() {
                return {
                    showPopup: false,

                    isLoadingAllMatching: false,

                    massActions: {
                        meta: {
                            mode: 'none',

                            action: null,

                            selectAllMatching: false,
                        },

                        indices: [],

                        value: null,
                    },
                };
            },

            mounted() {
                this.massActions = this.applied.massActions;
            },

            methods: {
                /**
                 * Validate mass action.
                 *
                 * @param {object} filters
                 * @returns {void}
                 */
                validateMassAction() {
                    if (! this.massActions.indices.length) {
                        this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('admin::app.components.datagrid.index.no-records-selected')" });

                        return false;
                    }

                    if (! this.massActions.meta.action) {
                        this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('admin::app.components.datagrid.index.must-select-a-mass-action')" });

                        return false;
                    }

                    if (
                        this.massActions.meta.action?.options?.length &&
                        this.massActions.value === null
                    ) {
                        this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('admin::app.components.datagrid.index.must-select-a-mass-action-option')" });

                        return false;
                    }

                    return true;
                },

                /**
                 * Perform mass action.
                 *
                 * @param {object} currentAction
                 * @param {object} currentOption
                 * @returns {void}
                 */
                performMassAction(currentAction, currentOption = null) {
                    this.massActions.meta.action = currentAction;

                    if (currentOption) {
                        this.massActions.value = currentOption.value;
                    }

                    if (! this.validateMassAction()) {
                        return;
                    }

                    const { action } = this.massActions.meta;

                    // If mass action is release_batch (Push to Pipelines), intercept and open unified modal
                    if (action.url && (action.url.includes('release-batch') || action.url.includes('release_batch'))) {
                        const selectedRecords = (this.available.records || []).filter(r => this.massActions.indices.includes(r.id));
                        this.$emitter.emit('open-push-pipeline-modal', {
                            indices: this.massActions.indices,
                            records: selectedRecords,
                            pipelineId: currentOption ? currentOption.value : null,
                        });

                        return;
                    }

                    const method = action.method.toLowerCase();

                    const executeAction = () => {
                        switch (method) {
                            case 'post':
                            case 'put':
                            case 'patch':
                                this.$axios[method](action.url, {
                                        indices: this.massActions.indices,
                                        value: this.massActions.value,
                                    })
                                    .then((response) => {
                                        if (response.data?.redirect_url) {
                                            window.location.href = response.data.redirect_url;

                                            return;
                                        }

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                        this.$parent.$parent.get();
                                    })
                                    .catch((error) => {
                                        this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message || 'Action failed' });

                                        this.$parent.$parent.get();
                                    });

                                break;

                            case 'delete':
                                this.$axios[method](action.url, {
                                        indices: this.massActions.indices
                                    })
                                    .then(response => {
                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                        /**
                                         * Need to check reason why this.$emit('massActionSuccess') not emitting.
                                         */
                                        this.$parent.$parent.get();
                                    })
                                    .catch((error) => {
                                        this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message || 'Delete failed' });

                                        /**
                                         * Need to check reason why this.$emit('massActionSuccess') not emitting.
                                         */
                                        this.$parent.$parent.get();
                                    });

                                break;

                            default:
                                console.error('Method not supported.');

                                break;
                        }

                        this.massActions.indices  = [];
                        if (this.massActions.meta) {
                            this.massActions.meta.selectAllMatching = false;
                            this.massActions.meta.mode = 'none';
                        }
                    };

                    if (action.icon === 'icon-delete' || method === 'delete') {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: executeAction,
                        });
                    } else {
                        executeAction();
                    }
                },

                /**
                 * Select all matching records across all pages.
                 *
                 * @returns {void}
                 */
                selectAllMatching() {
                    this.isLoadingAllMatching = true;

                    let params = {
                        all_ids: 1,
                        filters: {},
                    };

                    this.applied.filters?.columns?.forEach(column => {
                        params.filters[column.index] = column.value;
                    });

                    const urlParams = new URLSearchParams(window.location.search);
                    urlParams.forEach((param, key) => params[key] = param);

                    const src = this.$parent?.$parent?.src || (window.location.pathname + window.location.search);

                    this.$axios.get(src, { params })
                        .then(response => {
                            if (response.data?.ids) {
                                this.applied.massActions.indices = response.data.ids;
                                this.massActions.indices = response.data.ids;

                                if (this.applied.massActions.meta) {
                                    this.applied.massActions.meta.selectAllMatching = true;
                                    this.applied.massActions.meta.mode = 'all';
                                }

                                if (this.massActions.meta) {
                                    this.massActions.meta.selectAllMatching = true;
                                    this.massActions.meta.mode = 'all';
                                }

                                this.$emitter.emit('add-flash', {
                                    type: 'info',
                                    message: `All ${response.data.total || response.data.ids.length} records selected across all pages.`,
                                });
                            }
                        })
                        .catch(err => {
                            console.error('Failed to select all matching records', err);
                        })
                        .finally(() => {
                            this.isLoadingAllMatching = false;
                        });
                },

                /**
                 * Clear current selection.
                 *
                 * @returns {void}
                 */
                clearSelection() {
                    this.applied.massActions.indices = [];
                    this.massActions.indices = [];

                    if (this.applied.massActions.meta) {
                        this.applied.massActions.meta.selectAllMatching = false;
                        this.applied.massActions.meta.mode = 'none';
                    }

                    if (this.massActions.meta) {
                        this.massActions.meta.selectAllMatching = false;
                        this.massActions.meta.mode = 'none';
                    }
                },
            },
        });
    </script>
@endPushOnce
