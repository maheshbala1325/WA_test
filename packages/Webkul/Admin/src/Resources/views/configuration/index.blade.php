<x-admin::layouts>
    <!-- Title of the page. -->
    <x-slot:title>
        {{ menu()->getLabel('configuration', 'admin::app.configuration.index.title') }}
    </x-slot>

    <!-- Breadcrumbs -->
    <x-admin::breadcrumbs name="configuration" />

    {!! view_render_event('admin.configuration.index.header.before') !!}

    <!-- Heading of the page -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="attio-page-title">
            {{ menu()->getLabel('configuration', 'admin::app.configuration.index.title') }}
        </h1>

        {!! view_render_event('admin.configuration.index.header.configuration_search.before') !!}

        <!-- Configuration Search Bar Vue Component -->
        <v-configuration-search>
            <div class="attio-input-wrap" style="width: 340px;">
                <svg class="attio-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>

                <input
                    type="text"
                    class="attio-input has-icon"
                    placeholder="@lang('admin::app.configuration.index.search')"
                >
            </div>
        </v-configuration-search>

        {!! view_render_event('admin.configuration.index.header.configuration_search.after') !!}
    </div>

    {!! view_render_event('admin.configuration.index.header.after') !!}

    {!! view_render_event('admin.configuration.index.content.before') !!}

    <!-- Page Content -->
    <div class="grid gap-y-6">
        @foreach (system_config()->getItems() as $item)
            <div>
                <div class="grid gap-0.5">
                    <!-- Title of the Main Card -->
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $item->getName() }}
                    </p>

                    <!-- Info of the Main Card -->
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $item->getInfo() }}
                    </p>
                </div>

                <div class="attio-grid-card max-1580:grid-cols-3 mt-2.5 grid grid-cols-4 flex-wrap justify-between gap-4 p-4 max-xl:grid-cols-2 max-sm:grid-cols-1">
                    <!-- Menus cards -->
                    @foreach ($item->getChildren() as $key => $child)
                        <a
                            class="flex items-center gap-3 rounded-lg p-2.5 transition-colors hover:bg-gray-50 dark:hover:bg-gray-950"
                            href="{{ route('admin.configuration.index', ($item->getKey() . '/' . $key)) }}"
                        >
                            @if ($icon = $child->getIcon())
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-600 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300">
                                    <i class="{{ $child->getIcon() }} text-xl"></i>
                                </div>
                            @endif

                            <div class="grid min-w-0">
                                <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $child->getName() }}
                                </p>

                                <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $child->getInfo() }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {!! view_render_event('admin.configuration.index.content.after') !!}

    @pushOnce('scripts')
        <script type="text/x-template" id="v-configuration-search-template">
            <div class="attio-input-wrap relative" style="width: 340px;">
                <svg class="attio-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>

                <input
                    type="text"
                    class="attio-input has-icon"
                    placeholder="@lang('admin::app.configuration.index.search')"
                    v-model.lazy="searchTerm"
                    @click="searchTerm.length >= 2 ? isDropdownOpen = true : {}"
                    v-debounce="500"
                >

                <div
                    class="attio-grid-card absolute top-10 z-10 w-full"
                    v-if="isDropdownOpen"
                >
                    <template v-if="isLoading">
                        <div class="shimmer flex h-[42px] w-full rounded-md"></div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[400px] overflow-y-auto">
                            <a
                                :href="category.url"
                                class="cursor-pointer border-b p-4 text-sm font-semibold text-gray-600 last:border-b-0 hover:bg-gray-100 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-950"
                                v-for="category in searchedResults.data"
                            >
                                @{{ category.title }}
                            </a>

                            <div
                                class="p-4 text-sm font-semibold text-gray-600 dark:text-gray-300"
                                v-if="searchedResults.data.length === 0"
                            >
                                @lang('No results found.')
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-configuration-search', {
                template: '#v-configuration-search-template',
                
                data() {
                    return {
                        isDropdownOpen: false,

                        isLoading: false,

                        searchTerm: '',

                        searchedResults: [],
                    };
                },

                watch: {
                    searchTerm(newVal, oldVal) {
                        this.search();
                    },
                },

                created() {
                    window.addEventListener('click', this.handleFocusOut);
                },

                beforeDestroy() {
                    window.removeEventListener('click', this.handleFocusOut);
                },

                methods: {
                    search() {
                        if (this.searchTerm.length <= 1) {
                            this.searchedResults = [];

                            this.isDropdownOpen = false;

                            return;
                        }

                        this.isDropdownOpen = true;

                        this.isLoading = true;
                        
                        this.$axios.get("{{ route('admin.configuration.search') }}", {
                                params: {query: this.searchTerm}
                            })
                            .then((response) => {
                                this.searchedResults = response.data;

                                this.isLoading = false;
                            })
                            .catch((error) => {});
                    },

                    handleFocusOut(e) {
                        if (! this.$el.contains(e.target)) {
                            this.isDropdownOpen = false;
                        }
                    },
                },
            });
        </script>
    @endpushOnce
</x-admin::layouts>
