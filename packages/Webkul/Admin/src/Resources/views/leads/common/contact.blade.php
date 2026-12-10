{!! view_render_event('admin.leads.create.contact_person.form_controls.before') !!}

<v-contact-component :data="person"></v-contact-component>

{!! view_render_event('admin.leads.create.contact_person.form_controls.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-contact-component-template"
    >
        <!-- Person Name Input with Autocomplete -->
        <x-admin::form.control-group class="relative">
            <x-admin::form.control-group.label class="required">
                @lang('admin::app.leads.common.contact.name')
            </x-admin::form.control-group.label>

            <div class="relative">
                <x-admin::form.control-group.control
                    type="text"
                    name="person[name]"
                    v-model="person.name"
                    rules="required|max:50"
                    label="Name"
                    placeholder="Enter contact person name"
                    autocomplete="off"
                    maxlength="50"
                    @input="searchPersons"
                    @focus="searchPersons"
                />

                <input
                    type="hidden"
                    name="person[id]"
                    :value="person?.id || ''"
                />

                <!-- Autocomplete Dropdown List -->
                <ul
                    v-if="showDropdown && searchResults.length"
                    class="absolute top-full left-0 z-50 mt-1 max-h-52 w-full overflow-y-auto rounded-md border border-gray-300 bg-white shadow-lg dark:border-gray-800 dark:bg-gray-900"
                >
                    <li
                        v-for="item in searchResults"
                        :key="item.id"
                        class="flex cursor-pointer items-center justify-between p-2.5 hover:bg-blue-50 dark:hover:bg-gray-800"
                        @click="selectExistingPerson(item)"
                    >
                        <div class="flex flex-col">
                            <span class="font-medium text-gray-800 dark:text-white">
                                @{{ item.name }}
                                <span v-if="item.contact_code" class="text-xs font-semibold text-brandColor">(@{{ item.contact_code }})</span>
                            </span>
                            <span v-if="item.emails && item.emails.length" class="text-xs text-gray-500">
                                @{{ item.emails[0]?.value }}
                            </span>
                        </div>

                        <span v-if="item.contact_numbers && item.contact_numbers.length" class="text-xs text-gray-600 dark:text-gray-400">
                            @{{ item.contact_numbers[0]?.value }}
                        </span>
                    </li>
                </ul>
            </div>

            <x-admin::form.control-group.error name="person[name]" />
        </x-admin::form.control-group>

        <!-- Person Email -->
        @php
            $emailAttribute = app('Webkul\Attribute\Repositories\AttributeRepository')->findOneWhere([
                'entity_type' => 'persons',
                'code'        => 'emails',
            ]);

            $pipelineId = request('pipeline_id') ?: request('lead_pipeline_id');
            if (! $pipelineId && request('stage_id')) {
                $pipelineId = \Illuminate\Support\Facades\DB::table('lead_pipeline_stages')->where('id', request('stage_id'))->value('lead_pipeline_id');
            }
            if (! $pipelineId && isset($lead) && $lead->lead_pipeline_id) {
                $pipelineId = $lead->lead_pipeline_id;
            }
            $isPartnerPipelineContext = false;
            if ($pipelineId) {
                $pName = \Illuminate\Support\Facades\DB::table('lead_pipelines')->where('id', $pipelineId)->value('name');
                $isPartnerPipelineContext = (bool) ($pName && str_contains(strtolower($pName), 'partner'));
            }
            if (! $isPartnerPipelineContext && isset($lead) && ($lead->lead_category === 'Business Partner')) {
                $isPartnerPipelineContext = true;
            }

            $isEmailRequired = $isPartnerPipelineContext || (bool) ($emailAttribute?->is_required ?? false);

            $phoneAttribute = app('Webkul\Attribute\Repositories\AttributeRepository')->findOneWhere([
                'entity_type' => 'persons',
                'code'        => 'contact_numbers',
            ]);

            $isPhoneRequired = (bool) ($phoneAttribute?->is_required ?? true);
        @endphp

        <x-admin::form.control-group>
            <x-admin::form.control-group.label ::class="{ 'required': isEmailRequired }">
                @lang('admin::app.leads.common.contact.email')
            </x-admin::form.control-group.label>

            <x-admin::attributes.edit.email />

            <v-email-component
                :attribute="{'id': person?.id, 'code': 'person[emails]', 'name': 'Email', 'is_required': isEmailRequired ? 1 : 0}"
                :validations="isEmailRequired ? 'required' : ''"
                :value="person.emails"
                :is-disabled="person?.id ? true : false"
            ></v-email-component>

            <x-admin::form.control-group.error name="person[emails]" />
        </x-admin::form.control-group>

        <!-- Person Contact Numbers -->
        <x-admin::form.control-group>
            <x-admin::form.control-group.label :class="$isPhoneRequired ? 'required' : ''">
                @lang('admin::app.leads.common.contact.contact-number')
            </x-admin::form.control-group.label>

            <x-admin::attributes.edit.phone />

            <v-phone-component
                :attribute="{'id': person?.id, 'code': 'person[contact_numbers]', 'name': 'Contact Numbers', 'is_required': {{ $isPhoneRequired ? 1 : 0 }}}"
                :validations="'{{ $isPhoneRequired ? 'required' : '' }}'"
                :value="person.contact_numbers"
                :is-disabled="isPhoneDisabled"
            ></v-phone-component>

            <x-admin::form.control-group.error name="person[contact_numbers]" />
        </x-admin::form.control-group>

        <!-- Person Organization -->
        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                @lang('admin::app.leads.common.contact.organization')
            </x-admin::form.control-group.label>

            @php
                $organizationAttribute = app('Webkul\Attribute\Repositories\AttributeRepository')->findOneWhere([
                    'entity_type' => 'persons',
                    'code' => 'organization_id'
                ]);

                $organizationAttribute->code = 'person[' . $organizationAttribute->code . ']';
            @endphp

            <x-admin::attributes.edit.lookup />

            <v-lookup-component
                :key="person.organization?.id"
                :attribute='@json($organizationAttribute)'
                :value="person.organization"
                :is-disabled="! isPartnerSelected || (person?.id ? true : false)"
                :validations="''"
                :can-add-new="isPartnerSelected && ! person?.id"
                :placeholder-disabled="'Not applicable for Customer'"
            ></v-lookup-component>
        </x-admin::form.control-group>
    </script>

    <script type="module">
        app.component('v-contact-component', {
            template: '#v-contact-component-template',

            props: ['data'],

            data () {
                const initialNumbers = (this.data && Array.isArray(this.data.contact_numbers))
                    ? JSON.parse(JSON.stringify(this.data.contact_numbers))
                    : [];

                return {
                    person: this.data ? this.data : {
                        id: '',
                        name: '',
                        emails: [{ value: '', label: 'work' }],
                        contact_numbers: [{ value: '', label: 'work' }],
                    },

                    initialContactNumbers: initialNumbers,

                    isPartnerSelected: {{ $isPartnerPipelineContext ? 'true' : 'false' }},
                    searchResults: [],
                    showDropdown: false,
                    isSearching: false,
                    searchTimeout: null,
                };
            },

            computed: {
                isEmailRequired() {
                    return this.isPartnerSelected || Boolean({{ (bool) ($emailAttribute?->is_required ?? false) ? 'true' : 'false' }});
                },

                isPhoneDisabled() {
                    if (! this.person?.id) {
                        return false;
                    }

                    const numbers = this.initialContactNumbers;

                    if (! Array.isArray(numbers) || ! numbers.length) {
                        return false;
                    }

                    return numbers.some(n => n && typeof n.value === 'string' && n.value.trim().length > 0);
                },
            },

            mounted() {
                this.$nextTick(() => {
                    const updatePartnerState = () => {
                        const typeSelect = document.querySelector('[name="lead_type_id"]');
                        if (typeSelect) {
                            const opt = typeSelect.options[typeSelect.selectedIndex];
                            const text = opt ? (opt.text || '').toLowerCase() : '';
                            const val = opt ? opt.value : '';
                            if (val === '1' || text.includes('partner')) {
                                this.isPartnerSelected = true;
                                return;
                            } else if (val === '2' || text.includes('customer')) {
                                this.isPartnerSelected = false;
                                return;
                            }
                        }

                        const pipeSelect = document.querySelector('[name="lead_pipeline_id"]');
                        if (pipeSelect) {
                            const pOpt = pipeSelect.options[pipeSelect.selectedIndex];
                            const pText = pOpt ? (pOpt.text || '').toLowerCase() : '';
                            if (pText.includes('partner')) {
                                this.isPartnerSelected = true;
                                return;
                            }
                        }
                    };

                    const typeSelect = document.querySelector('[name="lead_type_id"]');
                    if (typeSelect) {
                        typeSelect.addEventListener('change', updatePartnerState);
                    }

                    const pipeSelect = document.querySelector('[name="lead_pipeline_id"]');
                    if (pipeSelect) {
                        pipeSelect.addEventListener('change', updatePartnerState);
                    }

                    updatePartnerState();
                });
            },

            created() {
                window.addEventListener('click', this.handleOutsideClick);
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleOutsideClick);
            },

            methods: {
                searchPersons() {
                    const query = (this.person?.name || '').trim();
                    if (! query || query.length < 2) {
                        this.searchResults = [];
                        this.showDropdown = false;
                        return;
                    }

                    clearTimeout(this.searchTimeout);
                    this.searchTimeout = setTimeout(() => {
                        this.isSearching = true;
                        this.$axios.get("{{ route('admin.contacts.persons.search') }}", {
                            params: { query }
                        })
                        .then(response => {
                            const data = response.data?.data ?? response.data;
                            this.searchResults = Array.isArray(data) ? data : [];
                            this.showDropdown = this.searchResults.length > 0;
                        })
                        .catch(() => {
                            this.searchResults = [];
                            this.showDropdown = false;
                        })
                        .finally(() => {
                            this.isSearching = false;
                        });
                    }, 250);
                },

                selectExistingPerson(item) {
                    this.person.id = item.id;
                    this.person.name = item.name;
                    if (item.emails && item.emails.length) {
                        this.person.emails = item.emails;
                    }
                    if (item.contact_numbers && item.contact_numbers.length) {
                        this.person.contact_numbers = item.contact_numbers;
                        this.initialContactNumbers = JSON.parse(JSON.stringify(item.contact_numbers));
                    } else {
                        this.person.contact_numbers = [{ value: '', label: 'work' }];
                        this.initialContactNumbers = [];
                    }
                    if (item.organization) {
                        this.person.organization = item.organization;
                    }
                    this.showDropdown = false;
                },

                handleOutsideClick(e) {
                    if (! this.$el?.contains(e.target)) {
                        this.showDropdown = false;
                    }
                },
            }
        });
    </script>
@endPushOnce