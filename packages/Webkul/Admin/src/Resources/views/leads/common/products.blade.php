<v-product-list :data="products"></v-product-list>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-product-list-template"
    >
        <div class="flex flex-col gap-4">
            {!! view_render_event('admin.leads.create.products.form_controls.table.before') !!}

            <!-- Header Toolbar when schemes attached -->
            <div class="flex items-center justify-between" v-if="products && products.length">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Attached Schemes
                    </span>
                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-bold text-brandColor dark:bg-blue-950 dark:text-blue-300">
                        @{{ products.length }}
                    </span>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-brandColor hover:underline cursor-pointer"
                    @click="openSchemeModal"
                >
                    <i class="icon-add text-xs"></i>
                    Add Scheme
                </button>
            </div>

            <div class="block w-full overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                <!-- Table of Attached Schemes -->
                <x-admin::table class="w-full !table-auto min-w-[1100px]">
                    {!! view_render_event('admin.leads.create.products.form_controls.table.head.before') !!}

                    <!-- Table Head -->
                    <x-admin::table.thead>
                        <x-admin::table.thead.tr>
                            <x-admin::table.th class="w-[300px] min-w-[280px]">
                                Scheme Name
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[150px]">
                                Partner Name
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[130px] text-right">
                                Chit Value (₹)
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[120px] text-center">
                                Chit Type
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[130px] text-center">
                                Auction Method
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[120px] text-center">
                                Start Date
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[140px] text-right">
                                Max Ceiling (%)
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[140px] text-right">
                                Min Ceiling (%)
                            </x-admin::table.th>

                            <x-admin::table.th class="w-[60px] text-right">
                                Action
                            </x-admin::table.th>
                        </x-admin::table.thead.tr>
                    </x-admin::table.thead>

                    {!! view_render_event('admin.leads.create.products.form_controls.table.head.after') !!}

                    {!! view_render_event('admin.leads.create.products.form_controls.table.body.before') !!}

                    <!-- Table Body -->
                    <x-admin::table.tbody>
                        {!! view_render_event('admin.leads.create.products.form_controls.table.body.product_item.before') !!}

                        <template v-if="products && products.length">
                            <tr 
                                v-for="(product, index) in products"
                                :key="index"
                                class="border-b border-gray-200 hover:bg-gray-50/50 dark:border-gray-800 dark:hover:bg-gray-900/50"
                            >
                                <!-- Scheme Name & Hidden Inputs -->
                                <td class="whitespace-nowrap px-6 py-4 w-[300px] min-w-[280px]">
                                    <div class="font-semibold text-gray-900 dark:text-white">
                                        @{{ product.name || '-' }}
                                    </div>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span v-if="product.auura_scheme_id" class="text-xs font-mono text-gray-500">
                                            ID: @{{ product.auura_scheme_id }}
                                        </span>
                                        <span v-if="product.auura_assignment_id" class="inline-flex items-center gap-1 rounded bg-emerald-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            <i class="icon-done text-[9px]"></i>
                                            @{{ product.auura_assignment_id }}
                                        </span>
                                    </div>

                                    <!-- Form Inputs for Submission -->
                                    <input type="hidden" :name="product.id ? `products[${product.id}][product_id]` : `products[product_${index}][product_id]`" :value="product.product_id" />
                                    <input type="hidden" :name="product.id ? `products[${product.id}][name]` : `products[product_${index}][name]`" :value="product.name" />
                                    <input type="hidden" :name="product.id ? `products[${product.id}][quantity]` : `products[product_${index}][quantity]`" :value="product.quantity || 1" />
                                    <input type="hidden" :name="product.id ? `products[${product.id}][price]` : `products[product_${index}][price]`" :value="product.price || product.chit_value || 0" />
                                    <input type="hidden" :name="product.id ? `products[${product.id}][amount]` : `products[product_${index}][amount]`" :value="product.price || product.chit_value || 0" />
                                    <input type="hidden" :name="product.id ? `products[${product.id}][auura_assignment_id]` : `products[product_${index}][auura_assignment_id]`" :value="product.auura_assignment_id || ''" />
                                </td>

                                <!-- Partner Name -->
                                <td class="whitespace-nowrap px-6 py-4 text-gray-800 dark:text-gray-200">
                                    @{{ product.partner_name || '--' }}
                                </td>

                                <!-- Chit Value -->
                                <td class="whitespace-nowrap px-6 py-4 text-right font-medium font-mono text-emerald-700 dark:text-emerald-400">
                                    ₹@{{ Number(product.chit_value || product.price || 0).toLocaleString('en-IN') }}
                                </td>

                                <!-- Chit Type -->
                                <td class="whitespace-nowrap px-6 py-4 text-center text-gray-800 dark:text-gray-200">
                                    @{{ product.chit_type || '--' }}
                                </td>

                                <!-- Auction Method -->
                                <td class="whitespace-nowrap px-6 py-4 text-center text-gray-800 dark:text-gray-200">
                                    @{{ product.auction_method || '--' }}
                                </td>

                                <!-- Start Date -->
                                <td class="whitespace-nowrap px-6 py-4 text-center text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                    @{{ product.start_date || '--' }}
                                </td>

                                <!-- Max Ceiling (%) -->
                                <td class="whitespace-nowrap px-6 py-4 text-right text-gray-800 dark:text-gray-200">
                                    @{{ product.max_ceiling_value ? (parseFloat(product.max_ceiling_value) + '%') : '--' }}
                                </td>

                                <!-- Min Ceiling (%) -->
                                <td class="whitespace-nowrap px-6 py-4 text-right text-gray-800 dark:text-gray-200">
                                    @{{ product.min_ceiling_value ? (parseFloat(product.min_ceiling_value) + '%') : '--' }}
                                </td>

                                <!-- Action -->
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <i
                                        @click="removeProduct(index)"
                                        class="icon-delete cursor-pointer text-2xl text-gray-600 hover:text-red-500 transition-colors"
                                        title="Remove Scheme"
                                    ></i>
                                </td>
                            </tr>
                        </template>

                        <tr v-else class="border-b border-gray-300 last:border-b-0 dark:border-gray-800">
                            <td colspan="9" class="p-8 text-center bg-gray-50/40 dark:bg-gray-900/20">
                                <div class="flex flex-col items-center justify-center gap-3 py-6">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-brandColor dark:bg-blue-950 dark:text-blue-300">
                                        <span class="icon-product text-2xl"></span>
                                    </div>
                                    <div class="flex flex-col items-center gap-1">
                                        <p class="text-sm font-semibold text-gray-800 dark:text-white">
                                            No schemes attached yet
                                        </p>
                                        <p class="text-xs text-gray-500 max-w-md">
                                            <span v-if="!isChitPipeline">There are no specific schemes for the @{{ pipelineName || 'current' }} pipeline. Schemes for this pipeline will be available in an upcoming release.</span>
                                            <span v-else>Scheme attachment is optional. Click below to search and attach active chit schemes to this lead.</span>
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        class="secondary-button mt-1 inline-flex items-center gap-2 !px-4 !py-2 text-xs font-semibold text-brandColor border-brandColor/40 hover:bg-brandColor hover:text-white transition-all shadow-sm cursor-pointer"
                                        @click="openSchemeModal"
                                    >
                                        <i class="icon-add text-base"></i>
                                        Add Scheme
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {!! view_render_event('admin.leads.create.products.form_controls.table.body.product_item.after') !!}
                    </x-admin::table.tbody>

                    {!! view_render_event('admin.leads.create.products.form_controls.table.body.after') !!}
                </x-admin::table>
            </div>

            {!! view_render_event('admin.leads.create.products.form_controls.table.after') !!}

            <!-- Centered Add Scheme Button (when schemes are attached) -->
            <div class="flex items-center justify-center pt-1" v-if="products && products.length">
                <button
                    type="button"
                    class="secondary-button inline-flex items-center gap-2 !px-5 !py-2 text-xs font-semibold text-brandColor border border-brandColor/30 rounded-lg hover:bg-brandColor hover:text-white transition-all shadow-sm cursor-pointer"
                    @click="openSchemeModal"
                >
                    <i class="icon-add text-base"></i>
                    Add Another Scheme
                </button>
            </div>

            <!-- Scheme Selection Modal -->
            <x-admin::modal ref="schemeModal" size="extra-large">
                <x-slot:header>
                    <div class="flex items-center gap-2">
                        <span class="icon-product text-2xl text-brandColor"></span>
                        <div class="flex flex-col">
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Select Schemes
                            </h3>
                            <span class="text-xs text-gray-500">
                                <span v-if="isChitPipeline">Search and select chit schemes to attach to this lead</span>
                                <span v-else>Scheme management for the @{{ pipelineName || 'current' }} pipeline</span>
                            </span>
                        </div>
                    </div>
                </x-slot>

                <x-slot:content>
                    <!-- Non-Chit Pipeline Notice (Loans, Insurance, etc.) -->
                    <div v-if="!isChitPipeline" class="flex flex-col items-center justify-center py-12 px-4 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 mb-3 shadow-xs">
                            <span class="icon-product text-3xl"></span>
                        </div>
                        <h4 class="text-base font-bold text-gray-900 dark:text-white">
                            There are no specific schemes for this pipeline.
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 max-w-sm leading-relaxed">
                            Schemes for the <strong>@{{ pipelineName || 'current' }}</strong> pipeline are not available in this release. Specific schemes for this pipeline will be available in an upcoming release.
                        </p>
                    </div>

                    <!-- Chit Pipeline Schemes Content -->
                    <div v-else class="flex flex-col gap-4" @keydown.enter.prevent.stop="submitSearch">
                        <!-- Search Bar (Searches Name, Partner, Chit Value, Chit Type, Auction Method) -->
                        <div class="relative flex items-center">
                            <input
                                type="text"
                                v-model="searchQuery"
                                @input="onSearchInput"
                                @keydown.enter.prevent.stop="submitSearch"
                                placeholder="Search by Scheme Name, Partner Name, Chit Value (₹), Chit Type, Auction Method... (Press Enter to search)"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-brandColor focus:outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-white"
                            />
                            <span class="absolute right-3 flex items-center">
                                <span v-if="isLoading" class="icon-spinner text-lg animate-spin text-brandColor"></span>
                                <span v-else class="icon-search text-lg text-gray-400 cursor-pointer" @click="submitSearch"></span>
                            </span>
                        </div>

                        <!-- Schemes Table in Modal -->
                        <div class="max-h-[380px] overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-800">
                            <table class="w-full text-left text-xs">
                                <thead class="sticky top-0 bg-gray-50 text-gray-600 dark:bg-gray-900 dark:text-gray-300 border-b border-gray-200 dark:border-gray-800">
                                    <tr>
                                        <th class="px-3 py-2.5 font-bold">Scheme Name</th>
                                        <th class="px-3 py-2.5 font-bold">Partner Name</th>
                                        <th class="px-3 py-2.5 font-bold text-right">Chit Value (₹)</th>
                                        <th class="px-3 py-2.5 font-bold text-center">Chit Type</th>
                                        <th class="px-3 py-2.5 font-bold text-center">Auction Method</th>
                                        <th class="px-3 py-2.5 font-bold text-center">Start Date</th>
                                        <th class="px-3 py-2.5 font-bold text-right">Max Ceiling (%)</th>
                                        <th class="px-3 py-2.5 font-bold text-right">Min Ceiling (%)</th>
                                        <th class="px-3 py-2.5 font-bold text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr
                                        v-for="scheme in availableSchemes"
                                        :key="scheme.id"
                                        class="hover:bg-blue-50/50 dark:hover:bg-gray-800/50 transition-colors"
                                        :class="{ 'bg-blue-50/70 dark:bg-blue-950/20': isSelected(scheme) }"
                                    >
                                        <td class="px-3 py-2.5 font-medium text-gray-900 dark:text-white">
                                            @{{ scheme.name }}
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                            @{{ scheme.partner_name || '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-700 dark:text-emerald-400">
                                            ₹@{{ Number(scheme.chit_value || scheme.price || 0).toLocaleString('en-IN') }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-300">
                                            @{{ scheme.chit_type || '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-300">
                                            @{{ scheme.auction_method || '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                            @{{ scheme.start_date || '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-mono text-gray-700 dark:text-gray-300">
                                            @{{ scheme.max_ceiling_value ? (parseFloat(scheme.max_ceiling_value) + '%') : '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-mono text-gray-700 dark:text-gray-300">
                                            @{{ scheme.min_ceiling_value ? (parseFloat(scheme.min_ceiling_value) + '%') : '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <button
                                                type="button"
                                                class="rounded px-2.5 py-1 text-xs font-semibold transition-colors cursor-pointer"
                                                :class="isSelected(scheme) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-brandColor text-white hover:opacity-90'"
                                                @click="toggleScheme(scheme)"
                                            >
                                                @{{ isSelected(scheme) ? '✓ Added' : '+ Add' }}
                                            </button>
                                        </td>
                                    </tr>

                                    <tr v-if="! isLoading && availableSchemes.length === 0">
                                        <td colspan="9" class="px-4 py-8 text-center text-gray-400">
                                            No matching schemes found.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- 5 Items per Page Pagination Controls -->
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-xs text-gray-500">
                                Showing @{{ pagination.from || 0 }} to @{{ pagination.to || 0 }} of @{{ pagination.total || 0 }} schemes
                            </span>

                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    class="rounded border border-gray-300 px-2.5 py-1 text-xs text-gray-600 disabled:opacity-40 hover:bg-gray-100 dark:border-gray-800 dark:text-gray-300 cursor-pointer"
                                    :disabled="pagination.current_page <= 1 || isLoading"
                                    @click="changePage(pagination.current_page - 1)"
                                >
                                    Previous
                                </button>
                                <span class="px-2 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Page @{{ pagination.current_page }} of @{{ pagination.last_page || 1 }}
                                </span>
                                <button
                                    type="button"
                                    class="rounded border border-gray-300 px-2.5 py-1 text-xs text-gray-600 disabled:opacity-40 hover:bg-gray-100 dark:border-gray-800 dark:text-gray-300 cursor-pointer"
                                    :disabled="pagination.current_page >= pagination.last_page || isLoading"
                                    @click="changePage(pagination.current_page + 1)"
                                >
                                    Next
                                </button>
                            </div>
                        </div>
                    </div>
                </x-slot>

                <x-slot:footer>
                    <div class="flex items-center justify-between w-full">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-300">
                            @{{ products.length }} scheme(s) attached
                        </span>

                        <button
                            type="button"
                            class="primary-button"
                            @click="$refs.schemeModal.close()"
                        >
                            Done
                        </button>
                    </div>
                </x-slot>
            </x-admin::modal>
        </div>
    </script>

    <script type="module">
        app.component('v-product-list', {
            template: '#v-product-list-template',

            props: ['data'],

            data() {
                return {
                    products: Array.isArray(this.data) ? [...this.data] : (typeof this.data === 'string' ? JSON.parse(this.data || '[]') : []),
                    availableSchemes: [],
                    searchQuery: '',
                    isLoading: false,
                    pagination: {
                        current_page: 1,
                        last_page: 1,
                        total: 0,
                        from: 0,
                        to: 0,
                    },
                    debounceTimeout: null,
                };
            },

            watch: {
                data: {
                    handler(newVal) {
                        if (newVal) {
                            this.products = Array.isArray(newVal) ? [...newVal] : (typeof newVal === 'string' ? JSON.parse(newVal || '[]') : []);
                        }
                    },
                    deep: true,
                    immediate: true,
                },
            },

            mounted() {
                if (this.data && (! this.products || ! this.products.length)) {
                    this.products = Array.isArray(this.data) ? [...this.data] : (typeof this.data === 'string' ? JSON.parse(this.data || '[]') : []);
                }
            },

            computed: {
                isChitPipeline() {
                    @if (isset($lead) && $lead?->pipeline)
                        const name = @json(strtolower($lead->pipeline->name ?? ''));
                        return name.includes('chit');
                    @endif

                    const pipelineSelect = document.querySelector('[name="lead_pipeline_id"]');
                    if (pipelineSelect && pipelineSelect.options && pipelineSelect.selectedIndex >= 0) {
                        const text = (pipelineSelect.options[pipelineSelect.selectedIndex]?.text || '').toLowerCase();
                        if (text) {
                            return text.includes('chit');
                        }
                    }

                    return true;
                },

                pipelineName() {
                    @if (isset($lead) && $lead?->pipeline)
                        return @json($lead->pipeline->name ?? '');
                    @endif

                    const pipelineSelect = document.querySelector('[name="lead_pipeline_id"]');
                    if (pipelineSelect && pipelineSelect.options && pipelineSelect.selectedIndex >= 0) {
                        return pipelineSelect.options[pipelineSelect.selectedIndex]?.text || '';
                    }

                    return '';
                },
            },

            methods: {
                openSchemeModal() {
                    this.$refs.schemeModal.open();
                    this.searchQuery = '';
                    if (this.isChitPipeline) {
                        this.fetchSchemes(1, true);
                    }
                },

                fetchSchemes(page = 1, sync = false) {
                    if (! this.isChitPipeline) {
                        this.availableSchemes = [];
                        return;
                    }

                    this.isLoading = true;

                    const params = {
                        query: this.searchQuery,
                        page: page,
                        limit: 5,
                    };

                    @if (isset($lead) && $lead?->lead_pipeline_id)
                        params.pipeline_id = @json($lead->lead_pipeline_id);
                        params.lead_id = @json($lead->id);
                    @else
                        const pipelineSelect = document.querySelector('[name="lead_pipeline_id"]');
                        if (pipelineSelect && pipelineSelect.value) {
                            params.pipeline_id = pipelineSelect.value;
                        }
                    @endif

                    if (sync) {
                        params.sync = 1;
                    }

                    this.$axios.get("{{ route('admin.products.search') }}", { params })
                    .then(response => {
                        const resData = response.data;
                        this.availableSchemes = resData.data || [];
                        
                        if (resData.meta) {
                            this.pagination = {
                                current_page: resData.meta.current_page,
                                last_page: resData.meta.last_page,
                                total: resData.meta.total,
                                from: resData.meta.from,
                                to: resData.meta.to,
                            };
                        } else {
                            this.pagination = {
                                current_page: page,
                                last_page: 1,
                                total: this.availableSchemes.length,
                                from: this.availableSchemes.length ? 1 : 0,
                                to: this.availableSchemes.length,
                            };
                        }
                    })
                    .catch(error => {
                        console.error('Failed to fetch schemes:', error);
                        this.availableSchemes = [];
                    })
                    .finally(() => {
                        this.isLoading = false;
                    });
                },

                submitSearch() {
                    if (! this.isChitPipeline) return;
                    clearTimeout(this.debounceTimeout);
                    this.fetchSchemes(1);
                },

                onSearchInput() {
                    if (! this.isChitPipeline) return;
                    clearTimeout(this.debounceTimeout);
                    this.debounceTimeout = setTimeout(() => {
                        this.fetchSchemes(1);
                    }, 350);
                },

                changePage(page) {
                    if (! this.isChitPipeline) return;
                    if (page < 1 || page > this.pagination.last_page) {
                        return;
                    }
                    this.fetchSchemes(page);
                },

                isSelected(scheme) {
                    return this.products.some(p => p.product_id === scheme.id);
                },

                toggleScheme(scheme) {
                    const existingIndex = this.products.findIndex(p => p.product_id === scheme.id);

                    if (existingIndex > -1) {
                        this.products.splice(existingIndex, 1);
                    } else {
                        this.products.push({
                            product_id: scheme.id,
                            name: scheme.name,
                            partner_name: scheme.partner_name,
                            chit_value: scheme.chit_value,
                            chit_type: scheme.chit_type,
                            auction_method: scheme.auction_method,
                            start_date: scheme.start_date,
                            max_ceiling_value: scheme.max_ceiling_value,
                            min_ceiling_value: scheme.min_ceiling_value,
                            auura_scheme_id: scheme.auura_scheme_id,
                            quantity: 1,
                            price: scheme.price || scheme.chit_value || 0,
                            amount: scheme.price || scheme.chit_value || 0,
                        });
                    }
                },

                removeProduct(index) {
                    this.products.splice(index, 1);
                },
            },
        });
    </script>
@endPushOnce