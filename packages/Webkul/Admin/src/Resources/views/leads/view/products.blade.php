{!! view_render_event('admin.leads.view.products.before', ['lead' => $lead]) !!}

<v-lead-products></v-lead-products>

{!! view_render_event('admin.leads.view.products.after', ['lead' => $lead]) !!}

@php
    $formattedLeadProducts = $lead->products->map(function ($leadProduct) {
        $product = $leadProduct->product;
        return [
            'id' => $leadProduct->id,
            'lead_id' => $leadProduct->lead_id,
            'product_id' => $leadProduct->product_id,
            'name' => $leadProduct->name ?? $product?->name,
            'partner_name' => $product?->partner_name,
            'chit_value' => $product?->chit_value,
            'chit_type' => $product?->chit_type,
            'auction_method' => $product?->auction_method,
            'start_date' => $product?->start_date ? \Carbon\Carbon::parse($product->start_date)->format('d M Y') : null,
            'max_ceiling_value' => $product?->max_ceiling_value,
            'min_ceiling_value' => $product?->min_ceiling_value,
            'quantity' => $leadProduct->quantity ?? 1,
            'price' => $leadProduct->price ?? $product?->chit_value ?? 0,
            'amount' => $leadProduct->amount ?? $product?->chit_value ?? 0,
            'is_new' => false,
        ];
    });
@endphp

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-lead-products-template"
    >
        <div class="flex flex-col gap-4 p-3">
            {!! view_render_event('admin.leads.view.products.table.before', ['lead' => $lead]) !!}

            <!-- Header Toolbar when schemes attached -->
            <div class="flex items-center justify-between" v-if="products && products.length">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        Attached Schemes
                    </span>
                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-bold text-brandColor dark:bg-blue-950 dark:text-blue-300">
                        @{{ products.length }}
                    </span>
                    <!-- <span
                        v-if="isWon"
                        class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 shadow-2xs"
                        title="Schemes are locked and cannot be added or removed because this lead is in the Won stage."
                    >
                        <i class="icon-lock text-[10px]"></i>
                        Locked (Lead Won)
                    </span> -->
                </div>

                <button
                    v-if="!isClosed"
                    type="button"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-brandColor hover:underline cursor-pointer"
                    @click="openSchemeModal"
                >
                    <i class="icon-add text-xs"></i>
                    Add Scheme
                </button>
            </div>

            <!-- Table of Attached Schemes -->
            <div class="block w-full overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800" v-if="products && products.length">
                <x-admin::table class="w-full !table-auto min-w-[1000px]">
                    {!! view_render_event('admin.leads.view.products.table.table_head.before', ['lead' => $lead]) !!}

                    <!-- Table Head -->
                    <x-admin::table.thead>
                        <x-admin::table.thead.tr>
                            <x-admin::table.th class="min-w-[220px]">
                                Scheme Name
                            </x-admin::table.th>

                            <x-admin::table.th class="min-w-[140px]">
                                Partner Name
                            </x-admin::table.th>

                            <x-admin::table.th class="text-right min-w-[130px]">
                                Chit Value (₹)
                            </x-admin::table.th>

                            <x-admin::table.th class="text-center min-w-[110px]">
                                Chit Type
                            </x-admin::table.th>

                            <x-admin::table.th class="text-center min-w-[120px]">
                                Auction Method
                            </x-admin::table.th>

                            <x-admin::table.th class="text-center min-w-[120px]">
                                Start Date
                            </x-admin::table.th>

                            <x-admin::table.th class="text-center min-w-[160px]">
                                Assignment ID
                            </x-admin::table.th>

                            <x-admin::table.th class="text-right min-w-[80px]">
                                Action
                            </x-admin::table.th>
                        </x-admin::table.thead.tr>
                    </x-admin::table.thead>

                    {!! view_render_event('admin.leads.view.products.table.table_head.after', ['lead' => $lead]) !!}

                    {!! view_render_event('admin.leads.view.products.table.table_body.before', ['lead' => $lead]) !!}

                    <!-- Table Body -->
                    <x-admin::table.tbody>
                        <tr 
                            v-for="(product, index) in products"
                            :key="index"
                            class="border-b border-gray-200 align-middle hover:bg-gray-50/50 dark:border-gray-800 dark:hover:bg-gray-900/50 text-xs"
                        >
                            <!-- Scheme Name & Auura ID -->
                            <x-admin::table.td class="!px-4 min-w-[220px]">
                                <div>
                                    <a 
                                        :href="'/admin/products/view/' + product.product_id"
                                        class="font-semibold text-brandColor hover:underline text-sm"
                                        title="View Scheme Details"
                                    >
                                        @{{ product.name || '-' }}
                                    </a>
                                    <div v-if="product.auura_scheme_id" class="text-xs font-mono text-gray-500 mt-0.5">
                                        ID: @{{ product.auura_scheme_id }}
                                    </div>
                                </div>
                            </x-admin::table.td>

                            <!-- Partner Name -->
                            <x-admin::table.td class="!px-4 text-gray-800 dark:text-gray-200 min-w-[140px]">
                                @{{ product.partner_name || '--' }}
                            </x-admin::table.td>

                            <!-- Chit Value -->
                            <x-admin::table.td class="!px-4 text-right font-medium font-mono text-emerald-700 dark:text-emerald-400 min-w-[130px]">
                                ₹@{{ Number(product.chit_value || product.price || 0).toLocaleString('en-IN') }}
                            </x-admin::table.td>

                            <!-- Chit Type -->
                            <x-admin::table.td class="!px-4 text-center text-gray-800 dark:text-gray-200 min-w-[110px]">
                                @{{ product.chit_type || '--' }}
                            </x-admin::table.td>

                            <!-- Auction Method -->
                            <x-admin::table.td class="!px-4 text-center text-gray-800 dark:text-gray-200 min-w-[120px]">
                                @{{ product.auction_method || '--' }}
                            </x-admin::table.td>

                            <!-- Start Date -->
                            <x-admin::table.td class="!px-4 text-center text-gray-800 dark:text-gray-200 whitespace-nowrap min-w-[120px]">
                                @{{ product.start_date || '--' }}
                            </x-admin::table.td>

                            <!-- Assignment ID -->
                            <x-admin::table.td class="!px-4 text-center min-w-[160px]">
                                <span v-if="product.auura_assignment_id" class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 font-mono text-xs font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800" title="Auura Assignment ID">
                                    <i class="icon-done text-[10px]"></i>
                                    @{{ product.auura_assignment_id }}
                                </span>
                                <span v-else-if="product.auura_scheme_id" class="inline-flex items-center rounded bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200">
                                    ⏳ Pending Won Stage
                                </span>
                                <span v-else class="text-xs text-gray-400">
                                    --
                                </span>
                            </x-admin::table.td>

                            <!-- Action -->
                            <x-admin::table.td class="!px-4 text-right whitespace-nowrap min-w-[80px]">
                                <div class="flex items-center justify-end gap-2">
                                    <a 
                                        :href="'/admin/products/view/' + product.product_id"
                                        class="text-gray-500 hover:text-brandColor text-base p-1"
                                        title="View Scheme Details"
                                    >
                                        <i class="icon-eye"></i>
                                    </a>
                                    <i
                                        v-if="!isClosed"
                                        @click="removeProduct(product)"
                                        class="cursor-pointer icon-delete text-gray-400 hover:text-red-500 text-lg p-1 transition-colors"
                                        title="Detach Scheme"
                                    ></i>
                                </div>
                            </x-admin::table.td>
                        </tr>
                    </x-admin::table.tbody>
                    {!! view_render_event('admin.leads.view.products.table.table_body.after', ['lead' => $lead]) !!}
                </x-admin::table>
            </div>
            
            {!! view_render_event('admin.leads.view.products.table.after', ['lead' => $lead]) !!}

            <!-- Bottom Add Another Scheme Button -->
            <div v-if="products && products.length && !isClosed">
                <button
                    type="button"
                    class="flex max-w-max items-center gap-2 text-brandColor font-semibold text-xs hover:underline cursor-pointer"
                    @click="openSchemeModal"
                >
                    <i class="icon-add text-sm !text-brandColor"></i>
                    Attach Another Scheme
                </button>
            </div>

            <!-- Empty State (Image 2 style) -->
            <div v-else-if="!products || !products.length" class="rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-900/20 p-8 text-center">
                <div class="flex flex-col items-center justify-center gap-3 py-6">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-brandColor dark:bg-blue-950 dark:text-blue-300">
                        <span class="icon-product text-2xl"></span>
                    </div>
                    <div class="flex flex-col items-center gap-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">
                            No schemes attached yet
                        </p>
                        <p class="text-xs text-gray-500 max-w-md">
                            <span v-if="isClosed">Schemes are locked and cannot be assigned because this lead is in the @{{ closedStageName || 'closed' }} stage.</span>
                            <span v-else-if="!isChitPipeline">There are no specific schemes for the @{{ pipelineName }} pipeline. Schemes for this pipeline will be available in an upcoming release.</span>
                            <span v-else>Scheme attachment is optional. Click below to search and attach active chit schemes to this lead.</span>
                        </p>
                    </div>
                    <button
                        v-if="!isClosed"
                        type="button"
                        class="secondary-button mt-1 inline-flex items-center gap-2 !px-4 !py-2 text-xs font-semibold text-brandColor border-brandColor/40 hover:bg-brandColor hover:text-white transition-all shadow-sm cursor-pointer"
                        @click="openSchemeModal"
                    >
                        <i class="icon-add text-base"></i>
                        Add Scheme
                    </button>
                </div>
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
                                <span v-else>Scheme management for the @{{ pipelineName }} pipeline</span>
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
                            Schemes for the <strong>@{{ pipelineName }}</strong> pipeline are not available in this release. Specific schemes for this pipeline will be available in an upcoming release.
                        </p>
                    </div>

                    <!-- Chit Pipeline Schemes Content -->
                    <div v-else class="flex flex-col gap-4" @keydown.enter.prevent.stop="submitSearch">
                        <!-- Search Bar -->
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
        app.component('v-lead-products', {
            template: '#v-lead-products-template',

            props: ['data'],

            data() {
                const raw = @json($lead->products) || [];
                const stageCode = @json(strtolower($lead->stage?->code ?? ''));
                const stageName = @json($lead->stage?->name ?? '');
                const pipelineName = @json($lead->pipeline?->name ?? 'Default');
                const isChitPipeline = Boolean(@json(str_contains(strtolower($lead->pipeline?->name ?? ''), 'chit')));

                return {
                    products: Array.isArray(raw) ? raw.filter(p => ! ! p.product_id) : [],
                    isClosed: ['won', 'lost'].includes(stageCode),
                    closedStageName: stageName,
                    pipelineName: pipelineName,
                    isChitPipeline: isChitPipeline,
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

            computed: {
                selectedProductIds() {
                    return this.products
                        .map((product) => product.product_id)
                        .filter((productId) => ! ! productId);
                },
            },

            mounted() {
                this.$emitter.on('lead-stage-updated', (stage) => {
                    if (stage && stage.code) {
                        const code = stage.code.toLowerCase();
                        this.isClosed = ['won', 'lost'].includes(code);
                        this.closedStageName = stage.name || stage.code;
                    }
                    if (this.isClosed && (!this.products || !this.products.length)) {
                        this.fetchLeadProducts();
                    }
                });

                this.$emitter.on('refresh-lead-products', () => {
                    this.fetchLeadProducts();
                });

                this.$emitter.on('lead-products-updated', (products) => {
                    if (Array.isArray(products) && products.length > 0) {
                        this.products = products.filter(p => ! ! p.product_id);
                    }
                });

                this.$emitter.on('lead-product-added', (product) => {
                    if (!product || !product.product_id) return;
                    const exists = this.products.some(p => p.product_id === product.product_id || p.id === product.id);
                    if (!exists) {
                        this.products.push(product);
                    }
                });

                this.$emitter.on('auura-enquiry-status-updated', (payload) => {
                    if (payload.products && Array.isArray(payload.products)) {
                        this.products = payload.products.filter(p => ! ! p.product_id);
                    } else if (payload.assigned_product && payload.assigned_product.product_id) {
                        const exists = this.products.some(p => p.product_id === payload.assigned_product.product_id || p.id === payload.assigned_product.id);
                        if (!exists) {
                            this.products.push(payload.assigned_product);
                        }
                    }
                });
            },

            methods: {
                openSchemeModal() {
                    if (this.isClosed) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Cannot assign schemes to a lead that is in the ' + (this.closedStageName || 'closed') + ' stage.',
                        });
                        return;
                    }

                    this.$refs.schemeModal.open();
                    this.searchQuery = '';
                    if (this.isChitPipeline) {
                        this.fetchSchemes(1, true);
                    }
                },

                onSearchInput() {
                    if (! this.isChitPipeline) return;
                    clearTimeout(this.debounceTimeout);
                    this.debounceTimeout = setTimeout(() => {
                        this.fetchSchemes(1);
                    }, 300);
                },

                submitSearch() {
                    if (! this.isChitPipeline) return;
                    clearTimeout(this.debounceTimeout);
                    this.fetchSchemes(1);
                },

                changePage(page) {
                    if (! this.isChitPipeline) return;
                    if (page >= 1 && page <= this.pagination.last_page) {
                        this.fetchSchemes(page);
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
                        pipeline_id: @json($lead->lead_pipeline_id),
                        lead_id: @json($lead->id),
                    };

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

                isSelected(scheme) {
                    if (!this.products || !this.products.length) return false;
                    return this.products.some(p => 
                        p.product_id == scheme.id || 
                        p.id == scheme.id || 
                        (scheme.auura_scheme_id && (p.auura_scheme_id == scheme.auura_scheme_id || p.product_id == scheme.auura_scheme_id))
                    );
                },

                toggleScheme(scheme) {
                    if (this.isSelected(scheme)) {
                        const attached = this.products.find(p => 
                            p.product_id == scheme.id || 
                            p.id == scheme.id || 
                            (scheme.auura_scheme_id && (p.auura_scheme_id == scheme.auura_scheme_id || p.product_id == scheme.auura_scheme_id))
                        );
                        if (attached) {
                            this.removeProduct(attached);
                        }
                    } else {
                        this.attachScheme(scheme);
                    }
                },

                attachScheme(scheme) {
                    if (this.isClosed) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Cannot assign schemes to a lead that is in the ' + (this.closedStageName || 'closed') + ' stage.',
                        });
                        return;
                    }

                    const price = parseFloat(scheme.chit_value || scheme.price || 0);

                    this.$axios.post('{{ route('admin.leads.product.add', $lead->id) }}', {
                        _method: 'PUT',
                        product_id: scheme.id,
                        name: scheme.name,
                        price: price,
                        quantity: 1,
                        amount: price,
                        partner_name: scheme.partner_name || null,
                        chit_type: scheme.chit_type || null,
                        auction_method: scheme.auction_method || null,
                        chit_value: scheme.chit_value || null,
                        start_date: scheme.start_date || null,
                        auura_scheme_id: scheme.auura_scheme_id || null,
                    })
                    .then(response => {
                        const newProduct = {
                            id: response.data.data.id,
                            product_id: scheme.id,
                            name: scheme.name,
                            price: price,
                            quantity: 1,
                            amount: price,
                            partner_name: scheme.partner_name || null,
                            chit_type: scheme.chit_type || null,
                            auction_method: scheme.auction_method || null,
                            chit_value: scheme.chit_value || null,
                            start_date: scheme.start_date || null,
                            auura_scheme_id: scheme.auura_scheme_id || null,
                            auura_assignment_id: response.data.data.auura_assignment_id || null,
                        };

                        if (!this.products) this.products = [];
                        const exists = this.products.some(p => 
                            (p.product_id && (p.product_id == scheme.id || (scheme.auura_scheme_id && p.auura_scheme_id == scheme.auura_scheme_id))) || 
                            p.id == response.data.data.id
                        );
                        if (!exists) {
                            this.products.push(newProduct);
                        } else {
                            const idx = this.products.findIndex(p => 
                                (p.product_id && (p.product_id == scheme.id || (scheme.auura_scheme_id && p.auura_scheme_id == scheme.auura_scheme_id))) || 
                                p.id == response.data.data.id
                            );
                            if (idx !== -1) {
                                this.products[idx] = newProduct;
                            }
                        }

                        this.$emitter.emit('lead-products-updated', this.products);
                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message || 'Scheme attached successfully.' });
                    })
                    .catch(error => {
                        console.error('Error attaching scheme:', error);
                        const msg = error.response?.data?.message || 'Failed to attach scheme.';
                        this.$emitter.emit('add-flash', { type: 'error', message: msg });
                    });
                },

                fetchLeadProducts() {
                    this.$axios.get("{{ route('admin.leads.view', $lead->id) }}", {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(response => {
                        if (response.data && response.data.data && Array.isArray(response.data.data.products)) {
                            this.products = response.data.data.products;
                        }
                    })
                    .catch(() => {});
                },

                removeProduct(product) {
                    if (this.isClosed) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Cannot remove schemes from a lead that is in the ' + (this.closedStageName || 'closed') + ' stage.',
                        });
                        return;
                    }

                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            this.$axios.post('{{ route('admin.leads.product.remove', $lead->id) }}', {
                                _method: 'DELETE',
                                product_id: product.product_id,
                            })
                            .then(response => {
                                const index = this.products.findIndex(p => p.product_id == product.product_id);
                                if (index !== -1) {
                                    this.products.splice(index, 1);
                                }
                                this.$emitter.emit('lead-products-updated', this.products);
                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message || 'Scheme detached successfully.' });
                            })
                            .catch(error => {
                                console.error('Error removing scheme:', error);
                                const msg = error.response?.data?.message || 'Failed to remove scheme.';
                                this.$emitter.emit('add-flash', { type: 'error', message: msg });
                            });
                        },
                    });
                },
            }
        });
    </script>
@endPushOnce

