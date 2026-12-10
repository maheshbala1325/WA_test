@props(['isMultiRow' => false])

<v-datagrid-table
    :is-loading="isLoading"
    :available="available"
    :applied="applied"
    :is-loading-all-ids="isLoadingAllIds"
    @selectAll="selectAll"
    @selectAllMatching="selectAllMatching"
    @clearSelection="clearSelection"
    @sort="sort"
    @actionSuccess="get"
>
    {{ $slot }}
</v-datagrid-table>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-datagrid-table-template"
    >
        <div class="w-full">
            <!-- Table view for larger screens, Card view for mobile -->
            <div class="table-responsive box-shadow rounded-t-0 grid w-full overflow-x-auto border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900">
                <!-- Table Header - Always visible on all screens -->
                <slot
                    name="header"
                    :is-loading="isLoading"
                    :available="available"
                    :applied="applied"
                    :select-all="selectAll"
                    :sort="sort"
                    :perform-action="performAction"
                >
                    <template v-if="isLoading">
                        <x-admin::shimmer.datagrid.table.head :isMultiRow="$isMultiRow" />
                    </template>

                    <template v-else>
                        <div
                            class="row grid min-h-[47px] min-w-full items-center gap-4 border-b bg-gray-50 px-4 py-2.5 text-black dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 max-lg:hidden"
                            :class="{'min-w-max': gridsCount > 4}"
                            :style="`grid-template-columns: ${gridTemplateColumns}`"
                        >
                            <!-- Mass Actions -->
                            <p v-if="available.massActions.length">
                                <label for="mass_action_select_all_records">
                                    <input
                                        type="checkbox"
                                        name="mass_action_select_all_records"
                                        id="mass_action_select_all_records"
                                        class="peer hidden"
                                        :checked="['all', 'partial'].includes(applied.massActions.meta.mode)"
                                        @change="selectAll"
                                    >

                                    <span
                                        class="icon-checkbox-outline cursor-pointer rounded-md text-2xl text-gray-500 peer-checked:text-brandColor"
                                        :class="[
                                            applied.massActions.meta.mode === 'all' ? 'peer-checked:icon-checkbox-select peer-checked:text-brandColor ' : (
                                                applied.massActions.meta.mode === 'partial' ? 'peer-checked:icon-checkbox-multiple peer-checked:brandColor' : ''
                                            ),
                                        ]"
                                    >
                                    </span>
                                </label>
                            </p>

                            <!-- Columns -->
                            <template v-for="column in available.columns">
                                <div
                                    class="flex min-w-0 items-center gap-1.5 transition-all"
                                    :class="[
                                        column.sortable ? 'cursor-pointer select-none' : '',
                                        (column.index == applied.sort.column && applied.sort.order) 
                                            ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' 
                                            : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'
                                    ]"
                                    @click="sort(column)"
                                    v-if="column.visibility"
                                > 
                                    <p class="whitespace-nowrap text-sm font-semibold" :title="column.label" v-html="column.label"></p>

                                    <!-- Active Sort Icon: Ascending (⌃) -->
                                    <svg 
                                        v-if="column.index == applied.sort.column && applied.sort.order === 'asc'"
                                        xmlns="http://www.w3.org/2000/svg" 
                                        class="h-3.5 w-3.5 shrink-0 text-brandColor" 
                                        fill="none" 
                                        viewBox="0 0 24 24" 
                                        stroke="currentColor" 
                                        stroke-width="2.5"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    </svg>

                                    <!-- Active Sort Icon: Descending (⌄) -->
                                    <svg 
                                        v-else-if="column.index == applied.sort.column && applied.sort.order === 'desc'"
                                        xmlns="http://www.w3.org/2000/svg" 
                                        class="h-3.5 w-3.5 shrink-0 text-brandColor" 
                                        fill="none" 
                                        viewBox="0 0 24 24" 
                                        stroke="currentColor" 
                                        stroke-width="2.5"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>

                                    <!-- Inactive Sortable Indicator: Dual Chevron (↕) -->
                                    <svg 
                                        v-else-if="column.sortable"
                                        xmlns="http://www.w3.org/2000/svg" 
                                        class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" 
                                        fill="none" 
                                        viewBox="0 0 24 24" 
                                        stroke="currentColor" 
                                        stroke-width="2"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                    </svg>
                                </div>
                            </template>

                            <!-- Actions -->
                            <p
                                class="text-end whitespace-nowrap px-2 font-semibold text-gray-700 dark:text-gray-200"
                                v-if="available.actions.length"
                            >
                                @lang('admin::app.components.datagrid.table.actions')
                            </p>
                        </div>
                        
                        <!-- Mobile Sort/Filter Header -->
                        <div class="hidden border-b bg-gray-50 px-4 py-3 text-black dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 max-lg:block">
                            <div class="flex items-center justify-between">
                                <!-- Mass Actions for Mobile -->
                                <div v-if="available.massActions.length">
                                    <label for="mass_action_select_all_records">
                                        <input
                                            type="checkbox"
                                            name="mass_action_select_all_records"
                                            id="mass_action_select_all_records"
                                            class="peer hidden"
                                            :checked="['all', 'partial'].includes(applied.massActions.meta.mode)"
                                            @change="selectAll"
                                        >
    
                                        <span
                                            class="icon-checkbox-outline cursor-pointer rounded-md text-2xl text-gray-500 peer-checked:text-brandColor"
                                            :class="[
                                                applied.massActions.meta.mode === 'all' ? 'peer-checked:icon-checkbox-select peer-checked:text-brandColor ' : (
                                                    applied.massActions.meta.mode === 'partial' ? 'peer-checked:icon-checkbox-multiple peer-checked:brandColor' : ''
                                                ),
                                            ]"
                                        >
                                        </span>
                                    </label>
                                </div>
                                
                                <!-- Mobile Sort Dropdown -->
                                <div class="flex w-full justify-end" v-if="available.columns.some(column => column.sortable)">
                                    <x-admin::dropdown position="bottom-{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'left' : 'right' }}">
                                        <x-slot:toggle>
                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    class="inline-flex w-full max-w-max cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border bg-white px-2.5 py-1.5 text-center leading-6 text-gray-600 transition-all marker:shadow hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                                >
                                                    <span>
                                                        Sort
                                                    </span>
                    
                                                    <span class="icon-down-arrow text-2xl"></span>
                                                </button>
                                            </div>
                                        </x-slot>
                
                                        <x-slot:menu>
                                            <x-admin::dropdown.menu.item
                                                v-for="column in available.columns.filter(column => column.sortable && column.visibility)"
                                                @click="sort(column)"
                                            >
                                                <div class="flex items-center gap-2">
                                                    <span v-html="column.label"></span>
                                                    <i
                                                        class="align-text-bottom text-base text-gray-600 dark:text-gray-300"
                                                        :class="[applied.sort.order === 'asc' ? 'icon-stats-down': 'icon-stats-up']"
                                                        v-if="column.index == applied.sort.column"
                                                    ></i>
                                                </div>
                                            </x-admin::dropdown.menu.item>
                                        </x-slot>
                                    </x-admin::dropdown>
                                </div>
                            </div>
                        </div>
                    </template>
                </slot>

                <slot
                    name="body"
                    :is-loading="isLoading"
                    :available="available"
                    :applied="applied"
                    :select-all="selectAll"
                    :sort="sort"
                    :perform-action="performAction"
                    :grid-template-columns="gridTemplateColumns"
                >
                    <template v-if="isLoading">
                        <x-admin::shimmer.datagrid.table.body :isMultiRow="$isMultiRow" />
                    </template>

                    <template v-else>
                        <!-- Select All Matching Banner across pages -->
                        <div
                            v-if="available.records.length && available.massActions.length && applied.massActions.indices.length > 0 && available.meta?.total > available.records.length"
                            class="flex w-full min-w-full items-center justify-center gap-2 border-b bg-blue-50/90 px-4 py-2.5 text-xs sm:text-sm font-medium text-blue-900 transition-all dark:border-gray-800 dark:bg-blue-950/40 dark:text-blue-200"
                            :class="{'min-w-max': gridsCount > 4}"
                            style="grid-column: 1 / -1;"
                        >
                            <span v-if="! applied.massActions.meta.selectAllMatching" class="inline-flex items-center gap-1.5 flex-wrap justify-center">
                                <span>All <strong class="font-bold">@{{ applied.massActions.indices.length }}</strong> items on this page are selected.</span>
                                <button
                                    type="button"
                                    class="font-bold text-brandColor underline hover:opacity-80 transition cursor-pointer inline-flex items-center gap-1"
                                    :disabled="isLoadingAllIds"
                                    @click="selectAllMatching"
                                >
                                    <span v-if="isLoadingAllIds" class="icon-refresh inline-block animate-spin text-sm"></span>
                                    Select all @{{ available.meta.total }} items that match this filter
                                </button>
                            </span>
                            <span v-else class="inline-flex items-center gap-1.5 flex-wrap justify-center">
                                <span>✓ All <strong class="font-bold">@{{ available.meta.total }}</strong> items are selected across all pages.</span>
                                <button
                                    type="button"
                                    class="font-bold text-brandColor underline hover:opacity-80 transition cursor-pointer ml-1"
                                    @click="clearSelection"
                                >
                                    Clear selection
                                </button>
                            </span>
                        </div>

                        <template v-if="available.records.length">
                            <!-- Desktop View -->
                            <div
                                class="row grid min-w-full items-center gap-4 border-b px-4 py-3.5 text-black transition-all hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-950 max-lg:hidden"
                                v-for="record in available.records"
                                :class="{'min-w-max': gridsCount > 4}"
                                :style="`grid-template-columns: ${gridTemplateColumns}`"
                            >
                                <!-- Mass Actions -->
                                <p v-if="available.massActions.length">
                                    <label :for="`mass_action_select_record_${record[available.meta.primary_column]}`">
                                        <input
                                            type="checkbox"
                                            :name="`mass_action_select_record_${record[available.meta.primary_column]}`"
                                            :value="record[available.meta.primary_column]"
                                            :id="`mass_action_select_record_${record[available.meta.primary_column]}`"
                                            class="peer hidden"
                                            v-model="applied.massActions.indices"
                                        >

                                        <span class="icon-checkbox-outline peer-checked:icon-checkbox-select cursor-pointer rounded-md text-2xl text-gray-500 peer-checked:text-brandColor">
                                        </span>
                                    </label>
                                </p>

                                <!-- Columns -->
                                <template v-for="column in available.columns">
                                    <p
                                        class="whitespace-nowrap text-sm text-gray-800 dark:text-gray-200"
                                        v-html="record[column.index]"
                                        v-if="column.visibility"
                                    >
                                    </p>
                                </template>

                                <!-- Actions -->
                                <p
                                    class="flex h-full items-center justify-end gap-1.5 whitespace-nowrap place-self-end px-2"
                                    v-if="available.actions.length"
                                >
                                    <span
                                        class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800 max-sm:place-self-center"
                                        :class="action.icon"
                                        v-text="! action.icon ? action.title : ''"
                                        v-for="action in record.actions"
                                        @click="performAction(action)"
                                    >
                                    </span>
                                </p>
                            </div>
                            
                            <!-- Mobile Card View -->
                            <div
                                class="hidden border-b px-4 py-4 text-black dark:border-gray-800 dark:text-gray-300 max-lg:block"
                                v-for="record in available.records"
                            >
                                <div class="mb-2 flex items-center justify-between">
                                    <!-- Mass Actions for Mobile Cards -->
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <p v-if="available.massActions.length">
                                            <label :for="`mass_action_select_record_${record[available.meta.primary_column]}`">
                                                <input
                                                    type="checkbox"
                                                    :name="`mass_action_select_record_${record[available.meta.primary_column]}`"
                                                    :value="record[available.meta.primary_column]"
                                                    :id="`mass_action_select_record_${record[available.meta.primary_column]}`"
                                                    class="peer hidden"
                                                    v-model="applied.massActions.indices"
                                                >
        
                                                <span class="icon-checkbox-outline peer-checked:icon-checkbox-select cursor-pointer rounded-md text-2xl text-gray-500 peer-checked:text-brandColor">
                                                </span>
                                            </label>
                                        </p>

                                        <!-- Actions for Mobile -->
                                        <div
                                            class="flex w-full items-center justify-end"
                                            v-if="available.actions.length"
                                        >
                                            <span
                                                class="dark:hover:bg-gray-80 cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200"
                                                :class="action.icon"
                                                v-text="! action.icon ? action.title : ''"
                                                v-for="action in record.actions"
                                                @click="performAction(action)"
                                            >
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Content -->
                                <div class="grid gap-2">
                                    <template v-for="column in available.columns">
                                        <div class="flex flex-wrap items-baseline gap-x-2">
                                            <span class="text-slate-600 dark:text-gray-300" v-html="column.label + ':'"></span>
                                            <span class="break-words font-medium text-slate-900 dark:text-white" v-html="record[column.index]"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template v-else>
                            <div class="row grid border-b px-4 py-4 text-center text-gray-600 dark:border-gray-800 dark:text-gray-300">
                                <p>
                                    @lang('admin::app.components.datagrid.table.no-records-available')
                                </p>
                            </div>
                        </template>
                    </template>
                </slot>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-datagrid-table', {
            template: '#v-datagrid-table-template',

            props: ['isLoading', 'available', 'applied', 'isLoadingAllIds'],
            
            computed: {
                gridsCount() {
                    let count = this.available.columns.filter((column) => column.visibility).length;

                    if (this.available.actions.length) {
                        ++count;
                    }

                    if (this.available.massActions.length) {
                        ++count;
                    }

                    return count;
                },

                gridTemplateColumns() {
                    let tracks = [];

                    if (this.available.massActions.length) {
                        tracks.push('36px');
                    }

                    this.available.columns.forEach((column) => {
                        if (column.visibility) {
                            if (column.index === 'id') {
                                tracks.push('minmax(60px, 75px)');
                            } else if (column.index === 'contact_numbers' || column.index === 'emails') {
                                tracks.push('minmax(160px, 1.2fr)');
                            } else if (column.type === 'date' || column.type === 'datetime' || column.index === 'created_at' || column.index === 'expired_at' || column.index === 'first_call_date' || column.index === 'last_call_date') {
                                tracks.push('minmax(140px, 1fr)');
                            } else if (['sub_total', 'discount_amount', 'tax_amount', 'adjustment_amount', 'grand_total', 'price', 'lead_value', 'chit_value', 'loan_required_value', 'insurance_sum_assured', 'insurance_yearly_premium', 'insurance_monthly_premium', 'chit_monthly_payment'].includes(column.index)) {
                                tracks.push('minmax(170px, 1.2fr)');
                            } else if (['lead_source_name', 'lead_type_name', 'tag_name', 'rotten_lead', 'stage', 'status'].includes(column.index)) {
                                tracks.push('minmax(130px, 1fr)');
                            } else if (['sales_person', 'person_name'].includes(column.index)) {
                                tracks.push('minmax(150px, 1.2fr)');
                            } else if (['title', 'subject'].includes(column.index)) {
                                tracks.push('minmax(200px, 1.8fr)');
                            } else if (['primary_service_interest', 'employment_type', 'monthly_income_range', 'city_pincode', 'branch', 'link_shared', 'loan_rate_of_interest', 'loan_duration', 'chit_duration', 'chit_plan', 'loan_type', 'chit_type', 'insurance_type', 'scheme_intent'].includes(column.index)) {
                                tracks.push('minmax(150px, 1.2fr)');
                            } else {
                                const labelLen = (column.label || '').length;
                                const minWidth = Math.max(140, Math.min(240, labelLen * 10 + 20));
                                tracks.push(`minmax(${minWidth}px, 1fr)`);
                            }
                        }
                    });

                    if (this.available.actions.length) {
                        tracks.push('minmax(90px, auto)');
                    }

                    return tracks.length ? tracks.join(' ') : `repeat(${this.gridsCount}, minmax(0, 1fr))`;
                },
            },

            methods: {
                /**
                 * Select all records in the datagrid.
                 *
                 * @returns {void}
                 */
                selectAll() {
                    this.$emit('selectAll');
                },

                /**
                 * Select all matching records across all pages.
                 *
                 * @returns {void}
                 */
                selectAllMatching() {
                    this.$emit('selectAllMatching');
                },

                /**
                 * Clear current selection.
                 *
                 * @returns {void}
                 */
                clearSelection() {
                    this.$emit('clearSelection');
                },

                /**
                 * Perform a sorting operation on the specified column.
                 *
                 * @param {object} column
                 * @returns {void}
                 */
                sort(column) {
                    this.$emit('sort', column);
                },

                /**
                 * Perform the specified action.
                 *
                 * @param {object} action
                 * @returns {void}
                 */
                performAction(action) {
                    const method = action.method.toLowerCase();

                    switch (method) {
                        case 'get':
                            window.location.href = action.url;

                            break;

                        case 'post':
                        case 'put':
                        case 'patch':
                        case 'delete':
                            this.$emitter.emit('open-confirm-modal', {
                                agree: () => {
                                    this.$axios[method](action.url)
                                        .then(response => {
                                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                            this.$emit('actionSuccess', response.data);
                                        })
                                        .catch((error) => {
                                            this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });

                                            this.$emit('actionError', error.response.data);
                                        });
                                }
                            });

                            break;

                        default:
                            console.error('Method not supported.');

                            break;
                    }
                },
            },
        });
    </script>
@endpushOnce
