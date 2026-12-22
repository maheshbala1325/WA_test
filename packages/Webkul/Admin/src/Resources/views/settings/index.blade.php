<x-admin::layouts>
    <!-- Title of the page. -->
    <x-slot:title>
        @lang('admin::app.settings.title')
    </x-slot>

    <x-admin::breadcrumbs name="settings" />

    <!-- Heading of the page -->
    <div class="mb-5 flex items-center justify-between">
        <h1 class="attio-page-title">
            @lang('admin::app.settings.title')
        </h1>
    </div>

    <!-- Page Content -->
    <div class="grid gap-y-6">
        @foreach (menu()->getAdminMenuByKey('settings')->getChildren() as $setting)
            <div>
                <div class="grid gap-0.5">
                    <!-- Title of the Main Card -->
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $setting->getName() }}
                    </p>

                    <!-- Info of the Main Card -->
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $setting->getInfo() }}
                    </p>
                </div>

                <div class="attio-grid-card max-1580:grid-cols-3 mt-2.5 grid grid-cols-4 flex-wrap justify-between gap-4 p-4 max-xl:grid-cols-2 max-sm:grid-cols-1">
                    <!-- Menus cards -->
                    @foreach ($setting->getChildren() as $key => $child)
                        <a
                            class="flex items-center gap-3 rounded-lg p-2.5 transition-colors hover:bg-gray-50 dark:hover:bg-gray-950"
                            href="{{ $child->getUrl() }}"
                        >
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-600 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300">
                                <i class="{{ $child->getIcon() }} text-xl"></i>
                            </div>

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
</x-admin::layouts>
