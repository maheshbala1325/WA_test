<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('customer_database', 'customer_database::app.index.title') }}
    </x-slot>

    <div class="flex flex-col gap-4">
        @include('customer_database::admin.partials.tabs', ['activeTab' => 'customers'])

        <v-customer-database ref="customerDatabase">
            <!-- DataGrid Shimmer -->
            <x-admin::shimmer.datagrid />
        </v-customer-database>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-customer-database-template"
        >
            <div class="flex flex-col gap-3.5">
                <!-- Attio Page Header Bar -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h1 class="attio-page-title">
                            {{ menu()->getLabel('customer_database', 'customer_database::app.index.title') }}
                        </h1>
                        <span
                            v-if="totalRecords !== null"
                            class="attio-count-pill"
                            v-text="totalRecords"
                        ></span>
                    </div>

                    <div class="flex items-center gap-2">
                        @if (bouncer()->hasPermission('customer_database.create'))
                            <button
                                type="button"
                                class="attio-btn-outline"
                                @click="openImportModal()"
                            >
                                <svg class="h-3.5 w-3.5 text-gray-600 dark:text-gray-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" x2="12" y1="3" y2="15"></line>
                                </svg>
                                <span>@lang('customer_database::app.index.import-btn')</span>
                            </button>

                            <button
                                type="button"
                                class="attio-btn-primary"
                                @click="openModal()"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"></path>
                                    <path d="M12 5v14"></path>
                                </svg>
                                <span>{{ ltrim(__('customer_database::app.index.add-btn'), '+ ') }}</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Unified Attio DataGrid Card -->
                <div class="attio-grid-card">
                    <x-admin::datagrid
                        :src="route('admin.customer_database.index')"
                        ref="datagrid"
                    >
                        <template #header="{
                            isLoading,
                            available,
                            applied,
                            selectAll,
                            sort,
                            performAction
                        }">
                            <template v-if="isLoading">
                                <x-admin::shimmer.datagrid.table.head />
                            </template>

                            <template v-else>
                                <div
                                    class="attio-table-head grid min-w-full items-center gap-3 max-lg:hidden"
                                    :style="`grid-template-columns: ${attioGridTemplate(available)}`"
                                >
                                    <!-- Select All Checkbox -->
                                    <div v-if="available.massActions.length" class="flex items-center">
                                        <button
                                            type="button"
                                            class="attio-checkbox-box"
                                            :class="{ 'is-checked': ['all', 'partial'].includes(applied.massActions.meta.mode) }"
                                            @click="selectAll"
                                            aria-label="Select all records"
                                        >
                                            <svg
                                                v-if="applied.massActions.meta.mode === 'all'"
                                                class="h-3 w-3"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="3"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            <svg
                                                v-else-if="applied.massActions.meta.mode === 'partial'"
                                                class="h-3 w-3"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="3"
                                                stroke-linecap="round"
                                            >
                                                <line x1="5" x2="19" y1="12" y2="12"></line>
                                            </svg>
                                        </button>
                                    </div>

                                    <!-- Columns -->
                                    <template v-for="column in available.columns" :key="column.index">
                                        <div
                                            v-if="column.visibility"
                                            class="flex min-w-0 items-center gap-1 select-none"
                                            :class="[
                                                column.sortable ? 'cursor-pointer hover:text-gray-900 dark:hover:text-white' : '',
                                                (column.index == applied.sort.column && applied.sort.order) ? 'text-gray-900 dark:text-white font-semibold' : ''
                                            ]"
                                            @click="column.sortable && sort(column)"
                                        >
                                            <span class="truncate" v-html="column.label"></span>

                                            <svg
                                                v-if="column.index == applied.sort.column && applied.sort.order === 'asc'"
                                                class="h-3 w-3 shrink-0 text-[#0284c7]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2.25"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <path d="m18 15-6-6-6 6"></path>
                                            </svg>
                                            <svg
                                                v-else-if="column.index == applied.sort.column && applied.sort.order === 'desc'"
                                                class="h-3 w-3 shrink-0 text-[#0284c7]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2.25"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <path d="m6 9 6 6 6-6"></path>
                                            </svg>
                                            <svg
                                                v-else-if="column.sortable"
                                                class="h-3 w-3 shrink-0 text-gray-400"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <path d="m7 15 5 5 5-5"></path>
                                                <path d="m7 9 5-5 5 5"></path>
                                            </svg>
                                        </div>
                                    </template>

                                    <!-- Actions Header -->
                                    <div
                                        v-if="available.actions.length"
                                        class="text-right font-medium"
                                    >
                                        @lang('admin::app.components.datagrid.table.actions')
                                    </div>
                                </div>
                            </template>
                        </template>

                        <template #body="{
                            isLoading,
                            available,
                            applied,
                            selectAll,
                            sort,
                            performAction,
                            gridTemplateColumns
                        }">
                            <template v-if="isLoading">
                                <x-admin::shimmer.datagrid.table.body />
                            </template>

                            <template v-else>
                                <template v-if="available.records.length">
                                    <!-- Desktop Rows -->
                                    <div
                                        class="attio-table-row grid min-w-full items-center gap-3 max-lg:hidden"
                                        v-for="record in available.records"
                                        :key="record.id"
                                        :style="`grid-template-columns: ${attioGridTemplate(available)}`"
                                    >
                                        <!-- Mass Action Checkbox -->
                                        <div v-if="available.massActions.length" class="flex items-center">
                                            <label :for="`mass_action_select_record_${record[available.meta.primary_column]}`" class="flex items-center cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    :name="`mass_action_select_record_${record[available.meta.primary_column]}`"
                                                    :value="record[available.meta.primary_column]"
                                                    :id="`mass_action_select_record_${record[available.meta.primary_column]}`"
                                                    class="peer sr-only"
                                                    v-model="applied.massActions.indices"
                                                >
                                                <span
                                                    class="attio-checkbox-box"
                                                    :class="{ 'is-checked': applied.massActions.indices.includes(record[available.meta.primary_column]) }"
                                                >
                                                    <svg
                                                        v-if="applied.massActions.indices.includes(record[available.meta.primary_column])"
                                                        class="h-3 w-3"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="3"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    >
                                                        <polyline points="20 6 9 17 4 12"></polyline>
                                                    </svg>
                                                </span>
                                            </label>
                                        </div>

                                        <!-- Columns -->
                                        <template v-for="column in available.columns" :key="column.index">
                                            <template v-if="column.visibility">
                                                <!-- Name with circular monogram -->
                                                <div
                                                    v-if="column.index === 'name'"
                                                    class="flex min-w-0 items-center gap-2.5"
                                                >
                                                    <span class="attio-avatar-mono">
                                                        @{{ initials(record.name) }}
                                                    </span>
                                                    <div class="min-w-0 flex flex-col items-start gap-0.5">
                                                        <span
                                                            class="max-w-full truncate font-medium text-gray-900 dark:text-white"
                                                            :title="record.name"
                                                            v-text="record.name || '—'"
                                                        ></span>
                                                        <span
                                                            v-if="isRecentlyAdded(record.created_at)"
                                                            class="attio-status-pill is-approved"
                                                            style="font-size: 10px; padding: 1px 7px; gap: 4px;"
                                                        >
                                                            <span class="attio-status-dot" style="width: 5px; height: 5px;"></span>
                                                            <span>Recently added</span>
                                                        </span>
                                                    </div>
                                                </div>

                                                <!-- Location Pill -->
                                                <div
                                                    v-else-if="column.index === 'location'"
                                                    class="min-w-0"
                                                >
                                                    <span
                                                        v-if="record.location && record.location !== '-'"
                                                        class="attio-location-pill"
                                                        :title="record.location"
                                                    >
                                                        <svg class="h-3 w-3 shrink-0 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                                                            <circle cx="12" cy="10" r="3"></circle>
                                                        </svg>
                                                        <span class="truncate" v-text="record.location"></span>
                                                    </span>
                                                    <span v-else class="text-gray-400">—</span>
                                                </div>

                                                <!-- Mobile Number -->
                                                <p
                                                    v-else-if="column.index === 'mobile_number'"
                                                    class="truncate tabular-nums text-gray-700 dark:text-gray-300"
                                                    :title="record.mobile_number"
                                                    v-text="record.mobile_number || '—'"
                                                ></p>

                                                <!-- Address / Last Visit / Other Columns -->
                                                <p
                                                    v-else
                                                    class="truncate"
                                                    :class="(record[column.index] && record[column.index] !== '-') ? 'text-gray-600 dark:text-gray-300' : 'text-gray-400'"
                                                    :title="record[column.index]"
                                                    v-text="(record[column.index] && record[column.index] !== '-') ? record[column.index] : '—'"
                                                ></p>
                                            </template>
                                        </template>

                                        <!-- Actions -->
                                        <div
                                            class="flex items-center justify-end gap-1"
                                            v-if="available.actions.length"
                                        >
                                            <template v-for="action in record.actions" :key="action.index">
                                                <button
                                                    v-if="action.index === 'edit'"
                                                    type="button"
                                                    class="attio-row-action-btn"
                                                    :title="action.title"
                                                    @click="editModal(action.url)"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                                        <path d="m15 5 4 4"></path>
                                                    </svg>
                                                </button>

                                                <button
                                                    v-else
                                                    type="button"
                                                    class="attio-row-action-btn is-danger"
                                                    :title="action.title"
                                                    @click="performAction(action)"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18"></path>
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                    </svg>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Mobile Card View -->
                                    <div
                                        class="hidden border-b border-gray-100 px-4 py-3.5 text-gray-800 dark:border-gray-800 dark:text-gray-200 max-lg:block"
                                        v-for="record in available.records"
                                        :key="`mobile-${record.id}`"
                                    >
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5">
                                                <label v-if="available.massActions.length" :for="`mobile_mass_action_select_record_${record[available.meta.primary_column]}`" class="flex items-center cursor-pointer">
                                                    <input
                                                        type="checkbox"
                                                        :name="`mobile_mass_action_select_record_${record[available.meta.primary_column]}`"
                                                        :value="record[available.meta.primary_column]"
                                                        :id="`mobile_mass_action_select_record_${record[available.meta.primary_column]}`"
                                                        class="peer sr-only"
                                                        v-model="applied.massActions.indices"
                                                    >
                                                    <span
                                                        class="attio-checkbox-box"
                                                        :class="{ 'is-checked': applied.massActions.indices.includes(record[available.meta.primary_column]) }"
                                                    >
                                                        <svg
                                                            v-if="applied.massActions.indices.includes(record[available.meta.primary_column])"
                                                            class="h-3 w-3"
                                                            viewBox="0 0 24 24"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            stroke-width="3"
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                        >
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                    </span>
                                                </label>

                                                <span class="attio-avatar-mono">@{{ initials(record.name) }}</span>
                                                <div class="min-w-0 flex flex-col items-start gap-0.5">
                                                    <span class="font-medium text-sm text-gray-900 dark:text-white" v-text="record.name"></span>
                                                    <span
                                                        v-if="isRecentlyAdded(record.created_at)"
                                                        class="attio-status-pill is-approved"
                                                        style="font-size: 10px; padding: 1px 7px; gap: 4px;"
                                                    >
                                                        <span class="attio-status-dot" style="width: 5px; height: 5px;"></span>
                                                        <span>Recently added</span>
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1" v-if="available.actions.length">
                                                <template v-for="action in record.actions" :key="action.index">
                                                    <button
                                                        v-if="action.index === 'edit'"
                                                        type="button"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                                                        :title="action.title"
                                                        @click="editModal(action.url)"
                                                    >
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                                            <path d="m15 5 4 4"></path>
                                                        </svg>
                                                    </button>

                                                    <button
                                                        v-else
                                                        type="button"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-gray-400 hover:bg-red-50 hover:text-red-600"
                                                        :title="action.title"
                                                        @click="performAction(action)"
                                                    >
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M3 6h18"></path>
                                                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                        </svg>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="grid gap-1 text-xs text-gray-600 dark:text-gray-300 pl-7">
                                            <div>@{{ record.mobile_number }}</div>
                                            <div v-if="record.location && record.location !== '-'" class="inline-flex w-fit items-center gap-1 attio-location-pill">
                                                @{{ record.location }}
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <template v-else>
                                    <div class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                        @lang('admin::app.components.datagrid.table.no-records-available')
                                    </div>
                                </template>

                                <!-- Integrated Attio Pagination Footer -->
                                <div class="attio-grid-footer" v-if="available.meta && available.meta.total !== undefined">
                                    <div>
                                        <span class="font-medium text-gray-900 dark:text-white">
                                            @{{ available.meta.from ?? 0 }}&ndash;@{{ available.meta.to ?? 0 }}
                                        </span>
                                        <span class="text-gray-500 dark:text-gray-400">
                                            of @{{ available.meta.total }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <select
                                            class="cursor-pointer rounded-md border border-transparent bg-transparent py-1 pl-1 pr-2 text-xs font-medium text-gray-600 hover:bg-gray-100 focus:outline-none dark:text-gray-300 dark:hover:bg-gray-800"
                                            :value="applied.pagination.perPage"
                                            @change="changePerPage($event.target.value)"
                                        >
                                            <option
                                                v-for="opt in (available.meta.per_page_options || [10, 20, 30, 40, 50])"
                                                :key="opt"
                                                :value="opt"
                                            >
                                                @{{ opt }} / page
                                            </option>
                                        </select>

                                        <div class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                class="attio-pager-btn"
                                                :disabled="(available.meta.current_page || 1) <= 1"
                                                @click="goToPage((available.meta.current_page || 1) - 1)"
                                                aria-label="Previous page"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m15 18-6-6 6-6"></path>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                class="attio-pager-btn"
                                                :disabled="(available.meta.current_page || 1) >= (available.meta.last_page || 1)"
                                                @click="goToPage((available.meta.current_page || 1) + 1)"
                                                aria-label="Next page"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m9 18 6-6-6-6"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </template>
                    </x-admin::datagrid>
                </div>
            </div>

            <!-- Add / Edit Customer Modal -->
            <x-admin::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
                ref="modalForm"
            >
                <form @submit="handleSubmit($event, updateOrCreate)">
                    <x-admin::modal ref="customerModal">
                        <x-slot:header>
                            <p class="attio-modal-title">
                                @{{
                                    isEditMode
                                        ? "@lang('customer_database::app.index.edit-title')"
                                        : "@lang('customer_database::app.index.create-title')"
                                }}
                            </p>
                        </x-slot>

                        <x-slot:content>
                            <x-admin::form.control-group.control
                                type="hidden"
                                name="id"
                            />

                            <!-- Name -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('customer_database::app.index.fields.name')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="customer-name"
                                    name="name"
                                    rules="required"
                                    :label="trans('customer_database::app.index.fields.name')"
                                />

                                <x-admin::form.control-group.error control-name="name" />
                            </x-admin::form.control-group>

                            <!-- Mobile Number -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('customer_database::app.index.fields.mobile-number')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="customer-mobile-number"
                                    name="mobile_number"
                                    rules="required"
                                    :label="trans('customer_database::app.index.fields.mobile-number')"
                                    :placeholder="trans('customer_database::app.index.fields.mobile-placeholder')"
                                />

                                <x-admin::form.control-group.error control-name="mobile_number" />
                            </x-admin::form.control-group>

                            <!-- Location -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('customer_database::app.index.fields.location')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="customer-location"
                                    name="location"
                                    rules="required"
                                    :label="trans('customer_database::app.index.fields.location')"
                                />

                                <x-admin::form.control-group.error control-name="location" />
                            </x-admin::form.control-group>

                            <!-- Address -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('customer_database::app.index.fields.address')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="customer-address"
                                    name="address"
                                    rules="required"
                                    :label="trans('customer_database::app.index.fields.address')"
                                />

                                <x-admin::form.control-group.error control-name="address" />
                            </x-admin::form.control-group>

                            <!-- Last Visit -->
                            <x-admin::form.control-group class="!mb-0">
                                <x-admin::form.control-group.label>
                                    @lang('customer_database::app.index.fields.last-visit')
                                </x-admin::form.control-group.label>

                                <v-field
                                    v-slot="{ field, errors }"
                                    name="last_visit"
                                    label="@lang('customer_database::app.index.fields.last-visit')"
                                >
                                    <input
                                        type="datetime-local"
                                        id="customer-last-visit"
                                        name="last_visit"
                                        v-bind="field"
                                        :class="[errors.length ? 'border !border-red-600 hover:border-red-600' : '']"
                                        class="attio-input w-full"
                                    />
                                </v-field>

                                <x-admin::form.control-group.error control-name="last_visit" />
                            </x-admin::form.control-group>
                        </x-slot>

                        <x-slot:footer>
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    class="attio-btn-outline"
                                    @click="$refs.customerModal.close()"
                                >
                                    @lang('customer_database::app.index.cancel-btn')
                                </button>

                                <button
                                    type="submit"
                                    class="attio-btn-primary"
                                    :disabled="isProcessing"
                                >
                                    <svg
                                        v-if="isProcessing"
                                        class="h-3.5 w-3.5 animate-spin"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        aria-hidden="true"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>@lang('customer_database::app.index.save-btn')</span>
                                </button>
                            </div>
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>

            <!-- Import Customers Excel / CSV Modal -->
            <x-admin::modal ref="importModal">
                <x-slot:header>
                    <p class="attio-modal-title">
                        @lang('customer_database::app.index.import-modal.title')
                    </p>
                </x-slot>

                <x-slot:content>
                    <div class="flex flex-col gap-4">
                        <!-- Sample Format & Download -->
                        <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white">
                                        @lang('customer_database::app.index.import-modal.sample-title')
                                    </h4>
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        @lang('customer_database::app.index.import-modal.sample-help')
                                    </p>
                                </div>

                                <a
                                    href="{{ route('admin.customer_database.download_sample') }}"
                                    class="attio-btn-outline"
                                    download
                                >
                                    <svg class="h-3.5 w-3.5 text-gray-600 dark:text-gray-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" x2="12" y1="15" y2="3"></line>
                                    </svg>
                                    <span>@lang('customer_database::app.index.import-modal.download-sample-btn')</span>
                                </a>
                            </div>

                            <div class="mt-3 overflow-x-auto rounded border border-gray-200 dark:border-gray-700">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-gray-100 text-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                        <tr>
                                            <th class="border-b border-gray-200 p-2 font-semibold dark:border-gray-700">Name *</th>
                                            <th class="border-b border-gray-200 p-2 font-semibold dark:border-gray-700">Mobile Number *</th>
                                            <th class="border-b border-gray-200 p-2 font-semibold dark:border-gray-700">Location *</th>
                                            <th class="border-b border-gray-200 p-2 font-semibold dark:border-gray-700">Address *</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white text-gray-600 dark:divide-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        <tr>
                                            <td class="p-2">Priya Sharma</td>
                                            <td class="p-2 font-mono">9876543210</td>
                                            <td class="p-2">Tenkasi</td>
                                            <td class="p-2">14, Gandhi Street, Tenkasi</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- File Input -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                @lang('customer_database::app.index.import-modal.file-label') <span class="text-red-500">*</span>
                            </label>

                            <input
                                type="file"
                                ref="importFileInput"
                                accept=".xlsx,.xls,.csv"
                                @change="onImportFileChange"
                                :disabled="isImporting"
                                class="w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brandColor hover:file:bg-blue-100 dark:file:bg-gray-800 dark:file:text-white"
                            />

                            <p class="mt-1 text-xs text-gray-400">
                                @lang('customer_database::app.index.import-modal.file-help')
                            </p>
                        </div>

                        <p v-if="importError" class="text-xs font-medium text-red-600 dark:text-red-400">
                            @{{ importError }}
                        </p>

                        <!-- Loading Banner -->
                        <div
                            v-if="isImporting"
                            class="flex items-center gap-3 rounded-md bg-blue-50 p-3 text-sm text-blue-700 dark:bg-blue-950/40 dark:text-blue-300"
                        >
                            <svg class="h-5 w-5 animate-spin text-brandColor" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>@lang('customer_database::app.index.import-modal.processing')</span>
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="attio-btn-outline"
                            @click="$refs.importModal.close()"
                            :disabled="isImporting"
                        >
                            @lang('customer_database::app.index.cancel-btn')
                        </button>

                        <button
                            type="button"
                            class="attio-btn-primary"
                            @click="uploadExcelFile"
                            :disabled="isImporting || !selectedImportFile"
                        >
                            <span v-if="isImporting">@lang('customer_database::app.index.import-modal.uploading-btn')</span>
                            <span v-else>@lang('customer_database::app.index.import-modal.start-btn')</span>
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>

            <!-- Import Results Summary Modal -->
            <x-admin::modal ref="importResultModal" size="large">
                <x-slot:header>
                    <p class="attio-modal-title">
                        @lang('customer_database::app.index.import-modal.results-title')
                    </p>
                </x-slot>

                <x-slot:content>
                    <div class="flex flex-col gap-4" style="max-height: 75vh; overflow-y: auto;">
                        <!-- Summary Cards -->
                        <div class="grid grid-cols-3 gap-3">
                            <div class="rounded-lg bg-gray-50 p-3 text-center dark:bg-gray-800">
                                <div class="text-xs text-gray-500 dark:text-gray-400">@lang('customer_database::app.index.import-modal.total-rows')</div>
                                <div class="text-xl font-bold text-gray-800 dark:text-white">@{{ importResult.total }}</div>
                            </div>

                            <div class="rounded-lg bg-emerald-50 p-3 text-center dark:bg-emerald-950/40">
                                <div class="text-xs text-emerald-600 dark:text-emerald-400">@lang('customer_database::app.index.import-modal.imported-count')</div>
                                <div class="text-xl font-bold text-emerald-700 dark:text-emerald-300">@{{ importResult.created_count }}</div>
                            </div>

                            <div class="rounded-lg bg-amber-50 p-3 text-center dark:bg-amber-950/40">
                                <div class="text-xs text-amber-600 dark:text-amber-400">@lang('customer_database::app.index.import-modal.skipped-count')</div>
                                <div class="text-xl font-bold text-amber-700 dark:text-amber-300">@{{ importResult.skipped_count }}</div>
                            </div>
                        </div>

                        <!-- Skipped Contacts Breakdown -->
                        <div v-if="importResult.skipped && importResult.skipped.length > 0">
                            <h4 class="mb-2 text-sm font-bold text-amber-800 dark:text-amber-400">
                                @lang('customer_database::app.index.import-modal.skipped-heading') (@{{ importResult.skipped.length }})
                            </h4>

                            <div
                                ref="skippedTableContainer"
                                class="rounded-lg border border-amber-200 bg-amber-50/30 text-xs dark:border-amber-900/50 dark:bg-gray-800"
                                style="max-height: 260px; overflow-y: auto; overflow-x: auto;"
                            >
                                <table class="w-full text-left" style="border-collapse: separate; border-spacing: 0;">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="border-b border-amber-200 px-3 py-2 font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Row</th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="border-b border-amber-200 px-3 py-2 font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Name</th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="border-b border-amber-200 px-3 py-2 font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Mobile Number</th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="border-b border-amber-200 px-3 py-2 font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Location</th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="border-b border-amber-200 px-3 py-2 font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Address</th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="border-b border-amber-200 px-3 py-2 font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-amber-200/60 bg-white text-gray-700 dark:divide-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        <tr v-for="(item, idx) in importResult.skipped" :key="idx">
                                            <td class="px-3 py-2 font-mono text-gray-500">@{{ item.row }}</td>
                                            <td class="px-3 py-2 font-medium">@{{ item.name }}</td>
                                            <td class="px-3 py-2 font-mono">@{{ item.mobile_number }}</td>
                                            <td class="px-3 py-2">@{{ item.location }}</td>
                                            <td class="truncate px-3 py-2" style="max-width: 180px;" :title="item.address">@{{ item.address }}</td>
                                            <td class="px-3 py-2 font-medium text-amber-700 dark:text-amber-300">@{{ item.reason }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end">
                        <button
                            type="button"
                            class="attio-btn-primary"
                            @click="closeImportResultModal"
                        >
                            @lang('customer_database::app.index.import-modal.done-btn')
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </script>

        <script type="module">
            app.component('v-customer-database', {
                template: '#v-customer-database-template',

                data() {
                    return {
                        isProcessing: false,
                        isEditMode: false,
                        isImporting: false,
                        selectedImportFile: null,
                        importError: '',
                        importResult: {
                            total: 0,
                            created_count: 0,
                            skipped_count: 0,
                            skipped: [],
                        },
                    };
                },

                computed: {
                    gridsCount() {
                        const datagrid = this.$refs.datagrid;

                        if (! datagrid) {
                            return 0;
                        }

                        let count = datagrid.available.columns.length;

                        if (datagrid.available.actions.length) {
                            ++count;
                        }

                        if (datagrid.available.massActions.length) {
                            ++count;
                        }

                        return count;
                    },

                    totalRecords() {
                        const total = this.$refs.datagrid?.available?.meta?.total;

                        return total !== undefined && total !== null ? total : null;
                    },
                },

                mounted() {
                    const src = @json(route('admin.customer_database.index'));
                    const savedDatagrids = JSON.parse(localStorage.getItem('datagrids') || '[]');
                    const hasSavedGrid = Array.isArray(savedDatagrids) && savedDatagrids.some(grid => grid.src === src);

                    if (! hasSavedGrid && this.$refs.datagrid) {
                        this.$refs.datagrid.changePerPageOption(50);
                    }

                    const urlSearch = new URLSearchParams(window.location.search).get('search');
                    if (urlSearch && this.$refs.datagrid) {
                        this.$refs.datagrid.search({
                            columns: [{ index: 'all', value: [urlSearch.trim()] }],
                        });
                    }
                },

                methods: {
                    initials(name) {
                        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                        if (! parts.length) {
                            return '?';
                        }
                        if (parts.length >= 2) {
                            return (parts[0][0] + parts[1][0]).toUpperCase();
                        }

                        return parts[0].slice(0, 2).toUpperCase();
                    },

                    isRecentlyAdded(createdAt) {
                        if (! createdAt || createdAt === '-') {
                            return false;
                        }

                        const raw = String(createdAt).trim();
                        const isoCandidate = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/.test(raw)
                            ? raw.replace(' ', 'T')
                            : raw;

                        const parsed = new Date(isoCandidate);
                        if (Number.isNaN(parsed.getTime())) {
                            return false;
                        }

                        const diffMs = Date.now() - parsed.getTime();
                        const sevenDaysMs = 7 * 24 * 60 * 60 * 1000;

                        return diffMs >= -86400000 && diffMs <= sevenDaysMs;
                    },

                    attioGridTemplate(available) {
                        const tracks = [];
                        if (available?.massActions?.length) {
                            tracks.push('28px');
                        }
                        (available?.columns || []).forEach((col) => {
                            if (! col.visibility) {
                                return;
                            }
                            if (col.index === 'name') {
                                tracks.push('minmax(160px, 1.25fr)');
                            } else if (col.index === 'mobile_number') {
                                tracks.push('minmax(115px, 0.9fr)');
                            } else if (col.index === 'location') {
                                tracks.push('minmax(115px, 0.9fr)');
                            } else if (col.index === 'address') {
                                tracks.push('minmax(125px, 1fr)');
                            } else if (col.index === 'last_visit' || col.index === 'created_at') {
                                tracks.push('minmax(128px, 0.95fr)');
                            } else {
                                tracks.push('minmax(120px, 1fr)');
                            }
                        });
                        if (available?.actions?.length) {
                            tracks.push('76px');
                        }

                        return tracks.join(' ');
                    },

                    goToPage(newPage) {
                        if (this.$refs.datagrid && newPage >= 1) {
                            this.$refs.datagrid.changePage(newPage);
                        }
                    },

                    changePerPage(perPage) {
                        if (this.$refs.datagrid) {
                            this.$refs.datagrid.changePerPageOption(Number(perPage));
                        }
                    },
                    openModal() {
                        this.isEditMode = false;

                        this.$refs.modalForm.resetForm({
                            values: {
                                id: '',
                                name: '',
                                mobile_number: '',
                                location: '',
                                address: '',
                                last_visit: '',
                            },
                        });

                        this.$refs.customerModal.open();
                    },

                    editModal(url) {
                        this.$axios.get(url)
                            .then(response => {
                                this.isEditMode = true;

                                this.$refs.modalForm.setValues(response.data.data);

                                this.$refs.customerModal.open();
                            })
                            .catch(error => {
                                const message = error?.response?.data?.message || 'Unable to load customer details.';
                                this.$emitter.emit('add-flash', { type: 'error', message });
                            });
                    },

                    updateOrCreate(params, { resetForm, setErrors }) {
                        this.isProcessing = true;

                        const url = params.id
                            ? "{{ route('admin.customer_database.update', ':id') }}".replace(':id', params.id)
                            : "{{ route('admin.customer_database.store') }}";

                        this.$axios.post(url, {
                            ...params,
                            _method: params.id ? 'put' : 'post',
                        }).then(response => {
                            this.isProcessing = false;

                            this.$refs.customerModal.close();

                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                            this.$refs.datagrid.get();

                            resetForm();
                        }).catch(error => {
                            this.isProcessing = false;

                            if (error?.response?.status === 422) {
                                setErrors(error.response.data.errors);
                            } else {
                                const message = error?.response?.data?.message || 'Failed to save customer.';
                                this.$emitter.emit('add-flash', { type: 'error', message });
                            }
                        });
                    },

                    openImportModal() {
                        this.selectedImportFile = null;
                        this.importError = '';

                        if (this.$refs.importFileInput) {
                            this.$refs.importFileInput.value = '';
                        }

                        this.$refs.importModal.open();
                    },

                    onImportFileChange(e) {
                        this.importError = '';
                        const files = e.target.files;
                        this.selectedImportFile = files && files.length > 0 ? files[0] : null;
                    },

                    uploadExcelFile() {
                        if (! this.selectedImportFile) {
                            this.importError = 'Please choose an Excel or CSV file first.';

                            return;
                        }

                        const formData = new FormData();
                        formData.append('file', this.selectedImportFile);

                        this.isImporting = true;
                        this.importError = '';

                        this.$axios.post("{{ route('admin.customer_database.import') }}", formData, {
                            headers: {
                                'Content-Type': 'multipart/form-data',
                            },
                        })
                            .then(response => {
                                this.isImporting = false;
                                this.$refs.importModal.close();

                                this.importResult = {
                                    total: response.data.total || 0,
                                    created_count: response.data.created_count || 0,
                                    skipped_count: response.data.skipped_count || 0,
                                    skipped: response.data.skipped || [],
                                };

                                this.$refs.datagrid.get();
                                this.$refs.importResultModal.open();

                                this.$nextTick(() => {
                                    if (this.$refs.skippedTableContainer) {
                                        this.$refs.skippedTableContainer.scrollTop = 0;
                                    }
                                });

                                this.$emitter.emit('add-flash', {
                                    type: (this.importResult.skipped_count > 0 && this.importResult.created_count === 0) ? 'warning' : 'success',
                                    message: response.data.message,
                                });
                            })
                            .catch(error => {
                                this.isImporting = false;
                                const message = error?.response?.data?.message || 'Failed to import customers. Please check file format.';
                                this.importError = message;
                                this.$emitter.emit('add-flash', { type: 'error', message });
                            });
                    },

                    closeImportResultModal() {
                        this.$refs.importResultModal.close();
                        this.$refs.datagrid.get();
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
