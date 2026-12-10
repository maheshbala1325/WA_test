<x-admin::layouts>
    <x-slot:title>
        Lead Import Tracking & Export
    </x-slot>

    <!-- Header Section -->
    <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
        <div class="flex flex-col gap-1.5">
            <!-- Breadcrumbs -->
            <x-admin::breadcrumbs name="leads.import_tracking" />

            <div class="flex items-center gap-2">
                <span class="icon-activity text-2xl text-brandColor"></span>
                <h1 class="text-xl font-bold dark:text-white">
                    Lead Import Tracking & Export
                </h1>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Track status, pipeline progression, and export data for all Excel lead uploads over time.
            </p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="mt-4">
        <v-lead-import-tracking-page>
            <div class="flex flex-col items-center justify-center py-16 text-gray-500">
                <span class="icon-refresh animate-spin text-4xl text-brandColor"></span>
                <p class="mt-3 text-sm">Loading import tracking data...</p>
            </div>
        </v-lead-import-tracking-page>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-lead-import-tracking-page-template"
        >
            <div class="flex flex-col gap-4">
                <!-- Search Bar -->
                <div class="rounded-lg border border-gray-300 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="relative flex items-center w-full max-w-md">
                        <i class="icon-search absolute left-3 top-1/2 -translate-y-1/2 text-lg text-gray-400 pointer-events-none"></i>
                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Search by file name or pipeline..."
                            class="w-full rounded-md border border-gray-300 py-2 pl-10 pr-3 text-sm focus:border-brandColor focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                </div>

                <!-- Loading State -->
                <div v-if="isLoading" class="flex flex-col items-center justify-center rounded-lg border border-gray-300 bg-white py-16 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <span class="icon-refresh animate-spin text-4xl text-brandColor"></span>
                    <p class="mt-3 text-sm text-gray-500">Loading import batches...</p>
                </div>

                <!-- Empty State -->
                <div v-else-if="filteredBatches.length === 0" class="flex flex-col items-center justify-center rounded-lg border border-gray-300 bg-white py-16 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <span class="icon-activity text-6xl text-gray-300 dark:text-gray-600"></span>
                    <p class="mt-4 text-base font-semibold text-gray-700 dark:text-gray-300">No import records found</p>
                    <p class="mt-1 text-xs text-gray-500">Leads uploaded using "Import Leads (Excel)" will appear here automatically with real-time status.</p>
                </div>

                <!-- Full-Width Batches Table with Pagination Footer -->
                <div v-else class="overflow-hidden rounded-lg border border-gray-300 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                            <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase text-gray-600 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-400">
                                <tr>
                                    <th class="px-5 py-3.5">File Name</th>
                                    <th class="px-5 py-3.5">Upload Date</th>
                                    <th class="px-5 py-3.5">Initial Pipeline</th>
                                    <th class="px-5 py-3.5 text-center">Total Leads</th>
                                    <th class="px-5 py-3.5">Current Status</th>
                                    <th class="px-5 py-3.5 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                <tr 
                                    v-for="batch in paginatedBatches" 
                                    :key="batch.id"
                                    class="hover:bg-gray-50/70 transition-all dark:hover:bg-gray-800/40"
                                >
                                    <!-- Column 1: File Name (Clickable download link) -->
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="icon-file text-xl text-green-600 dark:text-green-400"></span>
                                            <a
                                                :href="'{{ url('admin/leads/import-tracking') }}/' + batch.id + '/export'"
                                                class="font-semibold text-brandColor hover:underline cursor-pointer"
                                                :title="'Download ' + batch.file_name"
                                                target="_blank"
                                            >
                                                @{{ batch.file_name }}
                                            </a>
                                        </div>
                                    </td>

                                    <!-- Column 2: Upload Date -->
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="font-medium text-gray-900 dark:text-white">@{{ batch.created_at }}</div>
                                        <div class="text-xs text-gray-500">@{{ batch.created_at_human }}</div>
                                        <div class="text-xs text-gray-400">by @{{ batch.user_name }}</div>
                                    </td>

                                    <!-- Column 3: Initial Pipeline -->
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                            @{{ batch.initial_pipeline }}
                                        </span>
                                    </td>

                                    <!-- Column 4: Total Leads -->
                                    <td class="whitespace-nowrap px-5 py-4 text-center">
                                        <span class="inline-flex items-center justify-center rounded-md bg-gray-100 px-3 py-1 font-bold text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                            @{{ batch.total_records }}
                                        </span>
                                    </td>

                                    <!-- Column 5: Current Status (Queued, Processing, Failed, or Completed Stats) -->
                                    <td class="px-5 py-4">
                                        <div v-if="batch.status === 'processing' || batch.status === 'pending'" class="flex flex-col gap-1">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 animate-pulse w-fit">
                                                <span class="icon-refresh animate-spin text-xs"></span>
                                                @{{ batch.status === 'pending' ? 'Queued' : 'Processing...' }}
                                            </span>
                                            <span class="text-[11px] text-gray-500">
                                                Imported: <span class="font-bold text-gray-800 dark:text-gray-200">@{{ batch.created_count || 0 }}</span>
                                                <span v-if="batch.skipped_count > 0" class="text-amber-600">(@{{ batch.skipped_count }} duplicates skipped)</span>
                                            </span>
                                        </div>

                                        <div v-else-if="batch.status === 'failed'" class="flex flex-col gap-1">
                                            <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 w-fit">
                                                <span class="icon-cross text-xs"></span>
                                                Failed
                                            </span>
                                            <span v-if="batch.error_message" class="text-[11px] text-rose-600 line-clamp-1 max-w-xs" :title="batch.error_message">
                                                @{{ batch.error_message }}
                                            </span>
                                        </div>

                                        <div v-else class="flex flex-col gap-1.5">
                                            <div class="flex items-center gap-2 text-xs">
                                                <span class="inline-flex items-center rounded bg-amber-50 px-2 py-0.5 font-medium text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                                                    @{{ batch.stats.open }} Open
                                                </span>
                                                <span class="inline-flex items-center rounded bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">
                                                    @{{ batch.stats.won }} Converted
                                                </span>
                                                <span class="inline-flex items-center rounded bg-rose-50 px-2 py-0.5 font-medium text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">
                                                    @{{ batch.stats.lost }} Not Interested
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-gray-500">
                                                Conversion: <span class="font-semibold text-gray-800 dark:text-gray-200">@{{ batch.stats.win_rate }}%</span>
                                                <span v-if="batch.skipped_count > 0" class="text-amber-600 text-[10px] ml-1">(@{{ batch.skipped_count }} dups skipped)</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Column 6: Actions (View Leads link to dedicated page & Export) -->
                                    <td class="whitespace-nowrap px-5 py-4 text-left">
                                        <div class="inline-flex items-center justify-start gap-2.5">
                                            <a
                                                :href="'{{ url('admin/leads/import-tracking') }}/' + batch.id"
                                                class="inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition-colors shadow-2xs"
                                                title="View batch leads page"
                                            >
                                                <span class="icon-view text-sm"></span>
                                                View Leads
                                            </a>

                                            <a
                                                :href="'{{ url('admin/leads/import-tracking') }}/' + batch.id + '/export'"
                                                class="inline-flex items-center gap-1.5 rounded-md bg-brandColor px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90 transition-opacity shadow-2xs"
                                                title="Export batch with all custom fields"
                                                target="_blank"
                                            >
                                                <span class="icon-download text-sm"></span>
                                                Export (Excel)
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Table Footer / Pagination -->
                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 bg-white px-5 py-3 text-xs text-gray-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400">
                        <!-- Left: Showing entries -->
                        <div>
                            Showing @{{ fromEntry }} to @{{ toEntry }} of @{{ totalEntries }} entries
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
            app.component('v-lead-import-tracking-page', {
                template: '#v-lead-import-tracking-page-template',

                data() {
                    return {
                        isLoading: false,
                        batches: [],
                        searchQuery: '',
                        perPage: 10,
                        currentPage: 1,
                        perPageOptions: [10, 25, 50, 100],
                    };
                },

                computed: {
                    filteredBatches() {
                        if (!this.searchQuery) {
                            return this.batches;
                        }

                        const query = this.searchQuery.toLowerCase();
                        return this.batches.filter(batch => {
                            return (
                                (batch.file_name && batch.file_name.toLowerCase().includes(query)) ||
                                (batch.initial_pipeline && batch.initial_pipeline.toLowerCase().includes(query)) ||
                                (batch.user_name && batch.user_name.toLowerCase().includes(query))
                            );
                        });
                    },

                    totalEntries() {
                        return this.filteredBatches.length;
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

                    paginatedBatches() {
                        const start = (this.currentPage - 1) * this.perPage;
                        return this.filteredBatches.slice(start, start + this.perPage);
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
                    this.fetchBatches(true);
                },

                beforeUnmount() {
                    if (this.pollTimer) {
                        clearTimeout(this.pollTimer);
                    }
                },

                methods: {
                    fetchBatches(showLoading = false) {
                        if (showLoading) {
                            this.isLoading = true;
                        }

                        this.$axios.get("{{ route('admin.leads.import_history') }}")
                            .then(response => {
                                this.batches = response.data.batches || [];
                                this.isLoading = false;

                                // Auto-poll if any batch is currently processing or pending
                                const hasActive = this.batches.some(b => b.status === 'processing' || b.status === 'pending');
                                if (hasActive) {
                                    if (this.pollTimer) clearTimeout(this.pollTimer);
                                    this.pollTimer = setTimeout(() => {
                                        this.fetchBatches(false);
                                    }, 3000);
                                }
                            })
                            .catch(error => {
                                console.error('Failed to load import history:', error);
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
