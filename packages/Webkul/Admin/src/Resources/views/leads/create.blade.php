<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.leads.create.title')
    </x-slot>

    {!! view_render_event('admin.leads.create.form.before') !!}

    <!-- Create Lead Form -->
    <form
        action="{{ route('admin.leads.store') }}"
        method="POST"
        id="lead-create-form"
        enctype="multipart/form-data"
    >
        @csrf

        <div class="flex flex-col gap-4">
            <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                <div class="flex flex-col gap-2">
                    <x-admin::breadcrumbs name="leads.create" />

                    <div class="text-xl font-bold dark:text-white">
                        @lang('admin::app.leads.create.title')
                    </div>
                </div>

                {!! view_render_event('admin.leads.create.save_button.before') !!}

                <div class="flex items-center gap-x-2.5">
                    <!-- Save button for person -->
                    <div class="flex items-center gap-x-2.5">
                        {!! view_render_event('admin.leads.create.form_buttons.before') !!}

                        <button
                            type="submit"
                            class="primary-button"
                        >
                            @lang('admin::app.leads.create.save-btn')
                        </button>

                        {!! view_render_event('admin.leads.create.form_buttons.after') !!}
                    </div>
                </div>

                {!! view_render_event('admin.leads.create.save_button.after') !!}
            </div>

            @if (request('stage_id'))
                <input
                    type="hidden"
                    id="lead_pipeline_stage_id"
                    name="lead_pipeline_stage_id"
                    value="{{ request('stage_id') }}"
                />
            @endif

            @if (! empty($pipeline))
                <input
                    type="hidden"
                    id="lead_pipeline_id"
                    name="lead_pipeline_id"
                    value="{{ $pipeline->id }}"
                />
            @endif

            <!-- Lead Create Component -->
            <v-lead-create>
                <x-admin::shimmer.leads.datagrid />
            </v-lead-create>
        </div>
    </form>

    {!! view_render_event('admin.leads.create.form.after') !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-lead-create-template"
        >
            <div class="box-shadow flex flex-col gap-4 rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900">
                {!! view_render_event('admin.leads.edit.form_controls.before') !!}

                <div class="flex w-full gap-2 border-b border-gray-300 dark:border-gray-800">
                    <!-- Tabs -->
                    <template
                        v-for="tab in visibleTabs"
                        :key="tab.id"
                    >
                        {!! view_render_event('admin.leads.create.tabs.before') !!}

                        <a
                            :href="'#' + tab.id"
                            :class="[
                                'inline-block px-3 py-2.5 border-b-2  text-sm font-medium ',
                                activeTab === tab.id
                                ? 'text-brandColor border-brandColor dark:brandColor dark:brandColor'
                                : 'text-gray-600 dark:text-gray-300  border-transparent hover:text-gray-800 hover:border-gray-400 dark:hover:border-gray-400  dark:hover:text-white'
                            ]"
                            @click="scrollToSection(tab.id)"
                            :text="tab.label"
                        >
                        </a>

                        {!! view_render_event('admin.leads.create.tabs.after') !!}
                    </template>
                </div>

                <div class="flex flex-col gap-6 p-4">
                    <!-- Top 2-Column Split: Left = Contact Person, Right = Lead Details -->
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- 1. Left Column: Contact Person -->
                        <div
                            class="flex flex-col gap-4 rounded-lg border border-gray-200 p-4 dark:border-gray-800"
                            id="contact-person"
                        >
                            {!! view_render_event('admin.leads.create.contact_person.before') !!}

                            <div class="flex flex-col gap-1 border-b border-gray-200 pb-3 dark:border-gray-800">
                                <p class="text-base font-semibold dark:text-white">
                                    @lang('admin::app.leads.create.contact-person')
                                </p>

                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    @lang('admin::app.leads.create.contact-info')
                                </p>
                            </div>

                            <div class="w-full">
                                <!-- Contact Person Component -->
                                @include('admin::leads.common.contact')
                            </div>

                            {!! view_render_event('admin.leads.create.contact_person.after') !!}
                        </div>

                        <!-- 2. Right Column: Details section -->
                        <div
                            class="flex flex-col gap-4 rounded-lg border border-gray-200 p-4 dark:border-gray-800"
                            id="lead-details"
                        >
                            {!! view_render_event('admin.leads.create.details.before') !!}

                            <div class="flex flex-col gap-1 border-b border-gray-200 pb-3 dark:border-gray-800">
                                <p class="text-base font-semibold dark:text-white">
                                    @lang('admin::app.leads.create.details')
                                </p>

                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    @lang('admin::app.leads.create.details-info')
                                </p>
                            </div>

                            <div class="w-full">
                                {!! view_render_event('admin.leads.create.details.attributes.before') !!}

                                <!-- Common Lead Attributes -->
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <x-admin::attributes
                                        :custom-attributes="$attributes->filter(fn ($attr) => in_array($attr->code, ['title', 'branch', 'user_id', 'lead_type_id', 'lead_source_id', 'description']))"
                                    />
                                </div>

                                <!-- Customer Profile Specific Attributes -->
                                <div v-if="selectedType === 'Customer'" class="mt-4">
                                    <div class="mb-3 border-t border-gray-200 pt-3 dark:border-gray-800">
                                        <p class="text-sm font-semibold text-gray-800 dark:text-white">Customer Profile</p>
                                    </div>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <x-admin::attributes
                                            :custom-attributes="$attributes->filter(fn ($attr) => in_array($attr->code, ['city_pincode', 'scheme_intent', 'employment_type', 'monthly_income_range', 'primary_service_interest']))"
                                        />
                                    </div>
                                </div>

                                <!-- Partner Profile Specific Attributes -->
                                <div v-if="selectedType === 'Partner'" class="mt-4">
                                    <div class="mb-3 border-t border-gray-200 pt-3 dark:border-gray-800">
                                        <p class="text-sm font-semibold text-gray-800 dark:text-white">Partner Profile</p>
                                    </div>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <x-admin::attributes
                                            :custom-attributes="$attributes->filter(fn ($attr) => in_array($attr->code, ['partner_agency_name', 'partner_address', 'partner_branches', 'partner_years_of_service', 'partner_commission_type', 'partner_commission_percentage', 'partner_preferred_customer']))"
                                        />
                                    </div>
                                </div>

                                {!! view_render_event('admin.leads.create.details.attributes.after') !!}
                            </div>

                            {!! view_render_event('admin.leads.create.details.after') !!}
                        </div>
                    </div>

                    <!-- 3. Product / Schemes Section -->
                    {!! view_render_event('admin.leads.create.products.form_controls.before') !!}
                    
                    <div
                        v-if="selectedType !== 'Partner'"
                        class="flex flex-col gap-4 rounded-lg border border-gray-200 p-4 dark:border-gray-800"
                        id="products"
                    >
                        <div class="flex flex-col gap-1 border-b border-gray-200 pb-3 dark:border-gray-800">
                            <p class="text-base font-semibold dark:text-white">
                                @lang('admin::app.leads.create.products')
                            </p>

                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                @lang('admin::app.leads.create.products-info')
                            </p>
                        </div>

                        <div class="w-full">
                            <!-- Product Component -->
                            @include('admin::leads.common.products')
                        </div>
                    </div>

                    {!! view_render_event('admin.leads.create.products.form_controls.after') !!}
                </div>

                {!! view_render_event('admin.leads.form_controls.after') !!}
            </div>
        </script>

        <script type="module">
            app.component('v-lead-create', {
                template: '#v-lead-create-template',

                data() {
                    return {
                        activeTab: 'contact-person',
                        selectedType: @json(! empty($isPartnerPipeline) ? 'Partner' : ''),
                        person: @json(old('person')) || null,
                        products: @json(old('products')) || [],

                        tabs: [
                            { id: 'contact-person', label: @json(trans('admin::app.leads.create.contact-person')) },
                            { id: 'lead-details', label: @json(trans('admin::app.leads.create.details')) },
                            { id: 'products', label: @json(trans('admin::app.leads.create.products')) }
                        ],
                    };
                },

                computed: {
                    visibleTabs() {
                        if (this.selectedType === 'Partner') {
                            return this.tabs.filter(tab => tab.id !== 'products');
                        }
                        return this.tabs;
                    },
                },

                mounted() {
                    this.$nextTick(() => {
                        try {
                            const typeSelect = document.querySelector('[name="lead_type_id"]');
                            if (typeSelect && typeSelect.options) {
                                if (this.selectedType === 'Partner') {
                                    for (let i = 0; i < typeSelect.options.length; i++) {
                                        if ((typeSelect.options[i].text || '').toLowerCase().includes('partner')) {
                                            typeSelect.selectedIndex = i;
                                            typeSelect.value = typeSelect.options[i].value;
                                            break;
                                        }
                                    }
                                } else if (! typeSelect.value) {
                                    for (let i = 0; i < typeSelect.options.length; i++) {
                                        if ((typeSelect.options[i].text || '').toLowerCase().includes('customer')) {
                                            typeSelect.selectedIndex = i;
                                            typeSelect.value = typeSelect.options[i].value;
                                            break;
                                        }
                                    }
                                }

                                const updateType = () => {
                                    if (! typeSelect.options || typeSelect.selectedIndex < 0) {
                                        return;
                                    }
                                    const opt = typeSelect.options[typeSelect.selectedIndex];
                                    const text = opt ? (opt.text || '').toLowerCase() : '';
                                    if (text.includes('partner')) {
                                        this.selectedType = 'Partner';
                                    } else if (text.includes('customer')) {
                                        this.selectedType = 'Customer';
                                    } else {
                                        this.selectedType = '';
                                    }
                                };

                                typeSelect.addEventListener('change', updateType);
                                updateType();
                            }
                        } catch (e) {
                            console.warn('Lead type auto-select initialization error:', e);
                        }
                    });
                },

                methods: {
                    /**
                     * Scroll to the section.
                     *
                     * @param {String} tabId
                     *
                     * @returns {void}
                     */
                    scrollToSection(tabId) {
                        this.activeTab = tabId;
                        const section = document.getElementById(tabId);

                        if (section) {
                            section.scrollIntoView({ behavior: 'smooth' });
                        }
                    },
                },
            });
        </script>
    @endPushOnce

    @pushOnce('styles')
        <style>
            html {
                scroll-behavior: smooth;
            }
        </style>
    @endPushOnce
</x-admin::layouts>
