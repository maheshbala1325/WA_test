<template v-if="isLoading">
    <x-admin::shimmer.datagrid.toolbar />
</template>

<template v-else>
    <div class="rounded-t-lg border border-b-0 border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
        <!-- Primary Controls Row (Fixed Height, No Wrapping) -->
        <div class="flex items-center justify-between gap-4 p-4 max-md:flex-wrap">
            <!-- Left Toolbar -->
            <div class="toolbarLeft flex items-center gap-x-1">
                {{ $toolbarLeftBefore }}
                
                <!-- Mass Actions Panel -->
                <transition-group
                    tag='div'
                    name="flash-group"
                    enter-from-class="ltr:translate-y-full rtl:-translate-y-full"
                    enter-active-class="transform transition duration-300 ease-[cubic-bezier(.4,0,.2,1)]"
                    enter-to-class="ltr:translate-y-0 rtl:-translate-y-0"
                    leave-from-class="ltr:translate-y-0 rtl:-translate-y-0"
                    leave-active-class="transform transition duration-300 ease-[cubic-bezier(.4,0,.2,1)]"
                    leave-to-class="ltr:translate-y-full rtl:-translate-y-full"
                    class='fixed bottom-10 left-1/2 z-[50] grid -translate-x-1/2 justify-items-end gap-2.5 [body.modal-open_&]:hidden'
                >
                    <div v-if="applied.massActions.indices.length">
                        <x-admin::datagrid.toolbar.mass-action>
                            <template #mass-action="{
                                available,
                                applied,
                                massActions,
                                validateMassAction,
                                performMassAction
                            }">
                                <slot
                                    name="mass-action"
                                    :available="available"
                                    :applied="applied"
                                    :mass-actions="massActions"
                                    :validate-mass-action="validateMassAction"
                                    :perform-mass-action="performMassAction"
                                >
                                </slot>
                            </template>
                        </x-admin::datagrid.toolbar.mass-action>
                    </div>
                </transition-group>

                <!-- Search Panel -->
                <x-admin::datagrid.toolbar.search>
                    <template #search="{
                        available,
                        applied,
                        search,
                        getSearchedValues,
                    }">
                        <slot
                            name="search"
                            :available="available"
                            :applied="applied"
                            :search="search"
                            :get-searched-values="getSearchedValues"
                        >
                        </slot>
                    </template>
                </x-admin::datagrid.toolbar.search>

                {{ $toolbarLeftAfter }}
            </div>

            <!-- Right Toolbar -->
            <div class="toolbarRight flex items-center gap-x-4">
                {{ $toolbarRightBefore }}
                
                <!-- Pagination Panel -->
                <x-admin::datagrid.toolbar.pagination>
                    <template #pagination="{
                        available,
                        applied,
                        changePage,
                        changePerPageOption
                    }">
                        <slot
                            name="pagination"
                            :available="available"
                            :applied="applied"
                            :change-page="changePage"
                            :change-per-page-option="changePerPageOption"
                        >
                        </slot>
                    </template>
                </x-admin::datagrid.toolbar.pagination>

                {{ $toolbarRightAfter }}
            </div>
        </div>

        <!-- Dedicated Active Filter Sub-Bar (Row 2: Only visible when filters > 0) -->
        <div
            v-if="hasAnyAppliedFilters()"
            class="flex flex-wrap items-center gap-2 border-t border-gray-200 bg-gray-50/75 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/40"
        >
            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">@lang('admin::app.components.datagrid.filters.title'):</span>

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
                class="inline-flex cursor-pointer items-center gap-1 rounded px-2 py-0.5 text-xs font-semibold text-rose-600 hover:bg-rose-100/60 hover:underline dark:text-rose-400 dark:hover:bg-rose-950/40 ltr:ml-1 rtl:mr-1"
            >
                <span>✕</span>
                <span>@lang('admin::app.components.datagrid.filters.custom-filters.clear-all')</span>
            </button>
        </div>
    </div>
</template>
