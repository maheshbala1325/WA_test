{!! view_render_event('admin.leads.index.kanban.filter.before') !!}

<v-kanban-filter
    :is-loading="isLoading"
    :available="available"
    :applied="applied"
    @applyFilters="filter"
>
</v-kanban-filter>

{!! view_render_event('admin.leads.index.kanban.filter.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-kanban-filter-template"
    >
        {!! view_render_event('admin.leads.index.kanban.filter.drawer.before') !!}

        <x-admin::drawer
            width="350px"
            ref="kanbanFilterDrawer"
        >
                <!-- Drawer Toggler -->
                <x-slot:toggle>
                    {!! view_render_event('admin.leads.index.kanban.filter.drawer.toggle_button.before') !!}

                    <div class="relative flex cursor-pointer items-center gap-1.5 rounded-md bg-sky-100 px-3.5 py-[9px] font-semibold text-sky-600 dark:bg-brandColor dark:text-white hover:bg-sky-200 transition-all select-none">
                        <span>@lang('admin::app.leads.index.kanban.toolbar.filters.filter')</span>

                        <span
                            class="inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-extrabold bg-sky-600 text-white dark:bg-white dark:text-brandColor rounded-full min-w-[17px] h-[17px] shadow-xs"
                            v-if="hasAnyAppliedColumn()"
                        >
                            @{{ getAppliedColumns().length }}
                        </span>
                    </div>

                    {!! view_render_event('admin.leads.index.kanban.filter.drawer.toggle_button.after') !!}
                </x-slot>

                <!-- Drawer Header -->
                <x-slot:header class="p-3.5">
                    {!! view_render_event('admin.leads.index.kanban.filter.drawer.header.title.before') !!}

                    <div class="grid gap-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xl font-semibold dark:text-white">
                                @lang('admin::app.leads.index.kanban.toolbar.filters.filters')
                            </p>

                            <div
                                v-if="hasAnyAppliedColumn() || filters.columns.length > 0"
                                class="cursor-pointer text-xs font-medium leading-8 text-brandColor hover:underline"
                                @click="removeAllFilters"
                            >
                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                            </div>
                        </div>
                    </div>

                    {!! view_render_event('admin.leads.index.kanban.filter.drawer.header.title.after') !!}
                </x-slot>

            <!-- Drawer Content -->
            <x-slot:content>
                {!! view_render_event('admin.leads.index.kanban.filter.drawer.content.before') !!}

                <div>
                    <div v-for="column in available.columns">
                        <div v-if="column.filterable">
                            <!-- Boolean -->
                            <div v-if="column.type === 'boolean'">
                                <!-- Dropdown -->
                                <template v-if="column.filterable_type === 'dropdown'">
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mb-2 mt-1.5">
                                        <x-admin::dropdown>
                                            <x-slot:toggle>
                                                <button
                                                    type="button"
                                                    class="inline-flex w-full cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border bg-white px-2.5 py-1.5 text-center leading-6 text-gray-600 transition-all marker:shadow hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                                >
                                                    <!-- If Allow Multiple Values -->
                                                    <span
                                                        class="text-sm text-gray-400 dark:text-gray-400"
                                                        v-text="'@lang('admin::app.leads.index.kanban.toolbar.filters.select')'"
                                                        v-if="column.allow_multiple_values"
                                                    >
                                                    </span>

                                                    <!-- If Allow Single Value -->
                                                    <span
                                                        class="text-sm text-gray-400 dark:text-gray-400"
                                                        v-text="column.filterable_options.find((option => option.value === getAppliedColumnValues(column.index)))?.label ?? '@lang('admin::app.leads.index.kanban.toolbar.filters.select')'"
                                                        v-else
                                                    >
                                                    </span>

                                                    <span class="icon-down-arrow text-2xl"></span>
                                                </button>
                                            </x-slot>

                                            <x-slot:menu>
                                                <x-admin::dropdown.menu.item
                                                    v-for="option in getColumnFilterableOptions(column)"
                                                    v-text="option.label"
                                                    @click="addFilter(option.value, column)"
                                                >
                                                </x-admin::dropdown.menu.item>
                                            </x-slot>
                                        </x-admin::dropdown>
                                    </div>

                                    <div class="mb-4 flex flex-wrap gap-2">
                                        <!-- If Allow Multiple Values -->
                                        <template v-if="column.allow_multiple_values">
                                            <p
                                                class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                                v-for="appliedColumnValue in getAppliedColumnValues(column.index)"
                                            >
                                                <!-- Retrieving the label from the options based on the applied column value. -->
                                                <span v-text="getColumnFilterableOptions(column).find((option => option.value == appliedColumnValue))?.label ?? (appliedColumnValue === 'null' ? 'Is Empty' : appliedColumnValue)"></span>

                                                <span
                                                    class="icon-cross-large-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                    @click="removeAppliedColumnValue(column.index, appliedColumnValue)"
                                                >
                                                </span>
                                            </p>
                                        </template>
                                    </div>
                                </template>

                                <!-- Basic (If Needed) -->
                                <template v-else></template>
                            </div>

                            <!-- Date -->
                            <div v-else-if="column.type === 'date'">
                                <!-- Range -->
                                <template v-if="column.filterable_type === 'date_range'">
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Quick Options -->
                                    <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                        <p
                                            class="cursor-pointer rounded-md border px-3 py-2 text-center text-sm font-medium leading-6 text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:text-gray-300 dark:hover:border-gray-400"
                                            v-for="option in column.filterable_options"
                                            v-text="option.label"
                                            @click="addFilter(
                                                $event,
                                                column,
                                                { quickFilter: { isActive: true, selectedFilter: option } }
                                            )"
                                        >
                                        </p>
                                    </div>

                                    <!-- From / To Pickers -->
                                    <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                        <x-admin::flat-picker.date ::allow-input="false">
                                            <input
                                                type="date"
                                                :name="`${column.index}[from]`"
                                                value=""
                                                class="flex min-h-[39px] w-full rounded-md border px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 ltr:pr-8 rtl:pl-8"
                                                placeholder="@lang('admin::app.leads.index.kanban.toolbar.filters.from')"
                                                :ref="`${column.index}[from]`"
                                                @change="addFilter(
                                                    $event,
                                                    column,
                                                    { range: { name: 'from' }, quickFilter: { isActive: false } }
                                                )"
                                            />
                                        </x-admin::flat-picker.date>

                                        <x-admin::flat-picker.date ::allow-input="false">
                                            <input
                                                type="date"
                                                :name="`${column.index}[to]`"
                                                value=""
                                                class="flex min-h-[39px] w-full rounded-md border px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 ltr:pr-8 rtl:pl-8"
                                                placeholder="@lang('admin::app.leads.index.kanban.toolbar.filters.to')"
                                                :ref="`${column.index}[to]`"
                                                @change="addFilter(
                                                    $event,
                                                    column,
                                                    { range: { name: 'to' }, quickFilter: { isActive: false } }
                                                )"
                                            />
                                        </x-admin::flat-picker.date>
                                    </div>

                                    <!-- Applied Tags -->
                                    <div class="mt-2 mb-4 flex flex-wrap gap-2" v-if="findAppliedColumn(column.index)">
                                        <p class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white">
                                            <span>
                                                @{{ getFormattedDates(findAppliedColumn(column.index)) }}
                                            </span>

                                            <span
                                                class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                @click="removeAppliedColumnValue(column.index)"
                                            >
                                            </span>
                                        </p>
                                    </div>
                                </template>

                                <!-- Basic -->
                                <template v-else>
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mt-1.5 grid">
                                        <x-admin::flat-picker.date ::allow-input="false">
                                            <input
                                                type="date"
                                                :name="column.index"
                                                value=""
                                                class="flex min-h-[39px] w-full rounded-md border px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400"
                                                :placeholder="column.label"
                                                :ref="column.index"
                                                @change="addFilter($event, column)"
                                            />
                                        </x-admin::flat-picker.date>

                                        <div class="mb-4 flex flex-wrap gap-2">
                                            <p
                                                class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                                v-if="findAppliedColumn(column.index)"
                                            >
                                                <span>
                                                    @{{ getFormattedDates(findAppliedColumn(column.index)) }}
                                                </span>

                                                <span
                                                    class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                    @click="removeAppliedColumnValue(column.index)"
                                                >
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Date Time -->
                            <div v-else-if="column.type === 'datetime'">
                                <!-- Range -->
                                <template v-if="column.filterable_type === 'datetime_range'">
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Quick Options -->
                                    <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                        <p
                                            class="cursor-pointer rounded-md border px-3 py-2 text-center text-sm font-medium leading-6 text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:text-gray-300 dark:hover:border-gray-400"
                                            v-for="option in column.filterable_options"
                                            v-text="option.label"
                                            @click="addFilter(
                                                $event,
                                                column,
                                                { quickFilter: { isActive: true, selectedFilter: option } }
                                            )"
                                        >
                                        </p>
                                    </div>

                                    <!-- From / To Pickers -->
                                    <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                        <x-admin::flat-picker.datetime ::allow-input="false">
                                            <input
                                                type="datetime-local"
                                                :name="`${column.index}[from]`"
                                                value=""
                                                class="flex min-h-[39px] w-full rounded-md border px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400"
                                                placeholder="@lang('admin::app.leads.index.kanban.toolbar.filters.from')"
                                                :ref="`${column.index}[from]`"
                                                @change="addFilter(
                                                    $event,
                                                    column,
                                                    { range: { name: 'from' }, quickFilter: { isActive: false } }
                                                )"
                                            />
                                        </x-admin::flat-picker.datetime>

                                        <x-admin::flat-picker.datetime ::allow-input="false">
                                            <input
                                                type="datetime-local"
                                                :name="`${column.index}[to]`"
                                                value=""
                                                class="flex min-h-[39px] w-full rounded-md border px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400"
                                                placeholder="@lang('admin::app.leads.index.kanban.toolbar.filters.to')"
                                                :ref="`${column.index}[to]`"
                                                @change="addFilter(
                                                    $event,
                                                    column,
                                                    { range: { name: 'to' }, quickFilter: { isActive: false } }
                                                )"
                                            />
                                        </x-admin::flat-picker.datetime>
                                    </div>

                                    <!-- Applied Tags -->
                                    <div class="mt-2 mb-4 flex flex-wrap gap-2" v-if="findAppliedColumn(column.index)">
                                        <p class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white">
                                            <span>
                                                @{{ getFormattedDates(findAppliedColumn(column.index)) }}
                                            </span>

                                            <span
                                                class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                @click="removeAppliedColumnValue(column.index)"
                                            >
                                            </span>
                                        </p>
                                    </div>
                                </template>

                                <!-- Basic -->
                                <template v-else>
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <div class="my-4 grid">
                                        <x-admin::flat-picker.datetime ::allow-input="false">
                                            <input
                                                type="datetime-local"
                                                :name="column.index"
                                                value=""
                                                class="flex min-h-[39px] w-full rounded-md border px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400"
                                                :placeholder="column.label"
                                                :ref="column.index"
                                                @change="addFilter($event, column)"
                                            />
                                        </x-admin::flat-picker.datetime>

                                        <div class="mb-4 flex flex-wrap gap-2">
                                            <p
                                                class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                                v-if="findAppliedColumn(column.index)"
                                            >
                                                <span>
                                                    @{{ getFormattedDates(findAppliedColumn(column.index)) }}
                                                </span>

                                                <span
                                                    class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                    @click="removeAppliedColumnValue(column.index)"
                                                >
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Rest -->
                            <div v-else>
                                <!-- Dropdown -->
                                <template v-if="column.filterable_type === 'dropdown'">
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mb-2 mt-1.5">
                                        <x-admin::dropdown>
                                            <x-slot:toggle>
                                                <button
                                                    type="button"
                                                    class="inline-flex w-full cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border bg-white px-2.5 py-1.5 text-center leading-6 text-gray-600 transition-all marker:shadow hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                                >
                                                    <!-- If Allow Multiple Values -->
                                                    <span
                                                        class="text-sm text-gray-400 dark:text-gray-400"
                                                        v-text="'@lang('admin::app.leads.index.kanban.toolbar.filters.select')'"
                                                        v-if="column.allow_multiple_values"
                                                    >
                                                    </span>

                                                    <!-- If Allow Single Value -->
                                                    <span
                                                        class="text-sm text-gray-400 dark:text-gray-400"
                                                        v-text="getColumnFilterableOptions(column).find((option => option.value == getAppliedColumnValues(column.index)))?.label ?? (getAppliedColumnValues(column.index) === 'null' ? 'Is Empty' : '@lang('admin::app.leads.index.kanban.toolbar.filters.select')')"
                                                        v-else
                                                    >
                                                    </span>

                                                    <span class="icon-down-arrow text-2xl"></span>
                                                </button>
                                            </x-slot>

                                            <x-slot:menu>
                                                <x-admin::dropdown.menu.item
                                                    v-for="option in getColumnFilterableOptions(column)"
                                                    v-text="option.label"
                                                    @click="addFilter(option.value, column)"
                                                >
                                                </x-admin::dropdown.menu.item>
                                            </x-slot>
                                        </x-admin::dropdown>
                                    </div>

                                    <div class="mb-4 flex flex-wrap gap-2">
                                        <!-- If Allow Multiple Values -->
                                        <template v-if="column.allow_multiple_values">
                                            <p
                                                class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                                v-for="appliedColumnValue in getAppliedColumnValues(column.index)"
                                            >
                                                <!-- Retrieving the label from the options based on the applied column value. -->
                                                <span v-text="getColumnFilterableOptions(column).find((option => option.value == appliedColumnValue))?.label ?? (appliedColumnValue === 'null' ? 'Is Empty' : appliedColumnValue)"></span>

                                                <span
                                                    class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                    @click="removeAppliedColumnValue(column.index, appliedColumnValue)"
                                                >
                                                </span>
                                            </p>
                                        </template>
                                    </div>
                                </template>

                                <template v-else-if="column.filterable_type === 'searchable_dropdown'">
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-blue-600"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.components.datagrid.filters.custom-filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mb-2 mt-1.5">
                                        <v-kanban-searchable-dropdown
                                            :column="column"
                                            @select-option="addFilter($event.target.value, column);"
                                        >
                                        </v-kanban-searchable-dropdown>
                                    </div>

                                    <div class="mb-4 flex flex-wrap gap-2">
                                        <p
                                            class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                            v-for="appliedColumnValue in getAppliedColumnValues(column.index)"
                                        >
                                            <span v-text="(appliedColumnValue === 'null' || appliedColumnValue?.value === 'null' || appliedColumnValue === null || appliedColumnValue === '') ? 'Is Empty / Unassigned' : ((appliedColumnValue && typeof appliedColumnValue === 'object' && appliedColumnValue.label) ? appliedColumnValue.label : appliedColumnValue)"></span>

                                            <span
                                                class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                @click="removeAppliedColumnValue(column.index, appliedColumnValue)"
                                            >
                                            </span>
                                        </p>
                                    </div>
                                </template>

                                <!-- Basic -->
                                <template v-else>
                                    <div class="flex items-center justify-between">
                                        <p
                                            class="text-xs font-medium text-gray-800 dark:text-white"
                                            v-text="column.label"
                                        >
                                        </p>

                                        <div
                                            class="flex items-center gap-x-1.5"
                                            @click="removeAppliedColumnAllValues(column.index)"
                                        >
                                            <p
                                                class="cursor-pointer text-xs font-medium leading-6 text-brandColor"
                                                v-if="hasAnyAppliedColumnValues(column.index)"
                                            >
                                                @lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')
                                            </p>
                                        </div>
                                    </div>

                                    <div class="mb-2 mt-1.5 flex items-center gap-1.5">
                                        <input
                                            type="text"
                                            class="block w-full rounded-md border bg-white px-2 py-1.5 text-sm leading-6 text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                            :name="column.index"
                                            :placeholder="column.label"
                                            @keyup.enter="addFilter($event, column)"
                                        />

                                        <button
                                            type="button"
                                            class="cursor-pointer whitespace-nowrap rounded-md border border-sky-300 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-700 transition-all hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-300"
                                            @click="addFilter('null', column)"
                                            title="Filter records where this field is empty"
                                        >
                                            Is Empty
                                        </button>
                                    </div>

                                    <div class="mb-4 flex flex-wrap gap-2">
                                        <!-- If Allow Multiple Values -->
                                        <template v-if="column.allow_multiple_values">
                                            <p
                                                class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                                v-for="appliedColumnValue in getAppliedColumnValues(column.index)"
                                            >
                                                <span v-text="appliedColumnValue"></span>

                                                <span
                                                    class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                    @click="removeAppliedColumnValue(column.index, appliedColumnValue)"
                                                >
                                                </span>
                                            </p>
                                        </template>

                                        <!-- If Allow Single Value -->
                                        <template v-else>
                                            <p
                                                class="flex items-center rounded bg-gray-600 px-2 py-1 font-semibold text-white"
                                                v-if="getAppliedColumnValues(column.index) !== ''"
                                            >
                                                <span v-text="getAppliedColumnValues(column.index)"></span>

                                                <span
                                                    class="icon-cross-large cursor-pointer text-lg text-white ltr:ml-1.5 rtl:mr-1.5"
                                                    @click="removeAppliedColumnValue(column.index, getAppliedColumnValues(column.index))"
                                                >
                                                </span>
                                            </p>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {!! view_render_event('admin.leads.index.kanban.filter.drawer.content.after') !!}
            </x-slot:content>

            <!-- Drawer Footer -->
            <x-slot:footer class="!pb-3">
                {!! view_render_event('admin.leads.index.kanban.filter.drawer.footer.before') !!}

                <div class="flex justify-end gap-2 px-2 pt-3">
                    <!-- Apply Filter Button -->
                    <button
                        type="button"
                        class="primary-button"
                        @click="applyFilters"
                    >
                        @lang('admin::app.leads.index.kanban.toolbar.filters.apply-filters')
                    </button>
                </div>

                {!! view_render_event('admin.leads.index.kanban.filter.drawer.footer.after') !!}
            </x-slot>
        </x-admin::drawer>

        {!! view_render_event('admin.leads.index.kanban.filter.drawer.after') !!}
</script>

    <script type="module">
        app.component('v-kanban-filter', {
            template: '#v-kanban-filter-template',

            props: ['isLoading', 'available', 'applied'],

            emits: ['applyFilters'],

            data() {
                return {
                    filters: {
                        columns: [],
                    },
                };
            },

            watch: {
                applied: {
                    deep: true,
                    handler() {
                        this.filters.columns = JSON.parse(JSON.stringify(this.getAppliedColumns()));
                    }
                }
            },

            mounted() {
                this.filters.columns = JSON.parse(JSON.stringify(this.getAppliedColumns()));
            },

            methods: {
                /**
                 * Get applied columns.
                 *
                 * @returns {object}
                 */
                getAppliedColumns() {
                    return this.applied.filters.columns.filter((column) => column.index !== 'all');
                },

                /**
                 * Has any applied column.
                 *
                 * @returns {boolean}
                 */
                hasAnyAppliedColumn() {
                    return this.getAppliedColumns().length > 0;
                },

                /**
                 * Apply all added filters.
                 *
                 * @returns {void}
                 */
                applyFilters() {
                    this.$emit('applyFilters', this.filters);

                    this.$refs.kanbanFilterDrawer.close();
                },

                /**
                 * Add filter.
                 *
                 * @param {Event} $event
                 * @param {object} column
                 * @param {object} additional
                 * @returns {void}
                 */
                addFilter($event, column = null, additional = {}) {
                    let quickFilter = additional?.quickFilter;

                    if (quickFilter?.isActive) {
                        let options = quickFilter.selectedFilter;

                        switch (column.type) {
                            case 'date':
                            case 'datetime':
                                this.applyColumnValues(column, options.name);

                                break;

                            default:
                                break;
                        }
                    } else {
                        /**
                         * Here, either a real event will come or a string value. If a string value is present, then
                         * we create a similar event-like structure to avoid any breakage and make it easy to use.
                         */
                        if ($event?.target?.value === undefined) {
                            $event = {
                                target: {
                                    value: $event,
                                }
                            };
                        }

                        this.applyColumnValues(column, $event.target.value, additional);

                        if (column) {
                            $event.target.value = '';
                        }
                    }
                },

                /**
                 * Apply column values.
                 *
                 * @param {object} column
                 * @param {string} requestedValue
                 * @param {object} additional
                 * @returns {void}
                 */
                applyColumnValues(column, requestedValue, additional = {}) {
                    let appliedColumn = this.findAppliedColumn(column?.index);

                    if (
                        requestedValue === undefined ||
                        requestedValue === '' ||
                        (appliedColumn?.allow_multiple_values && appliedColumn?.value.includes(requestedValue)) ||
                        (! appliedColumn?.allow_multiple_values && appliedColumn?.value === requestedValue)
                    ) {
                        return;
                    }

                    switch (column.type) {
                        case 'date':
                        case 'datetime':
                            let { range } = additional;

                            if (appliedColumn) {
                                if (range) {
                                    let appliedRanges = ['', ''];

                                    if (typeof appliedColumn.value !== 'string') {
                                        appliedRanges = appliedColumn.value[0];
                                    }

                                    if (range.name == 'from') {
                                        appliedRanges[0] = requestedValue;
                                    }

                                    if (range.name == 'to') {
                                        appliedRanges[1] = requestedValue;
                                    }

                                    appliedColumn.value = [appliedRanges];
                                } else {
                                    appliedColumn.value = requestedValue;
                                }
                            } else {
                                if (range) {
                                    let appliedRanges = ['', ''];

                                    if (range.name == 'from') {
                                        appliedRanges[0] = requestedValue;
                                    }

                                    if (range.name == 'to') {
                                        appliedRanges[1] = requestedValue;
                                    }

                                    this.filters.columns.push({
                                        ...column,
                                        value: [appliedRanges]
                                    });
                                } else {
                                    this.filters.columns.push({
                                        ...column,
                                        value: requestedValue
                                    });
                                }
                            }

                            break;

                        default:
                            if (appliedColumn) {
                                if (appliedColumn.allow_multiple_values) {
                                    appliedColumn.value.push(requestedValue);
                                } else {
                                    appliedColumn.value = requestedValue;
                                }
                            } else {
                                this.filters.columns.push({
                                    ...column,
                                    value: column.allow_multiple_values ? [requestedValue] : requestedValue,
                                });
                            }

                            break;
                    }
                },

                /**
                 * Get formatted dates.
                 *
                 * @param {object} appliedColumn
                 * @returns {string}
                 */
                getFormattedDates(appliedColumn)
                {
                    if (! appliedColumn) {
                        return '';
                    }

                    if (typeof appliedColumn.value === 'string') {
                        const availableColumn = this.available.columns.find(column => column.index === appliedColumn.index);

                        if (availableColumn.filterable_type === 'date_range' || availableColumn.filterable_type === 'datetime_range') {
                            const option = availableColumn.filterable_options.find(option => option.name === appliedColumn.value);

                            return option.label;
                        }

                        return appliedColumn.value;
                    }

                    if (! appliedColumn.value.length) {
                        return '';
                    }

                    return appliedColumn.value[0].join(' to ');
                },

                /**
                 * Check if any values are applied for the specified column.
                 *
                 * @param {object} column
                 * @returns {boolean}
                 */
                hasAnyValue(column) {
                    if (column.allow_multiple_values) {
                        return column.value.length > 0;
                    }

                    return column.value !== '';
                },

                /**
                 * Find applied column.
                 *
                 * @param {string} columnIndex
                 * @returns {object}
                 */
                findAppliedColumn(columnIndex) {
                    return this.filters.columns.find(column => column.index === columnIndex);
                },

                /**
                 * Check if any values are applied for the specified column.
                 *
                 * @param {string} columnIndex
                 * @returns {boolean}
                 */
                hasAnyAppliedColumnValues(columnIndex) {
                    let appliedColumn = this.findAppliedColumn(columnIndex);

                    if (! appliedColumn) {
                        return false;
                    }

                    return this.hasAnyValue(appliedColumn);
                },

                /**
                 * Get applied values for the specified column.
                 *
                 * @param {string} columnIndex
                 * @returns {Array}
                 */
                getAppliedColumnValues(columnIndex) {
                    const appliedColumn = this.findAppliedColumn(columnIndex);

                    if (appliedColumn?.allow_multiple_values) {
                        return appliedColumn?.value ?? [];
                    }

                    return appliedColumn?.value ?? '';
                },

                /**
                 * Remove a specific value from the applied values of the specified column.
                 *
                 * @param {string} columnIndex
                 * @param {any} appliedColumnValue
                 * @returns {void}
                 */
                removeAppliedColumnValue(columnIndex, appliedColumnValue) {
                    let appliedColumn = this.findAppliedColumn(columnIndex);

                    if (appliedColumn?.type === 'date' || appliedColumn?.type === 'datetime') {
                        appliedColumn.value = [];
                    } else {
                        if (appliedColumn.allow_multiple_values) {
                            appliedColumn.value = appliedColumn?.value.filter(value => value !== appliedColumnValue);
                        } else {
                            appliedColumn.value = '';
                        }
                    }

                    /**
                     * Clean up is done here. If there are no applied values present, there is no point in including the applied column as well.
                     */
                    if (! appliedColumn.value.length) {
                        this.filters.columns = this.filters.columns.filter(column => column.index !== columnIndex);
                    }
                },

                /**
                 * Remove all values from the applied values of the specified column.
                 *
                 * @param {string} columnIndex
                 * @returns {void}
                 */
                removeAppliedColumnAllValues(columnIndex) {
                    this.filters.columns = this.filters.columns.filter(column => column.index !== columnIndex);
                },

                /**
                 * Clear all applied filters and re-apply immediately.
                 */
                clearAllAndApply() {
                    this.filters.columns = [];

                    this.$emit('applyFilters', {
                        columns: []
                    });

                    if (this.$refs.kanbanFilterDrawer) {
                        this.$refs.kanbanFilterDrawer.close();
                    }
                },

                /**
                 * Remove all filters from draft state in the drawer.
                 */
                removeAllFilters() {
                    this.filters.columns = [];
                },

                /**
                 * Remove a single filter column and immediately re-apply.
                 */
                removeSingleAppliedFilter(col) {
                    this.filters.columns = this.filters.columns.filter(c => c.index !== col.index);

                    this.$emit('applyFilters', {
                        columns: this.filters.columns
                    });
                },

                /**
                 * Get formatted display value for active filter chips.
                 */
                getFormattedDisplayValue(column) {
                    if (! column) {
                        return '';
                    }

                    if (column.type === 'date' || column.type === 'datetime') {
                        const dateStr = this.getFormattedDates(column);
                        if (dateStr) {
                            return dateStr;
                        }
                    }

                    const availableColumn = this.available?.columns?.find(c => c.index === column.index);

                    if (availableColumn?.filterable_options?.length) {
                        if (Array.isArray(column.value)) {
                            const labels = column.value.map(val => {
                                if (val && typeof val === 'object' && val.label) {
                                    return val.label;
                                }
                                const opt = availableColumn.filterable_options.find(o => o.value == val || o.id == val || o.label == val);
                                return opt ? opt.label : val;
                            });
                            return labels.join(', ');
                        } else {
                            if (column.value && typeof column.value === 'object' && column.value.label) {
                                return column.value.label;
                            }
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
                 * Get filtered options for a dropdown column, prepending 'Is Empty' option.
                 */
                getColumnFilterableOptions(column) {
                    if (! column?.filterable_options?.length) {
                        return [{ label: 'Is Empty', value: 'null' }];
                    }

                    let options = [...column.filterable_options];

                    if (column.index === 'stage' || column.index === 'lead_pipeline_stage_id') {
                        const pipelineVal = this.getAppliedColumnValues('pipeline_name') || this.getAppliedColumnValues('lead_pipeline_id');
                        const hasPipeline = pipelineVal && (Array.isArray(pipelineVal) ? pipelineVal.length > 0 : pipelineVal !== '');

                        if (hasPipeline) {
                            const pipelineIds = Array.isArray(pipelineVal)
                                ? pipelineVal.map(String)
                                : [String(pipelineVal)];

                            options = options
                                .filter(opt => ! opt.pipeline_id || pipelineIds.includes(String(opt.pipeline_id)))
                                .map(opt => ({
                                    ...opt,
                                    label: opt.clean_name || opt.label.replace(/\s*\([^)]*\)$/, ''),
                                }));
                        }
                    }

                    // Prepend "Is Empty" option if not already present
                    const hasEmptyOpt = options.some(opt => opt.value === 'null' || opt.value === '' || opt.label?.toLowerCase() === 'is empty');
                    if (! hasEmptyOpt) {
                        options.unshift({
                            label: 'Is Empty',
                            value: 'null',
                        });
                    }

                    return options;
                },
            },
        });
    </script>

    <script
        type="text/x-template"
        id="v-kanban-searchable-dropdown-template"
    >
        <x-admin::dropdown ::close-on-click="false" ref="searchDropdown">
            <!-- Dropdown Toggler -->
            <x-slot:toggle>
                <button
                    type="button"
                    class="inline-flex h-[38px] w-full cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border bg-white px-2.5 py-1.5 text-center leading-6 text-gray-600 transition-all marker:shadow hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                >
                    <span
                        class="text-sm text-gray-400 dark:text-gray-400"
                        v-text="'@lang('admin::app.components.datagrid.filters.select')'"
                    >
                    </span>

                    <span class="icon-down-arrow text-2xl"></span>
                </button>
            </x-slot>

            <!-- Dropdown Content -->
            <x-slot:menu>
                <div class="relative">
                    <div class="relative rounded">
                        <ul class="list-reset">
                            <li class="p-2">
                                <input
                                    class="block w-full rounded-md border bg-white px-2 py-1.5 text-sm leading-6 text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                    @keyup="lookUp($event)"
                                >
                            </li>

                            <ul class="p-2">
                                <li
                                    class="cursor-pointer rounded p-2 text-sm font-semibold text-brandColor hover:bg-sky-50 dark:hover:bg-gray-800 border-b border-gray-100 dark:border-gray-800 mb-1"
                                    @click="selectOption({ label: 'Is Empty / Unassigned', value: 'null' })"
                                >
                                    Is Empty / Unassigned
                                </li>

                                <li v-if="!isMinimumCharacters && !searchedOptions.length">
                                    <p
                                        class="block p-2 text-xs text-gray-500 dark:text-gray-400"
                                        v-text="'@lang('admin::app.components.datagrid.filters.dropdown.searchable.at-least-two-chars')'"
                                    >
                                    </p>
                                </li>

                                <li v-else-if="!searchedOptions.length && isMinimumCharacters">
                                    <p
                                        class="block p-2 text-gray-600 dark:text-gray-300"
                                        v-text="'@lang('admin::app.components.datagrid.filters.dropdown.searchable.no-results')'"
                                    >
                                    </p>
                                </li>

                                <li
                                    v-for="option in searchedOptions"
                                    v-else
                                >
                                    <p
                                        class="cursor-pointer p-2 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-950"
                                        v-text="option.label"
                                        @click="selectOption(option)"
                                    >
                                    </p>
                                </li>
                            </ul>
                        </ul>
                    </div>
                </div>
            </x-slot>
        </x-admin::dropdown>
    </script>

    <script type="module">
        app.component('v-kanban-searchable-dropdown', {
            template: '#v-kanban-searchable-dropdown-template',

            props: ['column'],

            data() {
                return {
                    isMinimumCharacters: false,

                    searchedOptions: [],
                };
            },

            methods: {
                lookUp($event) {
                    let params = {
                        column: this.column.index,
                        search: $event.target.value,
                    };

                    if (! (params['search'].length > 1)) {
                        this.searchedOptions = [];

                        this.isMinimumCharacters = false;

                        return;
                    }

                    this.$axios
                        .get('{{ route('admin.leads.kanban.look_up') }}', {
                            params
                        })
                        .then(({
                            data
                        }) => {
                            this.isMinimumCharacters = true;

                            this.searchedOptions = data;
                        });
                },

                selectOption(option) {
                    this.searchedOptions = [];

                    if (this.$refs.searchDropdown) {
                        this.$refs.searchDropdown.isActive = false;
                    }

                    this.$emit('select-option', {
                        target: {
                            value: option,
                        }
                    });
                },
            }
        });
    </script>
@endpushOnce
