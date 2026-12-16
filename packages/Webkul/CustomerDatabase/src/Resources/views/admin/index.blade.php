<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('customer_database', 'customer_database::app.index.title') }}
    </x-slot>

    <div class="flex flex-col gap-4">
        <!-- Header Bar -->
        <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="text-xl font-bold text-gray-900 dark:text-white">
                {{ menu()->getLabel('customer_database', 'customer_database::app.index.title') }}
            </div>

            <div class="flex items-center gap-x-2.5">
                @if (bouncer()->hasPermission('customer_database.create'))
                    <button
                        type="button"
                        class="secondary-button inline-flex items-center gap-1.5"
                        @click="$refs.customerDatabase.openImportModal()"
                    >
                        <span class="icon-download text-lg"></span>
                        @lang('customer_database::app.index.import-btn')
                    </button>

                    <button
                        type="button"
                        class="primary-button"
                        @click="$refs.customerDatabase.openModal()"
                    >
                        @lang('customer_database::app.index.add-btn')
                    </button>
                @endif
            </div>
        </div>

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
            <x-admin::datagrid
                :src="route('admin.customer_database.index')"
                ref="datagrid"
            >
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
                                class="row grid min-w-full items-center gap-4 border-b px-4 py-3.5 text-black transition-all hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-950 max-lg:hidden"
                                v-for="record in available.records"
                                :key="record.id"
                                :class="{'min-w-max': gridsCount > 4}"
                                :style="`grid-template-columns: ${gridTemplateColumns}`"
                            >
                                <!-- Mass Action Checkbox -->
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

                                        <span class="icon-checkbox-outline peer-checked:icon-checkbox-select cursor-pointer rounded-md text-2xl text-gray-500 peer-checked:text-brandColor"></span>
                                    </label>
                                </p>

                                <!-- Columns -->
                                <template v-for="column in available.columns" :key="column.index">
                                    <p
                                        v-if="column.visibility"
                                        class="truncate text-sm text-gray-800 dark:text-gray-200"
                                        :title="record[column.index]"
                                        v-text="record[column.index]"
                                    ></p>
                                </template>

                                <!-- Actions -->
                                <p
                                    class="flex h-full items-center justify-end gap-1.5 whitespace-nowrap place-self-end px-2"
                                    v-if="available.actions.length"
                                >
                                    <template v-for="action in record.actions" :key="action.index">
                                        <span
                                            v-if="action.index === 'edit'"
                                            class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                            :class="action.icon"
                                            :title="action.title"
                                            @click="editModal(action.url)"
                                        ></span>

                                        <span
                                            v-else
                                            class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                            :class="action.icon"
                                            :title="action.title"
                                            @click="performAction(action)"
                                        ></span>
                                    </template>
                                </p>
                            </div>

                            <!-- Mobile Card View -->
                            <div
                                class="hidden border-b px-4 py-4 text-black dark:border-gray-800 dark:text-gray-300 max-lg:block"
                                v-for="record in available.records"
                                :key="`mobile-${record.id}`"
                            >
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <p v-if="available.massActions.length">
                                        <label :for="`mobile_mass_action_select_record_${record[available.meta.primary_column]}`">
                                            <input
                                                type="checkbox"
                                                :name="`mobile_mass_action_select_record_${record[available.meta.primary_column]}`"
                                                :value="record[available.meta.primary_column]"
                                                :id="`mobile_mass_action_select_record_${record[available.meta.primary_column]}`"
                                                class="peer hidden"
                                                v-model="applied.massActions.indices"
                                            >

                                            <span class="icon-checkbox-outline peer-checked:icon-checkbox-select cursor-pointer rounded-md text-2xl text-gray-500 peer-checked:text-brandColor"></span>
                                        </label>
                                    </p>

                                    <div
                                        class="flex w-full items-center justify-end gap-1"
                                        v-if="available.actions.length"
                                    >
                                        <template v-for="action in record.actions" :key="action.index">
                                            <span
                                                v-if="action.index === 'edit'"
                                                class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                                :class="action.icon"
                                                :title="action.title"
                                                @click="editModal(action.url)"
                                            ></span>

                                            <span
                                                v-else
                                                class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                                :class="action.icon"
                                                :title="action.title"
                                                @click="performAction(action)"
                                            ></span>
                                        </template>
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <template v-for="column in available.columns" :key="column.index">
                                        <div class="flex flex-wrap items-baseline gap-x-2">
                                            <span class="text-slate-600 dark:text-gray-300" v-text="column.label + ':'"></span>
                                            <span class="break-words font-medium text-slate-900 dark:text-white" v-text="record[column.index]"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template v-else>
                            <div class="row grid border-b px-4 py-6 text-center text-gray-600 dark:border-gray-800 dark:text-gray-300">
                                <p>@lang('admin::app.components.datagrid.table.no-records-available')</p>
                            </div>
                        </template>
                    </template>
                </template>
            </x-admin::datagrid>

            <!-- Add / Edit Customer Modal -->
            <x-admin::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
                ref="modalForm"
            >
                <form @submit="handleSubmit($event, updateOrCreate)">
                    <x-admin::modal ref="customerModal">
                        <x-slot:header>
                            <p class="text-lg font-bold text-gray-800 dark:text-white">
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
                                        class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm font-normal text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-gray-400 dark:focus:border-gray-400"
                                    />
                                </v-field>

                                <x-admin::form.control-group.error control-name="last_visit" />
                            </x-admin::form.control-group>
                        </x-slot>

                        <x-slot:footer>
                            <div class="flex items-center justify-end gap-2.5">
                                <button
                                    type="button"
                                    class="secondary-button"
                                    @click="$refs.customerModal.close()"
                                >
                                    @lang('customer_database::app.index.cancel-btn')
                                </button>

                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    :title="trans('customer_database::app.index.save-btn')"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </div>
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>

            <!-- Import Customers Excel / CSV Modal -->
            <x-admin::modal ref="importModal">
                <x-slot:header>
                    <p class="text-lg font-bold text-gray-800 dark:text-white">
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
                                    class="secondary-button inline-flex items-center gap-1 px-3 py-1.5 text-xs"
                                    download
                                >
                                    <span class="icon-download text-base"></span>
                                    @lang('customer_database::app.index.import-modal.download-sample-btn')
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
                            class="secondary-button"
                            @click="$refs.importModal.close()"
                            :disabled="isImporting"
                        >
                            @lang('customer_database::app.index.cancel-btn')
                        </button>

                        <button
                            type="button"
                            class="primary-button"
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
                    <p class="text-lg font-bold text-gray-800 dark:text-white">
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
                            class="primary-button"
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
                },

                mounted() {
                    const src = @json(route('admin.customer_database.index'));
                    const savedDatagrids = JSON.parse(localStorage.getItem('datagrids') || '[]');
                    const hasSavedGrid = Array.isArray(savedDatagrids) && savedDatagrids.some(grid => grid.src === src);

                    if (! hasSavedGrid && this.$refs.datagrid) {
                        this.$refs.datagrid.changePerPageOption(50);
                    }
                },

                methods: {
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
