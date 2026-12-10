@php
    $currentUser = auth()->guard('user')->user();
    $isGlobalAdmin = (! $currentUser || $currentUser->view_permission === 'global' || $currentUser->role?->permission_type === 'all');
    $currentScope = request('lead_scope') ?? session('active_lead_scope', $isGlobalAdmin ? 'all' : 'mine');
    $isKanban = ($isKanbanContext ?? false);
@endphp

@if ($isKanban)
    <!-- Scope Switcher: My Leads vs Branch Leads (Kanban View) -->
    <div class="inline-flex items-center rounded-lg border border-gray-300 bg-gray-100 p-0.5 text-xs font-medium dark:border-gray-800 dark:bg-gray-800">
        <button
            type="button"
            @click="setLeadScope('mine')"
            :class="leadScope === 'mine'
                ? 'bg-white text-brandColor font-semibold shadow-xs dark:bg-gray-900 dark:text-brandColor'
                : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 transition-all"
        >
            <span class="icon-settings-user text-sm"></span>
            <span>@lang('admin::app.leads.index.scope.my-leads')</span>
        </button>

        <button
            type="button"
            @click="setLeadScope('branch')"
            :class="leadScope === 'branch'
                ? 'bg-white text-brandColor font-semibold shadow-xs dark:bg-gray-900 dark:text-brandColor'
                : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 transition-all"
        >
            <span class="icon-settings-group text-sm"></span>
            <span>{{ $isGlobalAdmin ? trans('admin::app.leads.index.scope.all-leads') : trans('admin::app.leads.index.scope.branch-leads') }}</span>
        </button>
    </div>
@else
    <!-- Scope Switcher: My Leads vs Branch Leads (Table View) -->
    <div class="inline-flex items-center rounded-lg border border-gray-300 bg-gray-100 p-0.5 text-xs font-medium dark:border-gray-800 dark:bg-gray-800">
        <a
            href="{{ route('admin.leads.index', array_merge(request()->query(), ['lead_scope' => 'mine'])) }}"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 transition-all {{ $currentScope === 'mine' ? 'bg-white text-brandColor font-semibold shadow-xs dark:bg-gray-900 dark:text-brandColor' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}"
        >
            <span class="icon-settings-user text-sm"></span>
            <span>@lang('admin::app.leads.index.scope.my-leads')</span>
        </a>

        <a
            href="{{ route('admin.leads.index', array_merge(request()->query(), ['lead_scope' => 'branch'])) }}"
            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-3 py-1.5 transition-all {{ $currentScope !== 'mine' ? 'bg-white text-brandColor font-semibold shadow-xs dark:bg-gray-900 dark:text-brandColor' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}"
        >
            <span class="icon-settings-group text-sm"></span>
            <span>{{ $isGlobalAdmin ? trans('admin::app.leads.index.scope.all-leads') : trans('admin::app.leads.index.scope.branch-leads') }}</span>
        </a>
    </div>
@endif
