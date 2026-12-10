<x-admin::layouts>
    <!--Page title -->
    <x-slot:title>
        @lang('admin::app.contacts.persons.create.title')
    </x-slot>

    {!! view_render_event('admin.persons.create.form.before') !!}

    <!--Create Page Form -->
    <x-admin::form
        :action="route('admin.contacts.persons.store')"
        enctype="multipart/form-data"
    >
        <div class="flex flex-col gap-4">
            <!-- Header -->
            <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                <div class="flex flex-col gap-2">
                    {!! view_render_event('admin.persons.create.breadcrumbs.before') !!}

                    <!-- Breadcrumb -->
                    <x-admin::breadcrumbs name="contacts.persons.create" />

                    {!! view_render_event('admin.persons.create.breadcrumbs.after') !!}

                    <div class="text-xl font-bold dark:text-white">
                        @lang('admin::app.contacts.persons.create.title')
                    </div>
                </div>

                <div class="flex items-center gap-x-2.5">
                    <div class="flex items-center gap-x-2.5">
                        {!! view_render_event('admin.persons.create.create_button.before') !!}

                        <!-- Create button for Person -->
                        <button
                            type="submit"
                            class="primary-button"
                        >
                            @lang('admin::app.contacts.persons.create.save-btn')
                        </button>

                        {!! view_render_event('admin.persons.create.create_button.after') !!}
                    </div>
                </div>
            </div>

            <!-- Form fields -->
            <div class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                {!! view_render_event('admin.persons.create.form_controls.before') !!}

                <x-admin::attributes
                    :custom-attributes="app('Webkul\Attribute\Repositories\AttributeRepository')->findWhere([
                        ['code', 'NOTIN', ['organization_id', 'job_title']],
                        'entity_type' => 'persons',
                    ])"
                    :custom-validations="[
                        'name' => [
                            'min:2',
                            'max:50',
                        ],
                        'job_title' => [
                            'max:100',
                        ],
                    ]"
                />

                <v-organization></v-organization>

                {!! view_render_event('admin.persons.create.form_controls.after') !!}
            </div>
        </div>
    </x-admin::form>

    {!! view_render_event('admin.persons.create.form.after') !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-organization-template"
        >
            <div class="mb-2.5 w-full">
                <x-admin::form.control-group class="mb-2.5 w-full">
                    <x-admin::form.control-group.label for="organization_id">
                        {{ trans('installer::app.seeders.attributes.persons.organization') ?? 'Organization (Partner/Agency name)' }}
                    </x-admin::form.control-group.label>

                    @php
                        $orgAttr = app('Webkul\Attribute\Repositories\AttributeRepository')->findOneWhere([
                            ['code', 'IN', ['organization_id']],
                            'entity_type' => 'persons',
                        ]);
                    @endphp

                    <v-lookup-component
                        :attribute='@json($orgAttr)'
                        :value="organizationValue"
                        :is-disabled="isCustomer"
                        :can-add-new="! isCustomer"
                        :placeholder-disabled="'Not applicable for Customer'"
                        @lookup-added="handleLookupAdded"
                        @lookup-removed="handleLookupRemoved"
                    ></v-lookup-component>

                    <x-admin::form.control-group.error control-name="organization_id" />
                </x-admin::form.control-group>

                <template v-if="organizationName && ! isCustomer">
                    <x-admin::form.control-group.control
                        type="hidden"
                        name="organization_name"
                        v-model="organizationName"
                    />
                </template>
            </div>
        </script>

        <script type="module">
            app.component('v-organization', {
                template: '#v-organization-template',

                data() {
                    return {
                        organizationName: null,
                        organizationValue: null,
                        isCustomer: true,
                    };
                },

                mounted() {
                    this.$nextTick(() => {
                        const updateRoleState = () => {
                            const roleSelect = document.querySelector('[name="contact_role"]');
                            if (roleSelect) {
                                const opt = roleSelect.options[roleSelect.selectedIndex];
                                const text = opt ? (opt.text || '').toLowerCase() : '';
                                const val = opt ? opt.value : '';

                                if (val === '58' || text.includes('partner')) {
                                    this.isCustomer = false;
                                    return;
                                } else if (val === '57' || text.includes('customer')) {
                                    this.isCustomer = true;
                                    this.organizationValue = null;
                                    this.organizationName = null;
                                    return;
                                }
                            }

                            this.isCustomer = true;
                            this.organizationValue = null;
                            this.organizationName = null;
                        };

                        const roleSelect = document.querySelector('[name="contact_role"]');
                        if (roleSelect) {
                            roleSelect.addEventListener('change', updateRoleState);
                        }

                        updateRoleState();
                    });
                },

                methods: {
                    handleLookupAdded(event) {
                        this.organizationName = event?.name || null;
                    },

                    handleLookupRemoved() {
                        this.organizationName = null;
                        this.organizationValue = null;
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
