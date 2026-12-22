@php
    $activeTab = $activeTab ?? 'customers';
@endphp

<div class="attio-tabs-bar">
    <a
        href="{{ route('admin.customer_database.index') }}"
        class="attio-tab-item {{ $activeTab === 'customers' ? 'is-active' : '' }}"
    >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
        </svg>
        <span>@lang('customer_database::app.index.tabs.customers')</span>
    </a>

    @if (bouncer()->hasPermission('whatsapp_broadcast'))
        <a
            href="{{ route('admin.whatsapp_broadcast.index') }}"
            class="attio-tab-item {{ $activeTab === 'broadcast' ? 'is-active' : '' }}"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
            </svg>
            <span>@lang('customer_database::app.index.tabs.broadcast')</span>
        </a>
    @endif
</div>
