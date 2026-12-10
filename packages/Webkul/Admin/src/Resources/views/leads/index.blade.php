<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('leads', 'admin::app.leads.index.title') }}
    </x-slot>

    <!-- Header -->
    {!! view_render_event('admin.leads.index.header.before') !!}

    <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
        {!! view_render_event('admin.leads.index.header.left.before') !!}

        <div class="flex flex-col gap-2">
            <!-- Breadcrumb's -->
            <x-admin::breadcrumbs name="leads" />

            <div class="text-xl font-bold dark:text-white">
                {{ menu()->getLabel('leads', 'admin::app.leads.index.title') }}
            </div>
        </div>

        {!! view_render_event('admin.leads.index.header.left.after') !!}

        {!! view_render_event('admin.leads.index.header.right.before') !!}

        <div class="flex items-center gap-x-2.5">
            <!-- Upload File for Lead Creation -->
            @if(core()->getConfigData('general.magic_ai.doc_generation.enabled'))
                @include('admin::leads.index.upload')
            @endif

            <!-- Direct Excel/CSV Lead Importer & Tracking -->
            @if (bouncer()->hasPermission('leads.create'))
                <!-- Release From Pool Trigger -->
                <button
                    type="button"
                    class="secondary-button inline-flex items-center gap-1.5"
                    @click="$emitter.emit('open-contact-pool-modal')"
                >
                    <span class="icon-leads text-lg text-brandColor"></span>
                    Lead Creation
                </button>
            @endif

            @if ((request()->view_type ?? "kanban") == "table" || request('pipeline_id') === 'all')
                <!-- Export Modal -->
                <x-admin::datagrid.export :src="route('admin.leads.index', request()->query())" />
            @endif

            <!-- Create button for Leads -->
            <div class="flex items-center gap-x-2.5">
                @if (bouncer()->hasPermission('leads.create'))
                    <a
                        href="{{ route('admin.leads.create', request()->query()) }}"
                        class="primary-button"
                    >
                        @lang('admin::app.leads.index.create-btn')
                    </a>
                @endif
            </div>
        </div>

        {!! view_render_event('admin.leads.index.header.right.after') !!}
    </div>

    {!! view_render_event('admin.leads.index.header.after') !!}

    {!! view_render_event('admin.leads.index.content.before') !!}

    <!-- Content -->
    <div class="[&>*>*>*.toolbarRight]:max-lg:w-full [&>*>*>*.toolbarRight]:max-lg:justify-between [&>*>*>*.toolbarRight]:max-md:gap-y-2 [&>*>*>*.toolbarRight]:max-md:flex-wrap mt-3.5 [&>*>*:nth-child(1)]:max-lg:!flex-wrap">
        @if ((request()->view_type ?? "kanban") == "table" || request('pipeline_id') === 'all' || session('active_lead_pipeline_id') === 'all' || ! $pipeline)
            @include('admin::leads.index.table')
        @else
            @include('admin::leads.index.kanban')
        @endif
    </div>

    {!! view_render_event('admin.leads.index.content.after') !!}

    @include('admin::contacts.persons.pool-modal')
</x-admin::layouts>
