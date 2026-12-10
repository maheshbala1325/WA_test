{!! view_render_event('admin.leads.index.kanban.toolbar.before') !!}

<div class="flex flex-col gap-2">
    <!-- Top Row: Search + Filter on Left, View Switcher on Right (Fixed Alignment) -->
    <div class="flex items-center justify-between gap-2 max-md:flex-wrap">
        <div class="flex items-center gap-x-1.5 max-md:w-full max-md:justify-between">
            {!! view_render_event('admin.leads.index.kanban.toolbar.search.before') !!}

            <!-- Search Panel -->
            @include('admin::leads.index.kanban.search')

            {!! view_render_event('admin.leads.index.kanban.toolbar.search.after') !!}

            {!! view_render_event('admin.leads.index.kanban.toolbar.filter.before') !!}

            <!-- Filter -->
            @include('admin::leads.index.kanban.filter')

            {!! view_render_event('admin.leads.index.kanban.toolbar.filter.after') !!}

            <!-- Quick Scope Selector: My Leads vs Branch Leads -->
            @include('admin::leads.index.scope-switcher', ['isKanbanContext' => true])

            <div class="z-10 hidden w-full divide-y divide-gray-100 rounded bg-white shadow dark:bg-gray-900"></div>
        </div>

        {!! view_render_event('admin.leads.index.kanban.toolbar.switcher.before') !!}

        <!-- View Switcher -->
        @include('admin::leads.index.view-switcher')

        {!! view_render_event('admin.leads.index.kanban.toolbar.switcher.after') !!}
    </div>

    <!-- Dedicated Active Filter Sub-Bar (Row 2: Only visible when filters > 0) -->
    <div
        v-if="hasAnyAppliedFilters()"
        class="flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 bg-white px-3.5 py-2 shadow-2xs dark:border-gray-800 dark:bg-gray-900"
    >
        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">@lang('admin::app.leads.index.kanban.toolbar.filters.filters'):</span>

        <div class="flex flex-wrap items-center gap-1.5">
            <span
                v-for="col in getAppliedFilterColumns()"
                :key="col.index"
                class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-800 shadow-2xs dark:border-sky-800/80 dark:bg-sky-950/60 dark:text-sky-300"
            >
                <span class="font-bold text-sky-900 dark:text-white">@{{ col.label || col.index }}:</span>
                <span class="max-w-[200px] truncate text-sky-700 dark:text-sky-300">@{{ getFormattedFilterDisplayValue(col) }}</span>
                <button
                    type="button"
                    @click.stop="removeSingleAppliedFilter(col)"
                    class="ml-0.5 inline-flex h-3.5 w-3.5 cursor-pointer items-center justify-center rounded-full text-[11px] font-bold text-sky-600 hover:bg-sky-200 hover:text-sky-900 dark:text-sky-300 dark:hover:bg-sky-800"
                    title="Remove this filter"
                >
                    ✕
                </button>
            </span>
        </div>

        <button
            type="button"
            @click="clearAllAppliedFilters"
            class="inline-flex cursor-pointer items-center gap-1 rounded px-2 py-0.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:underline dark:text-rose-400 dark:hover:bg-rose-950/40 ltr:ml-1 rtl:mr-1"
        >
            <span>✕</span>
            <span>@lang('admin::app.leads.index.kanban.toolbar.filters.clear-all')</span>
        </button>
    </div>
</div>

{!! view_render_event('admin.leads.index.kanban.toolbar.after') !!}
