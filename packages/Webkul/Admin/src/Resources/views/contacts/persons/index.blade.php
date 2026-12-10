<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('contacts.persons', 'admin::app.contacts.persons.index.title') }}
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <x-admin::breadcrumbs name="contacts.persons" />

                <div class="text-xl font-bold dark:text-white">
                    {{ menu()->getLabel('contacts.persons', 'admin::app.contacts.persons.index.title') }}
                </div>
            </div>

            <div class="flex items-center gap-x-2.5">
                <!-- Release Pool Modal Trigger -->
                @if (bouncer()->hasPermission('contacts.persons.edit') || bouncer()->hasPermission('leads.create'))
                    <button
                        type="button"
                        class="secondary-button inline-flex items-center gap-1.5"
                        @click="$emitter.emit('open-contact-pool-modal')"
                    >
                        <span class="icon-leads text-lg text-brandColor"></span>
                        Lead Creation
                    </button>
                @endif

                <!-- Export Modal -->
                <x-admin::datagrid.export
                    :src="route('admin.contacts.persons.index')"
                    :google-contacts-src="bouncer()->hasPermission('contacts.persons.export_google') ? route('admin.contacts.persons.google_export.store') : null"
                />

                <!-- Excel / CSV Import Modal -->
                @if (bouncer()->hasPermission('contacts.persons.create'))
                    @include('admin::contacts.persons.index.import-excel')
                @endif

                <!-- Create button for person -->
                <div class="flex items-center gap-x-2.5">
                    {!! view_render_event('admin.persons.index.create_button.before') !!}

                    @if (bouncer()->hasPermission('contacts.persons.create'))
                        <a
                            href="{{ route('admin.contacts.persons.create') }}"
                            class="primary-button"
                        >
                            @lang('admin::app.contacts.persons.index.create-btn')
                        </a>
                    @endif

                    {!! view_render_event('admin.persons.index.create_button.after') !!}
                </div>
            </div>
        </div>

        {!! view_render_event('admin.persons.index.datagrid.before') !!}

        <v-persons>
            <!-- Datagrid shimmer -->
            <x-admin::shimmer.datagrid :is-multi-row="true"/>
        </v-persons>

        @include('admin::contacts.persons.pool-modal')
        @include('admin::contacts.persons.push-pipeline-modal')

        {!! view_render_event('admin.persons.index.datagrid.after') !!}
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-persons-template"
        >
            <x-admin::datagrid
                src="{{ route('admin.contacts.persons.index') }}"
                :isMultiRow="true"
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
                        <x-admin::shimmer.datagrid.table.head :isMultiRow="true" />
                    </template>

                    <template v-else>
                        <div 
                            class="row items-center border-b px-4 py-2.5 dark:border-gray-800 max-lg:hidden"
                            style="display: grid; grid-template-columns: 125px 1.3fr 1.1fr 1.3fr 1.2fr 1fr 1.2fr 180px 90px; gap: 14px; align-items: center; min-width: 1280px;"
                        >
                            <!-- Column 1: Mass Select & ID -->
                            <div class="flex min-w-0 select-none items-center gap-2.5">
                                <label
                                    class="flex w-max cursor-pointer select-none items-center gap-1"
                                    for="mass_action_select_all_records"
                                >
                                    <input
                                        type="checkbox"
                                        name="mass_action_select_all_records"
                                        id="mass_action_select_all_records"
                                        class="peer hidden"
                                        :checked="['all', 'partial'].includes(applied.massActions.meta.mode)"
                                        @change="selectAll"
                                    >

                                    <span
                                        class="icon-checkbox-outline cursor-pointer rounded-md text-2xl text-gray-600 dark:text-gray-300"
                                        :class="[
                                            applied.massActions.meta.mode === 'all' ? 'peer-checked:icon-checkbox-select peer-checked:text-brandColor' : (
                                                applied.massActions.meta.mode === 'partial' ? 'peer-checked:icon-checkbox-multiple peer-checked:text-brandColor' : ''
                                            ),
                                        ]"
                                    >
                                    </span>
                                </label>

                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="['contact_code', 'id'].includes(applied.sort.column) && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'contact_code') || available.columns.find(c => c.index === 'id') || { index: 'contact_code', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">ID</p>
                                    <svg v-if="['contact_code', 'id'].includes(applied.sort.column) && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="['contact_code', 'id'].includes(applied.sort.column) && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 2: Name -->
                            <div class="flex min-w-0 select-none items-center gap-2">
                                <div class="w-9 shrink-0"></div>

                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'person_name' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'person_name') || { index: 'person_name', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Name</p>
                                    <svg v-if="applied.sort.column === 'person_name' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'person_name' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 3: Emails -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'emails' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'emails') || { index: 'emails', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Emails</p>
                                    <svg v-if="applied.sort.column === 'emails' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'emails' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 4: Contact Numbers -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'contact_numbers' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'contact_numbers') || { index: 'contact_numbers', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Contact Numbers</p>
                                    <svg v-if="applied.sort.column === 'contact_numbers' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'contact_numbers' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 5: Organization Name -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'organization' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'organization') || { index: 'organization', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Organization Name</p>
                                    <svg v-if="applied.sort.column === 'organization' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'organization' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 6: Active Pipelines -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'active_pipelines' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'active_pipelines') || { index: 'active_pipelines', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Pipelines</p>
                                    <svg v-if="applied.sort.column === 'active_pipelines' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'active_pipelines' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 7: Auura Agent -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'assigned_partner' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'assigned_partner') || { index: 'assigned_partner', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Auura Agent</p>
                                    <svg v-if="applied.sort.column === 'assigned_partner' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'assigned_partner' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 8: Assigned At -->
                            <div class="flex min-w-0 select-none items-center">
                                <div 
                                    class="flex items-center gap-1.5 cursor-pointer select-none transition-all"
                                    :class="applied.sort.column === 'assigned_at' && applied.sort.order ? 'rounded-md border border-brandColor/50 bg-brandColor/5 px-2 py-0.5 text-brandColor dark:border-brandColor/60 dark:bg-brandColor/10 dark:text-brandColor' : 'text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-white'"
                                    @click="sort(available.columns.find(c => c.index === 'assigned_at') || { index: 'assigned_at', sortable: true })"
                                >
                                    <p class="text-sm font-semibold whitespace-nowrap">Assigned At</p>
                                    <svg v-if="applied.sort.column === 'assigned_at' && applied.sort.order === 'asc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    <svg v-else-if="applied.sort.column === 'assigned_at' && applied.sort.order === 'desc'" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0 text-gray-400 opacity-60 hover:opacity-100 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" /></svg>
                                </div>
                            </div>

                            <!-- Column 9: Actions Header Spacer -->
                            <div></div>
                        </div>

                        <!-- Mobile Sort/Filter Header -->
                        <div class="hidden border-b bg-gray-50 px-4 py-3 text-black dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 max-lg:block">
                            <div class="flex items-center justify-between">
                                <!-- Mass Actions for Mobile -->
                                <div v-if="available.massActions.length">
                                    <label
                                        class="flex w-max cursor-pointer select-none items-center gap-1"
                                        for="mass_action_select_all_records"
                                    >
                                        <input
                                            type="checkbox"
                                            name="mass_action_select_all_records"
                                            id="mass_action_select_all_records"
                                            class="peer hidden"
                                            :checked="['all', 'partial'].includes(applied.massActions.meta.mode)"
                                            @change="selectAll"
                                        >

                                        <span
                                            class="icon-checkbox-outline cursor-pointer rounded-md text-2xl text-gray-600 dark:text-gray-300"
                                            :class="[
                                                applied.massActions.meta.mode === 'all' ? 'peer-checked:icon-checkbox-select peer-checked:text-brandColor' : (
                                                    applied.massActions.meta.mode === 'partial' ? 'peer-checked:icon-checkbox-multiple peer-checked:text-brandColor' : ''
                                                ),
                                            ]"
                                        >
                                        </span>
                                    </label>
                                </div>
                                
                                <!-- Mobile Sort Dropdown -->
                                <div v-if="available.columns.some(column => column.sortable)">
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
                </template>

                <template #body="{
                    isLoading,
                    available,
                    applied,
                    selectAll,
                    sort,
                    performAction
                }">
                    <template v-if="isLoading">
                        <x-admin::shimmer.datagrid.table.body :isMultiRow="true" />
                    </template>

                    <template v-else>
                        <div
                            class="row items-center border-b px-4 py-3 transition-all hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-950 max-lg:hidden"
                            style="display: grid; grid-template-columns: 125px 1.3fr 1.1fr 1.3fr 1.2fr 1fr 1.2fr 180px 90px; gap: 14px; align-items: center; min-width: 1280px;"
                            v-for="record in available.records"
                        >
                            <!-- Mass Action and Person ID -->
                            <div class="flex min-w-0 items-center gap-2.5">
                                <input
                                    type="checkbox"
                                    :name="`mass_action_select_record_${record.id}`"
                                    :id="`mass_action_select_record_${record.id}`"
                                    :value="record.id"
                                    class="peer hidden"
                                    v-model="applied.massActions.indices"
                                >

                                <label
                                    class="icon-checkbox-outline peer-checked:icon-checkbox-select cursor-pointer rounded-md text-2xl text-gray-600 peer-checked:text-brandColor dark:text-gray-300"
                                    :for="`mass_action_select_record_${record.id}`"
                                ></label>

                                <div class="flex flex-col gap-0.5 dark:text-gray-300 font-mono font-bold text-xs tracking-tight text-gray-800 dark:text-gray-100">
                                    @{{ record.contact_code || '-' }}
                                </div>
                            </div>

                            <!-- Name -->
                            <div class="flex min-w-0 items-center gap-2 dark:text-gray-300">
                                <x-admin::avatar ::name="record.person_name" />

                                <span class="truncate font-medium text-gray-800 dark:text-gray-200">
                                    @{{ record.person_name || '-' }}
                                </span>
                            </div>

                            <!-- Emails -->
                            <p class="truncate text-gray-600 dark:text-gray-300 text-sm">
                                @{{ record.emails || '-' }}
                            </p>

                            <!-- Contact Numbers -->
                            <p class="truncate text-gray-600 dark:text-gray-300 text-sm font-mono">
                                @{{ record.contact_numbers || '-' }}
                            </p>

                            <!-- Organization -->
                            <p class="truncate text-gray-600 dark:text-gray-300 text-sm">
                                @{{ record.organization || '-' }}
                            </p>

                            <!-- Active Pipelines -->
                            <div class="truncate text-sm">
                                <div v-html="record.active_pipelines"></div>
                            </div>

                            <!-- Auura Agent -->
                            <div class="truncate text-sm">
                                <span v-if="record.assigned_partner && !record.assigned_partner.includes('<span') && record.assigned_partner !== 'Unassigned'" class="inline-flex items-center gap-1.5 font-medium text-gray-800 dark:text-gray-200">
                                    <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                                    @{{ record.assigned_partner }}
                                </span>
                                <span v-else class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                    Unassigned
                                </span>
                            </div>

                            <!-- Assigned At -->
                            <p class="whitespace-nowrap text-xs text-gray-600 dark:text-gray-300 font-mono">
                                @{{ record.assigned_at || '--' }}
                            </p>

                            <!-- Actions -->
                            <div class="flex min-w-0 items-center justify-end gap-x-2">
                                <div class="flex items-center gap-1">
                                    <span
                                        class="cursor-pointer rounded-md p-1.5 text-xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                        :class="action.icon"
                                        v-text="! action.icon ? action.title : ''"
                                        v-for="action in record.actions"
                                        @click="handleRowAction(action, record, performAction)"
                                    ></span>
                                </div>
                            </div>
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
                                            @click="handleRowAction(action, record, performAction)"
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
                </template>
            </x-admin::datagrid>

            <!-- Cascade Delete Confirmation Modal -->
            <x-admin::modal ref="cascadeDeleteModal" size="medium">
                <x-slot:header>
                    <div class="flex items-center gap-2">
                        <span class="icon-warning text-2xl text-rose-600"></span>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            @lang('admin::app.contacts.persons.index.cascade-delete-title')
                        </h3>
                    </div>
                </x-slot>

                <x-slot:content>
                    <div class="flex flex-col gap-3">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                            <p class="font-semibold text-sm">
                                @{{ "@lang('admin::app.contacts.persons.index.cascade-delete-warning', ['count' => 'replaceCount'])".replace('replaceCount', selectedPersonLeadsCount) }}
                            </p>
                            <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">
                                Contact: <strong>@{{ selectedPerson ? selectedPerson.name : '' }}</strong> (@{{ selectedPerson ? (selectedPerson.contact_code || 'ID: ' + selectedPerson.id) : '' }})
                            </p>
                        </div>

                        <!-- Leads List -->
                        <div class="flex flex-col gap-2 max-h-[320px] overflow-y-auto pr-1">
                            <div
                                v-for="lead in selectedPersonLeads"
                                :key="lead.id"
                                class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2.5 dark:border-gray-800 dark:bg-gray-900"
                            >
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="font-semibold text-xs text-gray-900 dark:text-white truncate">
                                        @{{ lead.title }}
                                    </span>
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                        @{{ lead.pipeline.name }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300': lead.stage.code === 'won',
                                            'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300': lead.stage.code === 'lost',
                                            'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300': !['won', 'lost'].includes(lead.stage.code)
                                        }"
                                    >
                                        @{{ lead.stage.name }}
                                    </span>
                                    <span class="text-xs font-bold font-mono text-gray-700 dark:text-gray-300">
                                        @{{ lead.formatted_lead_value }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Admin Only Warning if not authorized -->
                        <div v-if="! canCascadeDelete" class="rounded-lg bg-rose-50 p-3 text-xs text-rose-800 dark:bg-rose-950/50 dark:text-rose-300 font-semibold">
                            @lang('admin::app.contacts.persons.index.admin-only-warning')
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.cascadeDeleteModal.close()"
                            :disabled="isDeleting"
                        >
                            Cancel
                        </button>

                        <button
                            v-if="canCascadeDelete"
                            type="button"
                            class="primary-button !bg-rose-600 hover:!bg-rose-700 dark:!bg-rose-600 inline-flex items-center gap-1.5"
                            @click="confirmCascadeDelete"
                            :disabled="isDeleting"
                        >
                            <span v-if="isDeleting">Deleting...</span>
                            <span v-else>@lang('admin::app.contacts.persons.index.delete-with-leads-btn')</span>
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </script>

        <script type="module">
            app.component('v-persons', {
                template: '#v-persons-template',

                data() {
                    return {
                        selectedPerson: null,
                        selectedPersonLeads: [],
                        selectedPersonLeadsCount: 0,
                        canCascadeDelete: false,
                        deleteActionUrl: null,
                        isDeleting: false,
                    };
                },

                methods: {
                    handleRowAction(action, record, performAction) {
                        const method = (action.method || '').toLowerCase();

                        if (method !== 'delete') {
                            performAction(action);
                            return;
                        }

                        // Check if person has leads
                        this.$axios.get("{{ route('admin.contacts.persons.leads', 'replaceId') }}".replace('replaceId', record.id))
                            .then(response => {
                                if (response.data && response.data.leads_count > 0) {
                                    this.selectedPerson = response.data.person;
                                    this.selectedPersonLeads = response.data.leads || [];
                                    this.selectedPersonLeadsCount = response.data.leads_count;
                                    this.canCascadeDelete = response.data.can_cascade_delete;
                                    this.deleteActionUrl = action.url;
                                    this.$refs.cascadeDeleteModal.open();
                                } else {
                                    performAction(action);
                                }
                            })
                            .catch(error => {
                                performAction(action);
                            });
                    },

                    confirmCascadeDelete() {
                        if (! this.deleteActionUrl) {
                            return;
                        }

                        this.isDeleting = true;

                        this.$axios.delete(this.deleteActionUrl, {
                            params: {
                                cascade_leads: 1,
                            }
                        })
                        .then(response => {
                            this.isDeleting = false;
                            this.$refs.cascadeDeleteModal.close();
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: response.data.message || 'Contact and associated leads deleted successfully.'
                            });
                            this.$emitter.emit('reload-datagrids');
                        })
                        .catch(error => {
                            this.isDeleting = false;
                            const message = error.response?.data?.message || 'Failed to delete contact and associated leads.';
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: message
                            });
                        });
                    }
                }
            });
        </script>
    @endPushOnce
</x-admin::layouts>
