<x-admin::layouts>
    <x-slot:title>
        Batch Leads: {{ $batch->file_name }}
    </x-slot>

    <!-- Header Section -->
    <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
        <div class="flex flex-col gap-1.5">
            <!-- Breadcrumbs -->
            <x-admin::breadcrumbs name="leads.view_batch_leads" :entity="$batch" />

            <div class="flex items-center gap-2">
                <span class="icon-file text-2xl text-green-600 dark:text-green-400"></span>
                <h1 class="text-xl font-bold dark:text-white">
                    Batch Leads: {{ $batch->file_name }}
                </h1>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Uploaded on {{ $batch->created_at->format('Y-m-d H:i') }} • {{ $batch->total_records }} Leads • Initial Pipeline: {{ $batch->initialPipeline?->name ?? 'Default' }}
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a
                href="{{ route('admin.leads.import_tracking') }}"
                class="secondary-button inline-flex items-center gap-1.5"
            >
                <span class="icon-arrow-left text-lg"></span>
                Back to Import Tracking
            </a>

            <a
                href="{{ route('admin.leads.import_batch_export', $batch->id) }}"
                class="primary-button inline-flex items-center gap-1.5 text-xs"
                target="_blank"
            >
                <span class="icon-download text-sm"></span>
                Export (Excel)
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="mt-4">
        <v-view-batch-leads-page :batch-id="{{ $batch->id }}">
            <div class="flex flex-col items-center justify-center py-16 text-gray-500">
                <span class="icon-refresh animate-spin text-4xl text-brandColor"></span>
                <p class="mt-3 text-sm">Loading batch leads...</p>
            </div>
        </v-view-batch-leads-page>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-view-batch-leads-page-template"
        >
            <div class="flex flex-col gap-4">
                <!-- Search Bar -->
                <div class="rounded-lg border border-gray-300 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="relative flex items-center w-full max-w-md">
                        <i class="icon-search absolute left-3 top-1/2 -translate-y-1/2 text-lg text-gray-400 pointer-events-none"></i>
                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Search by title, contact, phone, location, stage..."
                            class="w-full rounded-md border border-gray-300 py-2 pl-10 pr-3 text-sm focus:border-brandColor focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                </div>

                <!-- Loading State -->
                <div v-if="isLoading" class="flex flex-col items-center justify-center rounded-lg border border-gray-300 bg-white py-16 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <span class="icon-refresh animate-spin text-4xl text-brandColor"></span>
                    <p class="mt-3 text-sm text-gray-500">Loading batch leads data...</p>
                </div>

                <!-- Empty State -->
                <div v-else-if="filteredLeads.length === 0" class="flex flex-col items-center justify-center rounded-lg border border-gray-300 bg-white py-16 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <span class="icon-activity text-6xl text-gray-300 dark:text-gray-600"></span>
                    <p class="mt-4 text-base font-semibold text-gray-700 dark:text-gray-300">No leads found in this batch</p>
                </div>

                <!-- Full-Width Horizontally Scrollable Table with Pagination Footer -->
                <div v-else class="overflow-hidden rounded-lg border border-gray-300 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="max-h-[68vh] overflow-x-auto overflow-y-auto">
                        <table class="w-full text-left text-xs text-gray-700 dark:text-gray-300 border-collapse">
                            <thead class="bg-gray-100/80 uppercase font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-400 sticky top-0 z-20 shadow-2xs border-b border-gray-200 dark:border-gray-700">
                                <tr class="divide-x divide-gray-200 dark:divide-gray-700">
                                    <!-- 1. Lead ID & Title (Sticky left column) -->
                                    <th class="px-3.5 py-3 whitespace-nowrap sticky left-0 z-30 bg-gray-100 dark:bg-gray-800 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.1)]">Lead ID & Title</th>

                                    <!-- 2. Contact Information -->
                                    <th class="px-3.5 py-3 whitespace-nowrap">Name</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Contact Number</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Email Address</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Location</th>

                                    <!-- 3. Other Details -->
                                    <th class="px-3.5 py-3 whitespace-nowrap">Upload Date</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Original File</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Initial Pipeline</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Current Pipeline</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Current Stage</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Current Status</th>

                                    <!-- 4. About Lead -->
                                    <th class="px-3.5 py-3 whitespace-nowrap">Branch</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Assigned Agent</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Lead Source</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Lead Type</th>

                                    <!-- 5. Customer Profile -->
                                    <th class="px-3.5 py-3 whitespace-nowrap">Customer ID</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Intent</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Occupation</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Monthly Income Range</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">First Call Date</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Last Call Date</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Link Shared</th>

                                    <!-- 6. Auura Services Fields -->
                                    <th class="px-3.5 py-3 whitespace-nowrap">Auura Services</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Chit Type</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Chit Value</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Chit Duration</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Chit Monthly Payment</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Chit Plan</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Loan Type</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Required Loan Value</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Loan Duration</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Loan CIBIL Score</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Loan ROI</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Insurance Type</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Insurance Sum Assured</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Insurance Yearly Premium</th>
                                    <th class="px-3.5 py-3 whitespace-nowrap">Insurance Monthly Premium</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr 
                                    v-for="lead in paginatedLeads" 
                                    :key="lead.id"
                                    class="hover:bg-gray-50/70 transition-all dark:hover:bg-gray-800/40 divide-x divide-gray-100 dark:divide-gray-800"
                                >
                                    <!-- 1. Sticky Lead Title & ID -->
                                    <td class="px-3.5 py-2.5 whitespace-nowrap sticky left-0 z-10 bg-white dark:bg-gray-900 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.1)]">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-gray-500">#@{{ lead.id }}</span>
                                            <a 
                                                :href="lead.view_url" 
                                                target="_blank" 
                                                class="font-semibold text-brandColor hover:underline"
                                            >
                                                @{{ lead.title }}
                                            </a>
                                        </div>
                                    </td>

                                    <!-- 2. Contact Details -->
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium text-gray-900 dark:text-white">@{{ lead.person_name }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.phone }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.email }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.location }}</td>

                                    <!-- 3. Other Details -->
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-500">@{{ lead.upload_date }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-500">@{{ lead.original_file }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-500">@{{ lead.initial_pipeline }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <span 
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium"
                                            :class="lead.current_pipeline !== lead.initial_pipeline ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'"
                                        >
                                            @{{ lead.current_pipeline }}
                                            <span v-if="lead.current_pipeline !== lead.initial_pipeline" class="ml-1 text-[10px] text-purple-600 font-bold">(Moved)</span>
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.current_stage }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <span 
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium"
                                            :class="{
                                                'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300': lead.status === 'Converted',
                                                'bg-rose-100 text-rose-800 dark:bg-rose-900/30 dark:text-rose-300': lead.status === 'Not Interested',
                                                'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300': lead.status === 'Open'
                                            }"
                                        >
                                            @{{ lead.status }}
                                        </span>
                                    </td>

                                    <!-- 4. About Lead -->
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.branch }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.agent_name }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.source_name }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.type_name }}</td>

                                    <!-- 5. Customer Profile -->
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.customer_id }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.scheme_intent }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.employment_type }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.monthly_income_range }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <a 
                                            v-if="lead.first_call_date && lead.first_call_date !== '-'" 
                                            :href="lead.view_url" 
                                            target="_blank" 
                                            class="font-medium text-brandColor hover:underline"
                                            title="View call details on lead"
                                        >
                                            @{{ lead.first_call_date }}
                                        </a>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <a 
                                            v-if="lead.last_call_date && lead.last_call_date !== '-'" 
                                            :href="lead.view_url" 
                                            target="_blank" 
                                            class="font-medium text-brandColor hover:underline"
                                            title="View call details on lead"
                                        >
                                            @{{ lead.last_call_date }}
                                        </a>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">
                                        <span 
                                            v-if="lead.link_shared && lead.link_shared !== '-'"
                                            class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-medium bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200"
                                        >
                                            @{{ lead.link_shared }}
                                        </span>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>

                                    <!-- 6. Auura Services Fields -->
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-700 dark:text-gray-300 font-medium">@{{ lead.service_interest }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.chit_type }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.chit_value }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.chit_duration }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.chit_monthly_payment }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.chit_plan }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.loan_type }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.loan_required_value }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.loan_duration }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.loan_cibil_score }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.loan_rate_of_interest }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">@{{ lead.insurance_type }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.insurance_sum_assured }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.insurance_yearly_premium }}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap font-medium">@{{ lead.insurance_monthly_premium }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer matching reference image -->
                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 bg-white px-5 py-3 text-xs text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
                        <!-- Left: Showing entries -->
                        <div>
                            Showing @{{ fromEntry }} to @{{ toEntry }} of @{{ totalEntries }} leads
                        </div>

                        <!-- Center: Rows per page -->
                        <div class="flex items-center gap-2">
                            <span>Rows per page</span>
                            <select
                                v-model.number="perPage"
                                class="rounded-md border border-gray-300 bg-white px-2 py-1 text-xs font-medium text-gray-700 shadow-2xs focus:border-brandColor focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                            >
                                <option v-for="option in perPageOptions" :key="option" :value="option">
                                    @{{ option }}
                                </option>
                            </select>
                        </div>

                        <!-- Right: Page navigation -->
                        <div class="flex items-center gap-3">
                            <span>Page @{{ currentPage }} of @{{ totalPages }}</span>

                            <div class="flex items-center gap-1">
                                <!-- First Page -->
                                <button
                                    type="button"
                                    class="flex h-7 w-7 items-center justify-center rounded border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800"
                                    :disabled="currentPage <= 1"
                                    @click="goToFirstPage"
                                    title="First Page"
                                >
                                    <span class="font-bold">«</span>
                                </button>

                                <!-- Previous Page -->
                                <button
                                    type="button"
                                    class="flex h-7 w-7 items-center justify-center rounded border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800"
                                    :disabled="currentPage <= 1"
                                    @click="goToPreviousPage"
                                    title="Previous Page"
                                >
                                    <span class="font-bold">‹</span>
                                </button>

                                <!-- Next Page -->
                                <button
                                    type="button"
                                    class="flex h-7 w-7 items-center justify-center rounded border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800"
                                    :disabled="currentPage >= totalPages"
                                    @click="goToNextPage"
                                    title="Next Page"
                                >
                                    <span class="font-bold">›</span>
                                </button>

                                <!-- Last Page -->
                                <button
                                    type="button"
                                    class="flex h-7 w-7 items-center justify-center rounded border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800"
                                    :disabled="currentPage >= totalPages"
                                    @click="goToLastPage"
                                    title="Last Page"
                                >
                                    <span class="font-bold">»</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-view-batch-leads-page', {
                template: '#v-view-batch-leads-page-template',

                props: {
                    batchId: {
                        type: Number,
                        required: true,
                    },
                },

                data() {
                    return {
                        isLoading: false,
                        leads: [],
                        searchQuery: '',
                        perPage: 10,
                        currentPage: 1,
                        perPageOptions: [10, 25, 50, 100],
                    };
                },

                computed: {
                    filteredLeads() {
                        if (!this.searchQuery) {
                            return this.leads;
                        }

                        const q = this.searchQuery.toLowerCase();
                        return this.leads.filter(lead => {
                            return (
                                (lead.title && lead.title.toLowerCase().includes(q)) ||
                                (lead.person_name && lead.person_name.toLowerCase().includes(q)) ||
                                (lead.phone && lead.phone.toLowerCase().includes(q)) ||
                                (lead.email && lead.email.toLowerCase().includes(q)) ||
                                (lead.location && lead.location.toLowerCase().includes(q)) ||
                                (lead.current_stage && lead.current_stage.toLowerCase().includes(q)) ||
                                (lead.current_pipeline && lead.current_pipeline.toLowerCase().includes(q)) ||
                                (lead.status && lead.status.toLowerCase().includes(q)) ||
                                (lead.link_shared && lead.link_shared.toLowerCase().includes(q)) ||
                                (lead.id && lead.id.toString().includes(q))
                            );
                        });
                    },

                    totalEntries() {
                        return this.filteredLeads.length;
                    },

                    totalPages() {
                        return Math.ceil(this.totalEntries / this.perPage) || 1;
                    },

                    fromEntry() {
                        return this.totalEntries === 0 ? 0 : ((this.currentPage - 1) * this.perPage) + 1;
                    },

                    toEntry() {
                        return Math.min(this.currentPage * this.perPage, this.totalEntries);
                    },

                    paginatedLeads() {
                        const start = (this.currentPage - 1) * this.perPage;
                        return this.filteredLeads.slice(start, start + this.perPage);
                    }
                },

                watch: {
                    searchQuery() {
                        this.currentPage = 1;
                    },
                    perPage() {
                        this.currentPage = 1;
                    }
                },

                mounted() {
                    this.fetchLeads();
                },

                methods: {
                    fetchLeads() {
                        this.isLoading = true;
                        this.$axios.get("{{ url('admin/leads/import-tracking') }}/" + this.batchId + "/leads")
                            .then(response => {
                                this.leads = response.data.leads || [];
                                this.isLoading = false;
                            })
                            .catch(error => {
                                console.error('Failed to load batch leads:', error);
                                this.isLoading = false;
                            });
                    },

                    goToFirstPage() {
                        this.currentPage = 1;
                    },

                    goToPreviousPage() {
                        if (this.currentPage > 1) {
                            this.currentPage--;
                        }
                    },

                    goToNextPage() {
                        if (this.currentPage < this.totalPages) {
                            this.currentPage++;
                        }
                    },

                    goToLastPage() {
                        this.currentPage = this.totalPages;
                    }
                }
            });
        </script>
    @endPushOnce
</x-admin::layouts>
