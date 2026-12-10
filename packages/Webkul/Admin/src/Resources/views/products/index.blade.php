<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('products', 'admin::app.products.index.title') }}
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <!-- Breadcrumbs -->
                <x-admin::breadcrumbs name="products" />

                <div class="text-xl font-bold dark:text-white">
                    {{ menu()->getLabel('products', 'admin::app.products.index.title') }}
                </div>
            </div>

            <div class="flex items-center gap-x-2.5">
                <!-- Export Modal -->
                <x-admin::datagrid.export :src="route('admin.products.index')" />
            </div>
        </div>

        {!! view_render_event('admin.products.index.datagrid.before') !!}

        <v-schemes>
            <!-- Datagrid shimmer -->
            <x-admin::shimmer.datagrid :is-multi-row="true"/>
        </v-schemes>

        {!! view_render_event('admin.products.index.datagrid.after') !!}
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-schemes-template"
        >
            <x-admin::datagrid
                src="{{ route('admin.products.index') }}"
                :isMultiRow="true"
                ref="datagrid"
            >
                <template #header="{
                    isLoading,
                    available,
                    applied,
                    sort
                }">
                    <template v-if="isLoading">
                        <x-admin::shimmer.datagrid.table.head :isMultiRow="true" />
                    </template>

                    <template v-else>
                        <div 
                            class="row items-center border-b px-4 py-2.5 text-xs font-bold text-gray-600 dark:border-gray-800 dark:text-gray-300 max-lg:hidden"
                            style="display: grid; grid-template-columns: 1.5fr 1.3fr 1.1fr 1fr 1.1fr 1fr 1fr 1fr 50px; gap: 14px; align-items: center;"
                        >
                            <!-- Column 1: Scheme Name -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'name' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'name') || { index: 'name', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Scheme Name</p>
                                    <svg v-if="applied.sort.column === 'name' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'name' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 2: Partner Name -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'partner_name' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'partner_name') || { index: 'partner_name', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Partner Name</p>
                                    <svg v-if="applied.sort.column === 'partner_name' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'partner_name' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 3: Chit Value -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'chit_value' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'chit_value') || { index: 'chit_value', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Chit Value</p>
                                    <svg v-if="applied.sort.column === 'chit_value' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'chit_value' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 4: Chit Type -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'chit_type' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'chit_type') || { index: 'chit_type', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Chit Type</p>
                                    <svg v-if="applied.sort.column === 'chit_type' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'chit_type' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 5: Auction Method -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'auction_method' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'auction_method') || { index: 'auction_method', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Auction Method</p>
                                    <svg v-if="applied.sort.column === 'auction_method' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'auction_method' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 6: Start Date -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'start_date' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'start_date') || { index: 'start_date', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Start Date</p>
                                    <svg v-if="applied.sort.column === 'start_date' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'start_date' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 7: Max Ceiling (%) -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'max_ceiling_value' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'max_ceiling_value') || { index: 'max_ceiling_value', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Max Ceiling (%)</p>
                                    <svg v-if="applied.sort.column === 'max_ceiling_value' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'max_ceiling_value' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 8: Min Ceiling (%) -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'min_ceiling_value' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'min_ceiling_value') || { index: 'min_ceiling_value', sortable: true })"
                                >
                                    <p class="text-sm font-semibold">Min Ceiling (%)</p>
                                    <svg v-if="applied.sort.column === 'min_ceiling_value' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'min_ceiling_value' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 9: Action -->
                            <div class="flex min-w-0 select-none items-center justify-end">
                                <span class="text-xs font-semibold text-gray-500">Action</span>
                            </div>
                        </div>

                        <!-- Mobile Sort/Filter Header -->
                        <div class="hidden border-b bg-gray-50 px-4 py-3 text-black dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 max-lg:block">
                            <div class="flex items-center justify-between">
                                <div v-if="available.columns.some(column => column.sortable)">
                                    <x-admin::dropdown position="bottom-{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'left' : 'right' }}">
                                        <x-slot:toggle>
                                            <div class="flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    class="inline-flex w-full max-w-max cursor-pointer appearance-none items-center justify-between gap-x-2 rounded-md border bg-white px-2.5 py-1.5 text-center leading-6 text-gray-600 transition-all marker:shadow hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                                >
                                                    <span>Sort</span>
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
                </template>

                <template #body="{
                    isLoading,
                    available
                }">
                    <template v-if="isLoading">
                        <x-admin::shimmer.datagrid.table.body :isMultiRow="true" />
                    </template>

                    <template v-else>
                        <div
                            class="row items-center border-b px-4 py-3 text-sm transition-all hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-950 max-lg:hidden"
                            style="display: grid; grid-template-columns: 1.5fr 1.3fr 1.1fr 1fr 1.1fr 1fr 1fr 1fr 50px; gap: 14px; align-items: center;"
                            v-for="record in available.records"
                        >
                            <!-- Scheme Name -->
                            <div class="min-w-0 font-semibold truncate">
                                <span v-html="record.name || '-'"></span>
                            </div>

                            <!-- Partner Name -->
                            <div class="min-w-0 text-gray-600 dark:text-gray-300 truncate">
                                @{{ record.partner_name || '-' }}
                            </div>

                            <!-- Chit Value -->
                            <div class="min-w-0 font-bold font-mono text-emerald-700 dark:text-emerald-400 truncate">
                                <span v-html="record.chit_value || '-'"></span>
                            </div>

                            <!-- Chit Type -->
                            <div class="min-w-0 text-gray-600 dark:text-gray-300 truncate">
                                @{{ record.chit_type || '-' }}
                            </div>

                            <!-- Auction Method -->
                            <div class="min-w-0 text-gray-600 dark:text-gray-300 truncate">
                                @{{ record.auction_method || '-' }}
                            </div>

                            <!-- Start Date -->
                            <div class="min-w-0 text-gray-600 dark:text-gray-300 truncate">
                                <span v-html="record.start_date || '-'"></span>
                            </div>

                            <!-- Max Ceiling Value -->
                            <div class="min-w-0 font-mono text-gray-700 dark:text-gray-300 truncate">
                                <span v-html="record.max_ceiling_value || '-'"></span>
                            </div>

                            <!-- Min Ceiling Value -->
                            <div class="min-w-0 font-mono text-gray-700 dark:text-gray-300 truncate">
                                <span v-html="record.min_ceiling_value || '-'"></span>
                            </div>

                            <!-- Action View Button -->
                            <div class="flex items-center justify-end">
                                <a
                                    v-if="record.actions && record.actions.length"
                                    :href="record.actions[0].url"
                                    class="flex h-8 w-8 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-brandColor dark:hover:bg-gray-800 dark:hover:text-white transition-colors"
                                    :title="record.actions[0].title || 'View Scheme Details'"
                                >
                                    <i :class="record.actions[0].icon + ' text-xl'"></i>
                                </a>
                                <a
                                    v-else
                                    :href="`{{ url('admin/products/view') }}/${record.id}`"
                                    class="flex h-8 w-8 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-brandColor dark:hover:bg-gray-800 dark:hover:text-white transition-colors"
                                    title="View Scheme Details"
                                >
                                    <i class="icon-eye text-xl"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Mobile Card View -->
                        <div
                            class="hidden border-b px-4 py-4 text-black dark:border-gray-800 dark:text-gray-300 max-lg:block"
                            v-for="record in available.records"
                        >
                            <div class="grid gap-2">
                                <template v-for="column in available.columns">
                                    <div class="flex flex-wrap items-baseline gap-x-2">
                                        <span class="text-slate-600 dark:text-gray-400 font-semibold text-xs" v-html="column.label + ':'"></span>
                                        <span class="break-words font-medium text-slate-900 dark:text-white" v-html="record[column.index]"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </template>
            </x-admin::datagrid>
        </script>

    <script type="module">
        app.component('v-schemes', {
            template: '#v-schemes-template',

            data() {
                return {
                    isLoading: false,
                    response: null,
                    error: null,
                };
            },

            mounted() {
                this.fetchActiveSchemes();
            },

            methods: {
                fetchActiveSchemes() {
                    this.isLoading = true;

                    this.$axios.post("{{ route('admin.products.active_schemes') }}")
                    .then(response => {
                        this.isLoading = false;
                        this.response = response.data;

                        if (this.$refs.datagrid) {
                            this.$refs.datagrid.get();
                        }
                    })
                    .catch(error => {
                        this.isLoading = false;
                        this.error = error?.response?.data || error;
                    });
                }
            }
        });
    </script>
    @endPushOnce
</x-admin::layouts>
