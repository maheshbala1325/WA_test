<v-mega-search>
    <div class="attio-mega-search-wrap">
        <svg class="attio-search-icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.3-4.3"></path>
        </svg>

        <input
            type="text"
            class="attio-search-pill"
            placeholder="@lang('admin::app.components.layouts.header.mega-search.title')"
        >

        <kbd class="attio-kbd-shortcut">⌘K</kbd>
    </div>
</v-mega-search>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mega-search-template"
    >
        <div class="attio-mega-search-wrap">
            <svg class="attio-search-icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.3-4.3"></path>
            </svg>

            <input
                ref="megaSearchInput"
                type="text"
                class="attio-search-pill"
                :class="{'border-blue-300 bg-white': isDropdownOpen}"
                placeholder="@lang('admin::app.components.layouts.header.mega-search.title')"
                v-model.lazy="searchTerm"
                @click="searchTerm.length >= 2 ? isDropdownOpen = true : {}"
                @keydown.escape="isDropdownOpen = false"
                v-debounce="500"
            >

            <kbd class="attio-kbd-shortcut">⌘K</kbd>

            <div
                class="attio-grid-card absolute top-11 z-50"
                style="left: 50%; transform: translateX(-50%); width: 560px; max-width: 92vw; box-shadow: 0 20px 44px -12px rgba(15, 23, 42, 0.22);"
                v-if="isDropdownOpen"
            >
                <!-- Search Tabs -->
                <div class="attio-tabs-bar overflow-x-auto px-4 pt-2" style="gap: 16px;">
                    <button
                        type="button"
                        class="attio-tab-item cursor-pointer"
                        :class="{ 'is-active': activeTab == tab.key }"
                        v-for="tab in tabs"
                        :key="tab.key"
                        @click="activeTab = tab.key"
                    >
                        @{{ tab.title }}
                    </button>
                </div>

                <!-- Customers Tab -->
                <template v-if="activeTab == 'customers'">
                    <template v-if="isLoading">
                        <div class="p-4 text-xs text-gray-500 dark:text-gray-400">Searching customers...</div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[360px] overflow-y-auto">
                            <template v-if="searchedResults.customers.length">
                                <a
                                    v-for="customer in searchedResults.customers"
                                    :key="customer.id"
                                    :href="'{{ route('admin.customer_database.index') }}?search=' + encodeURIComponent(customer.mobile_number || customer.name)"
                                    class="attio-table-row flex cursor-pointer items-center justify-between gap-3"
                                >
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="attio-avatar-mono">@{{ initials(customer.name) }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                                @{{ customer.name }}
                                            </p>
                                            <p class="truncate text-xs tabular-nums text-gray-500 dark:text-gray-400">
                                                @{{ customer.mobile_number }}
                                            </p>
                                        </div>
                                    </div>

                                    <span
                                        v-if="customer.location"
                                        class="attio-location-pill shrink-0"
                                    >
                                        <svg class="h-3 w-3 shrink-0 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                                            <circle cx="12" cy="10" r="3"></circle>
                                        </svg>
                                        <span>@{{ customer.location }}</span>
                                    </span>
                                </a>
                            </template>
                            <div v-else class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching customers found.
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/60 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/60">
                            <a
                                :href="searchedResults.customers.length ? '{{ route('admin.customer_database.index') }}?search=' + encodeURIComponent(searchTerm) : '{{ route('admin.customer_database.index') }}'"
                                class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                            >
                                @{{ searchedResults.customers.length ? 'Explore matching customers (' + searchedResults.customers.length + ')' : 'Explore all Customers' }}
                            </a>
                        </div>
                    </template>
                </template>

                <!-- WhatsApp Chats Tab -->
                <template v-if="activeTab == 'chats'">
                    <template v-if="isLoading">
                        <div class="p-4 text-xs text-gray-500 dark:text-gray-400">Searching WhatsApp chats...</div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[360px] overflow-y-auto">
                            <template v-if="searchedResults.chats.length">
                                <a
                                    v-for="chat in searchedResults.chats"
                                    :key="chat.phone_10"
                                    :href="'{{ route('admin.whatsapp.index') }}?phone=' + encodeURIComponent(chat.phone_10)"
                                    class="attio-table-row flex cursor-pointer items-center justify-between gap-3"
                                >
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="attio-avatar-mono">@{{ initials(chat.contact_name || chat.phone_number) }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                                @{{ chat.contact_name }}
                                            </p>
                                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                                <span v-if="chat.direction === 'outbound'" class="text-gray-400">You: </span>
                                                @{{ chat.last_message }}
                                            </p>
                                        </div>
                                    </div>

                                    <span class="shrink-0 text-xs text-gray-400">
                                        @{{ chat.last_time }}
                                    </span>
                                </a>
                            </template>
                            <div v-else class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching WhatsApp chats found.
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/60 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/60">
                            <a
                                href="{{ route('admin.whatsapp.index') }}"
                                class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                            >
                                Open WhatsApp Messenger
                            </a>
                        </div>
                    </template>
                </template>

                <!-- Broadcasts Tab -->
                <template v-if="activeTab == 'broadcasts'">
                    <template v-if="isLoading">
                        <div class="p-4 text-xs text-gray-500 dark:text-gray-400">Searching broadcast campaigns...</div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[360px] overflow-y-auto">
                            <template v-if="searchedResults.broadcasts.length">
                                <a
                                    v-for="campaign in searchedResults.broadcasts"
                                    :key="campaign.id"
                                    href="{{ route('admin.whatsapp_broadcast.index') }}"
                                    class="attio-table-row flex cursor-pointer items-center justify-between gap-3"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                            @{{ campaign.name }}
                                        </p>
                                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                            @{{ campaign.template_name }} &middot; @{{ campaign.recipients_count }} recipients
                                        </p>
                                    </div>

                                    <span
                                        class="attio-status-pill shrink-0"
                                        :class="statusPillClass(campaign.status)"
                                    >
                                        <span class="attio-status-dot"></span>
                                        <span>@{{ titleCase(campaign.status) }}</span>
                                    </span>
                                </a>
                            </template>
                            <div v-else class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching broadcast campaigns found.
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/60 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/60">
                            <a
                                href="{{ route('admin.whatsapp_broadcast.index') }}"
                                class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                            >
                                Explore all Broadcasts
                            </a>
                        </div>
                    </template>
                </template>

                <!-- Templates Tab -->
                <template v-if="activeTab == 'templates'">
                    <template v-if="isLoading">
                        <div class="p-4 text-xs text-gray-500 dark:text-gray-400">Searching templates...</div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[360px] overflow-y-auto">
                            <template v-if="searchedResults.templates.length">
                                <a
                                    v-for="tpl in searchedResults.templates"
                                    :key="tpl.id"
                                    :href="'{{ route('admin.whatsapp_templates.index') }}?search=' + encodeURIComponent(tpl.name)"
                                    class="attio-table-row flex cursor-pointer items-center justify-between gap-3"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                                            @{{ tpl.name }}
                                        </p>
                                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                            @{{ tpl.body || (titleCase(tpl.category) + ' · ' + tpl.language) }}
                                        </p>
                                    </div>

                                    <span
                                        class="attio-status-pill shrink-0"
                                        :class="statusPillClass(tpl.status)"
                                    >
                                        <span class="attio-status-dot"></span>
                                        <span>@{{ titleCase(tpl.status) }}</span>
                                    </span>
                                </a>
                            </template>
                            <div v-else class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching templates found.
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/60 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/60">
                            <a
                                :href="searchedResults.templates.length ? '{{ route('admin.whatsapp_templates.index') }}?search=' + encodeURIComponent(searchTerm) : '{{ route('admin.whatsapp_templates.index') }}'"
                                class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                            >
                                @{{ searchedResults.templates.length ? 'Filter matching Templates (' + searchedResults.templates.length + ')' : 'Explore all Templates' }}
                            </a>
                        </div>
                    </template>
                </template>

                <!-- Settings Tab -->
                <template v-if="activeTab == 'settings'">
                    <template v-if="isLoading">
                        <div class="p-4 text-xs text-gray-500 dark:text-gray-400">Searching settings...</div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[360px] overflow-y-auto">
                            <template v-if="searchedResults.settings.length">
                                <a
                                    v-for="setting in searchedResults.settings"
                                    :key="setting.url"
                                    :href="setting.url"
                                    class="attio-table-row flex cursor-pointer items-center justify-between gap-3"
                                >
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                        @{{ setting.name }}
                                    </p>
                                </a>
                            </template>
                            <div v-else class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching settings found.
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/60 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/60">
                            <a
                                href="{{ route('admin.settings.index') }}"
                                class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                            >
                                @lang('admin::app.components.layouts.header.mega-search.explore-all-settings')
                            </a>
                        </div>
                    </template>
                </template>

                <!-- Configuration Tab -->
                <template v-if="activeTab == 'configurations'">
                    <template v-if="isLoading">
                        <div class="p-4 text-xs text-gray-500 dark:text-gray-400">Searching configuration...</div>
                    </template>

                    <template v-else>
                        <div class="grid max-h-[360px] overflow-y-auto">
                            <template v-if="searchedResults.configurations.length">
                                <a
                                    v-for="configuration in searchedResults.configurations"
                                    :key="configuration.url"
                                    :href="configuration.url"
                                    class="attio-table-row flex cursor-pointer items-center justify-between gap-3"
                                >
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                        @{{ configuration.title }}
                                    </p>
                                </a>
                            </template>
                            <div v-else class="px-4 py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching configuration sections found.
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-200 bg-gray-50/60 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-950/60">
                            <a
                                href="{{ route('admin.configuration.index') }}"
                                class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                            >
                                @lang('admin::app.components.layouts.header.mega-search.explore-all-configurations')
                            </a>
                        </div>
                    </template>
                </template>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-mega-search', {
            template: '#v-mega-search-template',

            data() {
                return {
                    activeTab: 'customers',

                    isDropdownOpen: false,

                    tabs: {
                        customers: {
                            key: 'customers',
                            title: 'Customers',
                            endpoint: "{{ route('admin.customer_database.search') }}",
                        },

                        chats: {
                            key: 'chats',
                            title: 'Chats',
                            endpoint: "{{ route('admin.whatsapp.search') }}",
                        },

                        broadcasts: {
                            key: 'broadcasts',
                            title: 'Broadcasts',
                            endpoint: "{{ route('admin.whatsapp_broadcast.search') }}",
                        },

                        templates: {
                            key: 'templates',
                            title: 'Templates',
                            endpoint: "{{ route('admin.whatsapp_templates.search') }}",
                        },

                        settings: {
                            key: 'settings',
                            title: "@lang('admin::app.components.layouts.header.mega-search.tabs.settings')",
                            endpoint: "{{ route('admin.settings.search') }}",
                        },

                        configurations: {
                            key: 'configurations',
                            title: 'Configuration',
                            endpoint: "{{ route('admin.configuration.search') }}",
                        },
                    },

                    isLoading: false,

                    searchTerm: '',

                    searchedResults: {
                        customers: [],
                        chats: [],
                        broadcasts: [],
                        templates: [],
                        settings: [],
                        configurations: [],
                    },
                };
            },

            watch: {
                searchTerm: 'updateSearchParams',

                activeTab: 'updateSearchParams',
            },

            created() {
                window.addEventListener('click', this.handleFocusOut, true);
                window.addEventListener('keydown', this.handleGlobalShortcut);
            },

            beforeUnmount() {
                window.removeEventListener('click', this.handleFocusOut, true);
                window.removeEventListener('keydown', this.handleGlobalShortcut);
            },

            beforeDestroy() {
                window.removeEventListener('click', this.handleFocusOut, true);
                window.removeEventListener('keydown', this.handleGlobalShortcut);
            },

            methods: {
                initials(name) {
                    const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                    if (! parts.length) {
                        return '?';
                    }
                    if (parts.length >= 2) {
                        return (parts[0][0] + parts[1][0]).toUpperCase();
                    }

                    return parts[0].slice(0, 2).toUpperCase();
                },

                titleCase(value) {
                    const str = String(value || '').trim();
                    if (! str) {
                        return '';
                    }

                    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
                },

                statusPillClass(status) {
                    const upper = String(status || '').toUpperCase();
                    if (upper === 'APPROVED' || upper === 'COMPLETED') {
                        return 'is-approved';
                    }
                    if (upper === 'REJECTED' || upper === 'FAILED') {
                        return 'is-rejected';
                    }

                    return 'is-pending';
                },

                search(endpoint = null) {
                    if (! endpoint) {
                        return;
                    }

                    if (this.searchTerm.length <= 1) {
                        this.searchedResults[this.activeTab] = [];
                        this.isDropdownOpen = false;

                        return;
                    }

                    this.isDropdownOpen = true;
                    this.isLoading = true;

                    this.$axios.get(endpoint)
                        .then((response) => {
                            this.searchedResults[this.activeTab] = response.data.data || [];
                        })
                        .catch(() => {
                            this.searchedResults[this.activeTab] = [];
                        })
                        .finally(() => {
                            this.isLoading = false;
                        });
                },

                handleGlobalShortcut(e) {
                    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                        e.preventDefault();
                        this.$refs.megaSearchInput?.focus();
                    }
                },

                handleFocusOut(e) {
                    if (! this.$el.contains(e.target)) {
                        this.isDropdownOpen = false;
                    }
                },

                updateSearchParams() {
                    const newTerm = (this.searchTerm || '').trim();
                    const tab = this.tabs[this.activeTab];

                    if (! tab) {
                        return;
                    }

                    this.search(`${tab.endpoint}?query=${encodeURIComponent(newTerm)}`);
                },
            },
        });
    </script>
@endPushOnce
