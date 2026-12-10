<v-lead-import-excel
    :pipelines='@json($pipelines ?? app("Webkul\Lead\Repositories\PipelineRepository")->all())'
    :current-pipeline-id="{{ $pipeline?->id ?? 1 }}"
>
    <button
        type="button"
        class="secondary-button inline-flex items-center gap-1.5"
    >
        <span class="icon-download text-lg"></span>
        @lang('admin::app.leads.index.import-excel.button-title')
    </button>
</v-lead-import-excel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-lead-import-excel-template"
    >
        <div>
            <button
                type="button"
                class="secondary-button inline-flex items-center gap-1.5"
                @click="$refs.excelImportModal.open()"
            >
                <span class="icon-download text-lg"></span>
                @lang('admin::app.leads.index.import-excel.button-title')
            </button>

            <x-admin::form
                v-slot="{ meta, values, errors, handleSubmit }"
                as="div"
                ref="modalForm"
            >
                <form 
                    @submit.prevent="importLeads"
                    enctype="multipart/form-data"
                    ref="excelForm"
                >
                    <x-admin::modal ref="excelImportModal">
                        <!-- Modal Header -->
                        <x-slot:header>
                            <p class="text-lg font-bold text-gray-800 dark:text-white">
                                @lang('admin::app.leads.index.import-excel.modal-title')
                            </p>
                        </x-slot>

                        <!-- Modal Content -->
                        <x-slot:content>
                            <!-- Pipeline Selector -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('admin::app.leads.index.import-excel.pipeline')
                                </x-admin::form.control-group.label>

                                <select
                                    name="lead_pipeline_id"
                                    v-model="selectedPipelineId"
                                    class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-2xs focus:border-brandColor focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                                    :disabled="isLoading"
                                    required
                                >
                                    <option
                                        v-for="p in pipelines"
                                        :key="p.id"
                                        :value="p.id"
                                    >
                                        @{{ p.name }} @{{ p.is_default ? '(Default)' : '' }}
                                    </option>
                                </select>
                            </x-admin::form.control-group>

                            <!-- File Upload Control -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('admin::app.leads.index.import-excel.file')
                                </x-admin::form.control-group.label>

                                <input
                                    type="file"
                                    id="import_file"
                                    name="file"
                                    ref="importFile"
                                    accept=".xlsx, .xls, .csv, text/csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel"
                                    class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-2xs focus:border-brandColor focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                                    :disabled="isLoading"
                                    required
                                />

                                <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-300">
                                    @lang('admin::app.leads.index.import-excel.file-info')
                                </p>
                            </x-admin::form.control-group>

                            <!-- Sample Template Banner -->
                            <div class="mt-4 flex items-center justify-between rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs dark:border-sky-800/80 dark:bg-sky-950/40">
                                <div class="flex items-center gap-2">
                                    <span class="icon-download text-base text-sky-700 dark:text-sky-300"></span>
                                    <span class="font-medium text-sky-900 dark:text-sky-200">
                                        @lang('admin::app.leads.index.import-excel.sample-template')
                                    </span>
                                </div>

                                <a
                                    href="{{ route('admin.leads.import_excel_sample') }}"
                                    class="font-semibold text-brandColor underline hover:text-sky-800 dark:hover:text-white"
                                    target="_blank"
                                >
                                    Download
                                </a>
                            </div>
                        </x-slot>

                        <!-- Modal Footer -->
                        <x-slot:footer>
                            <x-admin::button
                                button-type="submit"
                                class="primary-button justify-center"
                                :title="trans('admin::app.leads.index.import-excel.save-btn')"
                                ::loading="isLoading"
                                ::disabled="isLoading"
                            />
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>
        </div>
    </script>

    <script type="module">
        app.component('v-lead-import-excel', {
            template: '#v-lead-import-excel-template',

            props: {
                pipelines: {
                    type: Array,
                    default: () => [],
                },
                currentPipelineId: {
                    type: Number,
                    default: 1,
                },
            },

            data() {
                return {
                    isLoading: false,
                    selectedPipelineId: this.currentPipelineId || (this.pipelines[0]?.id ?? 1),
                };
            },

            watch: {
                currentPipelineId(newVal) {
                    if (newVal) {
                        this.selectedPipelineId = newVal;
                    }
                },
            },

            methods: {
                importLeads() {
                    const selectedFile = this.$refs.importFile?.files?.[0];

                    if (! selectedFile) {
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: "@lang('admin::app.leads.index.import-excel.file-required')"
                        });

                        return;
                    }

                    if (! this.selectedPipelineId) {
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: "@lang('admin::app.leads.index.import-excel.pipeline-required')"
                        });

                        return;
                    }

                    this.isLoading = true;

                    const formData = new FormData();
                    formData.append('file', selectedFile);
                    formData.append('lead_pipeline_id', this.selectedPipelineId);

                    this.$axios.post("{{ route('admin.leads.import_excel') }}", formData, {
                        headers: {
                            'Content-Type': 'multipart/form-data',
                        },
                    })
                    .then(response => {
                        this.$emitter.emit('add-flash', {
                            type: 'success',
                            message: response.data.message
                        });

                        this.$refs.excelImportModal.close();

                        if (response.data.redirect_url) {
                            setTimeout(() => {
                                window.location.href = response.data.redirect_url;
                            }, 800);
                        } else if (this.$parent?.$refs?.leadsKanban) {
                            this.$parent.$refs.leadsKanban.boot();
                        }
                    })
                    .catch(error => {
                        const message = error.response?.data?.message || 'Error occurred while importing leads.';
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: message
                        });
                    })
                    .finally(() => {
                        this.isLoading = false;
                    });
                },
            },
        });
    </script>
@endPushOnce
