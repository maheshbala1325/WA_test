<div
    id="admin-sidebar"
    ref="sidebar"
    class="duration-80 fixed top-[60px] z-[10002] h-full w-[200px] border-gray-300 bg-white pt-4 transition-all group-[.sidebar-collapsed]/container:w-[70px] dark:border-gray-800 dark:bg-gray-900 max-lg:hidden ltr:border-r rtl:border-l"
>
    <div class="journal-scroll h-[calc(100vh-100px)] overflow-hidden group-[.sidebar-collapsed]/container:overflow-visible">
        <nav class="sidebar-rounded grid w-full gap-2">
            <!-- Navigation Menu -->
            @foreach (menu()->getItems('admin') as $menuItem)
                @php
                    $hasActiveChild = $menuItem->haveChildren() && collect($menuItem->getChildren())->contains(fn($child) => $child->isActive());
                    $isActive = $menuItem->isActive() || $hasActiveChild;
                @endphp

                <div 
                    class="px-4 relative group/item {{ $isActive ? 'active' : 'inactive' }}"
                    @mouseleave="hoveringMenu = ''"
                >
                    <a
                        class="flex gap-2 p-2 items-center cursor-pointer rounded-lg transition-all {{ $isActive ? 'bg-brandColor text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 hover:dark:bg-gray-950 font-medium' }} peer"
                        href="{{ $menuItem->getUrl() }}"
                        @mouseover="hoveringMenu='{{$menuItem->getKey()}}'"
                    >
                        <span class="{{ $menuItem->getIcon() }} text-2xl {{ $isActive ? 'text-white' : 'text-gray-500 dark:text-gray-400'}}"></span>

                        <div class="flex-1 min-w-0 flex justify-between items-center whitespace-nowrap group-[.sidebar-collapsed]/container:hidden {{ $isActive ? 'text-white font-semibold' : 'text-gray-600 dark:text-gray-300 font-medium' }} group">
                            <p class="truncate text-sm">{{ $menuItem->getName() }}</p>

                            @if ( ! in_array($menuItem->getKey(), ['settings', 'configuration']) && $menuItem->haveChildren())
                                <i class="icon-right-arrow rtl:icon-left-arrow invisible text-2xl group-hover/item:visible {{ $isActive ? 'text-white' : ''}}"></i>
                            @endif
                        </div>
                    </a>

                    <!-- Submenu -->
                    @if (
                        ! in_array($menuItem->getKey(), ['settings', 'configuration'])
                        && $menuItem->haveChildren()
                    )
                        <div
                            class="absolute top-0 hidden flex-col bg-white dark:bg-gray-900 border-r border-gray-300 dark:border-gray-800 shadow-xl z-[1000] min-w-[160px] ltr:left-full rtl:right-full py-3 rounded-r-lg"
                            :class="[hoveringMenu == '{{$menuItem->getKey()}}' ? '!flex' : 'hidden']"
                            @mouseleave="hoveringMenu = ''"
                        >
                            <nav class="grid w-full gap-1">
                                @foreach ($menuItem->getChildren() as $subMenuItem)
                                    <div class="px-3 group/item {{ $subMenuItem->isActive() ? 'active' : 'inactive' }}">
                                        <a
                                            href="{{ $subMenuItem->getUrl() }}"
                                            class="flex gap-2.5 p-2 items-center cursor-pointer rounded-lg {{ $subMenuItem->isActive() ? 'bg-brandColor text-white font-semibold' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 hover:dark:bg-gray-950 font-medium' }} peer text-sm"
                                        >
                                            <p class="whitespace-nowrap {{ $subMenuItem->isActive() ? 'text-white' : ''}}">
                                                {{ $subMenuItem->getName() }}
                                            </p>
                                        </a>
                                    </div>
                                @endforeach
                            </nav>
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>
    </div>

    {!! view_render_event('admin.layout.sidebar.toggle.before') !!}

    <!-- Collapse menu -->
    <v-sidebar-collapse></v-sidebar-collapse>

    {!! view_render_event('admin.layout.sidebar.toggle.after') !!}
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-sidebar-collapse-template"
    >
        <div
            class="fixed bottom-0 w-full max-w-[200px] cursor-pointer border-t border-gray-200 bg-white px-4 transition-all duration-300 hover:bg-gray-100 dark:border-gray-800 dark:bg-gray-900 dark:hover:bg-gray-950 max-lg:hidden"
            :class="{'max-w-[70px]': isCollapsed}"
            :title="isCollapsed
                ? '@lang('admin::app.layouts.sidebar.expand')'
                : '@lang('admin::app.layouts.sidebar.collapse')'"
            @click="toggle"
        >
            <div class="flex items-center gap-2.5 p-1.5">
                <span
                    class="icon-left-arrow text-2xl transition-all"
                    :class="[isCollapsed ? 'ltr:rotate-[180deg] rtl:rotate-[0]' : 'ltr:rotate-[0] rtl:rotate-[180deg]']"
                ></span>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-sidebar-collapse', {
            template: '#v-sidebar-collapse-template',

            data() {
                return {
                    isCollapsed: {{ request()->cookie('sidebar_collapsed') ?? 0 }},
                }
            },

            methods: {
                toggle() {
                    this.isCollapsed = parseInt(this.isCollapsedCookie()) ? 0 : 1;

                    var expiryDate = new Date();

                    expiryDate.setMonth(expiryDate.getMonth() + 1);

                    document.cookie = 'sidebar_collapsed=' + this.isCollapsed + '; path=/; expires=' + expiryDate.toGMTString();

                    this.$root.$refs.appLayout.classList.toggle('sidebar-collapsed');

                    this.$root.$refs.appLayout.classList.toggle('sidebar-not-collapsed');
                },

                isCollapsedCookie() {
                    const cookies = document.cookie.split(';');

                    for (const cookie of cookies) {
                        const [name, value] = cookie.trim().split('=');

                        if (name === 'sidebar_collapsed') {
                            return value;
                        }
                    }

                    return 0;
                },
            },
        });
    </script>
@endPushOnce