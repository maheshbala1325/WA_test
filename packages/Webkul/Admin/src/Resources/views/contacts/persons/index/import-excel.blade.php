<v-person-import-excel></v-person-import-excel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-person-import-excel-template"
    >
        <div>
            <!-- Trigger Button -->
            <button
                type="button"
                class="secondary-button inline-flex items-center gap-1.5"
                @click="openModal"
            >
                <span class="icon-download text-lg"></span>
                Import Contacts
            </button>

            <!-- Upload Modal -->
            <x-admin::modal ref="importModal">
                <x-slot:header>
                    <p class="text-lg font-bold text-gray-800 dark:text-white">
                        Import Contacts (Excel / CSV)
                    </p>
                </x-slot>

                <x-slot:content>
                    <div class="flex flex-col gap-4">
                        <!-- Template Download Box -->
                        <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white">Sample File Format</h4>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        Columns required: <strong>Name</strong>, <strong>Contact Number</strong>, <strong>Location</strong>, <strong>Type</strong>
                                    </p>
                                </div>

                                <a
                                    href="{{ route('admin.contacts.persons.download_sample') }}"
                                    class="secondary-button inline-flex items-center gap-1 text-xs py-1.5 px-3"
                                    download
                                >
                                    <span class="icon-download text-base"></span>
                                    Download Sample CSV
                                </a>
                            </div>

                            <!-- Preview Table of Format -->
                            <div class="mt-3 overflow-x-auto rounded border border-gray-200 dark:border-gray-700">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-gray-100 text-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                        <tr>
                                            <th class="p-2 border-b border-gray-200 dark:border-gray-700 font-semibold">Name</th>
                                            <th class="p-2 border-b border-gray-200 dark:border-gray-700 font-semibold">Contact Number</th>
                                            <th class="p-2 border-b border-gray-200 dark:border-gray-700 font-semibold">Location</th>
                                            <th class="p-2 border-b border-gray-200 dark:border-gray-700 font-semibold">Type</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                                        <tr>
                                            <td class="p-2">Gayathri Thomas</td>
                                            <td class="p-2 font-mono">+91 9623826224</td>
                                            <td class="p-2">Palakkad</td>
                                            <td class="p-2">Customer</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- File Input -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Choose Excel / CSV File <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="file"
                                ref="fileInput"
                                accept=".xlsx,.xls,.csv"
                                @change="onFileChange"
                                class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-brandColor hover:file:bg-blue-100 dark:file:bg-gray-800 dark:file:text-white"
                                :disabled="isLoading"
                            />
                            <p class="text-xs text-gray-400 mt-1">Supported formats: .xlsx, .xls, .csv (Max 20MB)</p>
                        </div>

                        <!-- Progress / Loading Banner -->
                        <div v-if="isLoading" class="flex items-center gap-3 rounded-md bg-blue-50 p-3 text-sm text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                            <svg class="animate-spin h-5 w-5 text-brandColor" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>Processing file, validating phone numbers, and creating contacts...</span>
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.importModal.close()"
                            :disabled="isLoading"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="primary-button"
                            @click="uploadFile"
                            :disabled="isLoading || !selectedFile"
                        >
                            <span v-if="isLoading">Uploading...</span>
                            <span v-else>Start Upload</span>
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>

            <!-- Results Summary Modal -->
            <x-admin::modal ref="resultModal">
                <x-slot:header>
                    <div class="flex items-center gap-2">
                        <span class="icon-checkbox-checked text-2xl text-emerald-600"></span>
                        <p class="text-lg font-bold text-gray-800 dark:text-white">
                            Contact Import Results
                        </p>
                    </div>
                </x-slot>

                <x-slot:content>
                    <div class="flex flex-col gap-4">
                        <!-- Stats Summary Cards -->
                        <div class="grid grid-cols-3 gap-3">
                            <div class="rounded-lg bg-gray-50 p-3 text-center dark:bg-gray-800">
                                <div class="text-xs text-gray-500 dark:text-gray-400">Total Rows</div>
                                <div class="text-xl font-bold text-gray-800 dark:text-white">@{{ resultData.total }}</div>
                            </div>
                            <div class="rounded-lg bg-emerald-50 p-3 text-center dark:bg-emerald-950/40">
                                <div class="text-xs text-emerald-600 dark:text-emerald-400">Created</div>
                                <div class="text-xl font-bold text-emerald-700 dark:text-emerald-300">@{{ resultData.created_count }}</div>
                            </div>
                            <div class="rounded-lg bg-amber-50 p-3 text-center dark:bg-amber-950/40">
                                <div class="text-xs text-amber-600 dark:text-amber-400">Skipped (Duplicates)</div>
                                <div class="text-xl font-bold text-amber-700 dark:text-amber-300">@{{ resultData.skipped_count }}</div>
                            </div>
                        </div>

                        <!-- Skipped / Duplicate Details Breakdown -->
                        <div v-if="resultData.skipped && resultData.skipped.length > 0" class="mt-2">
                            <h4 class="text-sm font-bold text-amber-800 dark:text-amber-400 mb-2 flex items-center gap-1.5">
                                <span class="icon-alert text-base"></span>
                                Skipped Contacts with Existing CRM Details:
                            </h4>

                            <div class="rounded-lg border border-amber-200 bg-amber-50/30 text-xs dark:border-amber-900/50 dark:bg-gray-800" style="max-height: 240px; overflow-y: auto;">
                                <table class="w-full text-left" style="border-collapse: separate; border-spacing: 0;">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="px-2.5 py-2 font-bold text-gray-800 border-b border-amber-200 dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                                                Contact in File
                                            </th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="px-2.5 py-2 font-bold text-gray-800 border-b border-amber-200 dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                                                Phone Number
                                            </th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="px-2.5 py-2 font-bold text-gray-800 border-b border-amber-200 dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                                                Existing Lead Details
                                            </th>
                                            <th scope="col" style="position: sticky; top: 0; z-index: 10; background-color: #fef3c7;" class="px-2.5 py-2 font-bold text-gray-800 border-b border-amber-200 dark:bg-gray-900 dark:text-gray-200 dark:border-gray-700">
                                                Updated Date
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-amber-200/50 dark:divide-gray-700 bg-white text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        <tr v-for="(item, idx) in resultData.skipped" :key="idx">
                                            <td class="px-2.5 py-2 font-medium">@{{ item.name }}</td>
                                            <td class="px-2.5 py-2 font-mono font-semibold text-gray-900 dark:text-gray-100">@{{ item.phone }}</td>
                                            <td class="px-2.5 py-2">
                                                <div v-if="item.lead_id" class="flex flex-col">
                                                    <span class="font-semibold text-brandColor">#@{{ item.lead_id }} - @{{ item.lead_title }}</span>
                                                    <span class="text-[11px] text-gray-500">Pipeline: @{{ item.lead_pipeline || 'Default' }} | Stage: @{{ item.lead_stage || 'Enquiry' }}</span>
                                                    <span v-if="item.lead_agent" class="text-[11px] text-gray-500">Agent: @{{ item.lead_agent }}</span>
                                                </div>
                                                <span v-else class="italic text-gray-400">Exists in Persons (@{{ item.existing_person_name || 'Matched' }})</span>
                                            </td>
                                            <td class="px-2.5 py-2 text-gray-500">
                                                @{{ item.updated_at || '--' }}
                                            </td>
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
                            @click="closeResultAndRefresh"
                        >
                            Done & Refresh Table
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </div>
    </script>

    <script type="module">
        app.component('v-person-import-excel', {
            template: '#v-person-import-excel-template',

            data() {
                return {
                    isLoading: false,
                    selectedFile: null,
                    resultData: {
                        total: 0,
                        created_count: 0,
                        skipped_count: 0,
                        created: [],
                        skipped: [],
                    },
                };
            },

            methods: {
                openModal() {
                    this.selectedFile = null;
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                    this.$refs.importModal.open();
                },

                onFileChange(e) {
                    const files = e.target.files;
                    if (files && files.length > 0) {
                        this.selectedFile = files[0];
                    } else {
                        this.selectedFile = null;
                    }
                },

                uploadFile() {
                    if (!this.selectedFile) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Please choose an Excel or CSV file first.',
                        });
                        return;
                    }

                    const formData = new FormData();
                    formData.append('file', this.selectedFile);

                    this.isLoading = true;

                    this.$axios.post("{{ route('admin.contacts.persons.import') }}", formData, {
                        headers: {
                            'Content-Type': 'multipart/form-data',
                        },
                    })
                    .then((response) => {
                        this.isLoading = false;
                        this.$refs.importModal.close();

                        this.resultData = response.data;
                        this.$refs.resultModal.open();

                        this.$emitter.emit('add-flash', {
                            type: 'success',
                            message: response.data.message || 'Contacts import processed successfully.',
                        });
                    })
                    .catch((error) => {
                        this.isLoading = false;
                        const msg = error.response?.data?.message || 'Failed to import contacts. Please check file format.';
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: msg,
                        });
                    });
                },

                closeResultAndRefresh() {
                    this.$refs.resultModal.close();
                    window.location.reload();
                },
            },
        });
    </script>
@endpushOnce
