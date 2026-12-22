<header class="attio-header sticky top-0 z-[10001] flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 transition-all dark:border-gray-800 dark:bg-gray-900" style="min-width: max-content;">
    <!-- Logo -->
    <div class="flex items-center gap-2.5">
        <!-- Sidebar Menu -->
        <x-admin::layouts.sidebar.mobile />

        <a href="{{ route('admin.dashboard.index') }}" class="flex items-center gap-2.5 group focus:outline-none">
            @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                <img
                    class="h-8 max-w-[160px] object-contain"
                    src="{{ Storage::url($logo) }}"
                    alt="Kick start by KADIT"
                />
            @else
                <span class="attio-brand-mark">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 4v16" />
                        <path d="M18 4L9 12l9 8" />
                    </svg>
                </span>
                <span class="flex flex-col max-sm:hidden">
                    <span class="attio-brand-title">
                        Kick start
                    </span>
                    <span class="attio-brand-sub">
                        by KADIT
                    </span>
                </span>
            @endif
        </a>
    </div>

    <div class="flex items-center gap-1.5 max-md:hidden">
        <!-- Mega Search Bar -->
        @include('admin::components.layouts.header.desktop.mega-search')
    </div>

    <div class="flex items-center gap-2 sm:gap-3">
        <div class="md:hidden">
            <!-- Mega Search Bar -->
            @include('admin::components.layouts.header.mobile.mega-search')
        </div>
        
        <!-- Team Online Presence Pill (Stacked Avatars + Team (N) + Dot) matching Figma Image 1 -->
        @include('admin::components.layouts.header.team-presence')

        <!-- Follow-up Reminders Clock -->
        <x-admin::reminders.header-bell />

        <!-- System Event Notifications Bell -->
        <x-admin::notifications.header-bell />
        
        <!-- Admin profile -->
        <x-admin::dropdown position="bottom-{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'left' : 'right' }}">
            <x-slot:toggle>
                @php
                    $user = auth()->guard('user')->user();
                    $parts = explode(' ', trim($user?->name ?? 'User'));
                    $userInitials = count($parts) >= 2
                        ? strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1))
                        : strtoupper(substr($user?->name ?? 'U', 0, 2));
                @endphp

                @if ($user?->image)
                    <button class="flex h-8 w-8 cursor-pointer overflow-hidden rounded-full border border-gray-200 hover:opacity-85 focus:outline-none dark:border-gray-700">
                        <img
                            src="{{ $user->image_url }}"
                            class="h-full w-full object-cover"
                        />
                    </button>
                @else
                    <button class="attio-avatar-btn focus:outline-none">
                        {{ $userInitials }}
                    </button>
                @endif
            </x-slot>

            <!-- Admin Dropdown -->
            <x-slot:content class="mt-2 border-t-0 !p-0">
                <div class="flex items-center gap-1.5 border border-x-0 border-b-gray-300 px-5 py-2.5 dark:border-gray-800">
                    @if ($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
                        <img
                            src="{{ Storage::url($logo) }}"
                            alt="{{ config('app.name') }}"
                            width="24"
                            height="24"
                        />
                    @else
                        <img
                            src="{{ request()->cookie('dark_mode') ? vite()->asset('images/dark-logo.svg') : vite()->asset('images/logo.svg') }}"
                            id="logo-image"
                            alt="{{ config('app.name') }}"
                            width="24"
                            height="24"
                        />
                    @endif

                    <!-- Version -->
                    <p class="text-gray-400">
                        @lang('admin::app.layouts.app-version', ['version' => core()->version()])
                    </p>
                </div>

                <div class="grid gap-1 pb-2.5">
                    <div class="px-5 py-2 text-sm text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800 mb-1">
                        <div class="font-semibold text-gray-800 dark:text-white">{{ $user->name }}</div>
                        <div class="text-xs">{{ $user->role->name ?? 'User' }}</div>
                    </div>

                    <a
                        class="cursor-pointer px-5 py-2 text-base text-gray-800 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-950"
                        href="{{ route('admin.user.account.edit') }}"
                    >
                        @lang('admin::app.layouts.my-account')
                    </a>

                    <!--Admin logout-->
                    <x-admin::form
                        method="DELETE"
                        action="{{ route('admin.session.destroy') }}"
                        id="adminLogout"
                    >
                    </x-admin::form>

                    <a
                        class="cursor-pointer px-5 py-2 text-base text-gray-800 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-950"
                        href="{{ route('admin.session.destroy') }}"
                        onclick="sessionStorage.clear(); event.preventDefault(); window.location.replace('{{ route('admin.session.destroy') }}');"
                    >
                        @lang('admin::app.layouts.sign-out')
                    </a>
                </div>
            </x-slot>
        </x-admin::dropdown>
    </div>
</header>

