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
                        <!-- Select All Matching Banner across pages -->
                        <div
                            v-if="available.records.length && available.massActions.length && applied.massActions.indices.length > 0 && available.meta?.total > available.records.length"
                            class="flex w-full min-w-full items-center justify-center gap-2 border-b bg-blue-50/90 px-4 py-2.5 text-xs font-medium text-blue-900 transition-all dark:border-gray-800 dark:bg-blue-950/40 dark:text-blue-200 sm:text-sm"
                            style="grid-column: 1 / -1;"
                        >
                            <span v-if="! applied.massActions.meta.selectAllMatching" class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                <span>All <strong class="font-bold">@{{ applied.massActions.indices.length }}</strong> items on this page are selected.</span>
                                <button
                                    type="button"
                                    class="inline-flex cursor-pointer items-center gap-1 font-bold text-brandColor underline transition hover:opacity-80"
                                    @click="$refs.datagrid.selectAllMatching()"
                                >
                                    Select all @{{ available.meta.total }} items that match this filter
                                </button>
                            </span>

                            <span v-else class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                <span>✓ All <strong class="font-bold">@{{ available.meta.total }}</strong> items are selected across all pages.</span>
                                <button
                                    type="button"
                                    class="ml-1 cursor-pointer font-bold text-brandColor underline transition hover:opacity-80"
                                    @click="$refs.datagrid.clearSelection()"
                                >
                                    Clear selection
                                </button>
                            </span>
                        </div>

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
                                <x-admin::form.control-group.label>
                                    @lang('customer_database::app.index.fields.location')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="customer-location"
                                    name="location"
                                    :label="trans('customer_database::app.index.fields.location')"
                                />

                                <x-admin::form.control-group.error control-name="location" />
                            </x-admin::form.control-group>

                            <!-- Address -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label>
                                    @lang('customer_database::app.index.fields.address')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="customer-address"
                                    name="address"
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
        </script>

        <script type="module">
            app.component('v-customer-database', {
                template: '#v-customer-database-template',

                data() {
                    return {
                        isProcessing: false,
                        isEditMode: false,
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
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
