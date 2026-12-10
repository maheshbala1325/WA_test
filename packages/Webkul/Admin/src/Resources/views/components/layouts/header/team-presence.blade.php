<!-- Header Team Presence Pill & Availability Popover Component -->
<v-header-team-presence></v-header-team-presence>

@pushOnce('scripts')
    <script type="text/x-template" id="v-header-team-presence-template">
        <div class="relative">
            <!-- Pill Button Matching Figma Design -->
            <button
                type="button"
                @click="isOpen = !isOpen"
                class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-2.5 py-1 text-xs font-semibold text-gray-800 shadow-2xs transition-all hover:bg-gray-50 hover:border-gray-300 focus:outline-none cursor-pointer dark:border-gray-700 dark:bg-gray-850 dark:text-gray-200 dark:hover:bg-gray-800"
                title="Team Availability"
            >
                <!-- Overlapping Initials Avatar Bubbles -->
                <div class="flex items-center -space-x-1.5 overflow-hidden">
                    <span
                        v-for="(ag, idx) in previewAgents"
                        :key="ag.id"
                        :style="getAvatarStyle(idx)"
                        class="inline-flex h-6 w-6 items-center justify-center rounded-full border-2 border-white text-[10px] font-bold leading-none shadow-2xs dark:border-gray-900"
                        :title="ag.name + ' (' + ag.status + ')'"
                    >
                        @{{ ag.initials }}
                    </span>
                    <!-- Fallback if no agents loaded yet -->
                    <span 
                        v-if="previewAgents.length === 0"
                        class="inline-flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-blue-100 text-blue-700 text-[10px] font-bold leading-none shadow-2xs dark:border-gray-900"
                    >
                        {{ strtoupper(substr(auth()->guard('user')->user()?->name ?? 'AG', 0, 2)) }}
                    </span>
                </div>

                <!-- Team Count -->
                <span class="font-semibold text-xs text-gray-800 dark:text-gray-200 whitespace-nowrap">
                    Team (@{{ onlineCount }})
                </span>

                <!-- Status Dot -->
                <span 
                    :style="{ backgroundColor: statusColor }"
                    class="h-2 w-2 rounded-full inline-block shrink-0 transition-colors"
                ></span>
            </button>

            <!-- Availability Popover Dropdown -->
            <div
                v-if="isOpen"
                style="position: absolute; right: 0; top: calc(100% + 8px); width: 330px; background-color: #18181b !important; color: #ffffff !important; border: 1px solid #27272a; border-radius: 14px; box-shadow: 0 20px 30px -5px rgba(0, 0, 0, 0.6), 0 10px 10px -5px rgba(0, 0, 0, 0.4); z-index: 10005; overflow: hidden;"
            >
                <!-- Header -->
                <div style="padding: 14px 16px 10px 16px; border-bottom: 1px solid #27272a; display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <div style="font-size: 10px; font-weight: 800; letter-spacing: 0.12em; color: #a1a1aa; text-transform: uppercase;">
                            YOUR AVAILABILITY
                        </div>
                        <div style="font-size: 13px; font-weight: 700; color: #f4f4f5; margin-top: 4px;">
                            @{{ currentAgentName || 'Agent' }}
                        </div>
                    </div>
                    <span 
                        :style="{ backgroundColor: statusColor + '20', color: statusColor, borderColor: statusColor + '50' }"
                        style="font-size: 10px; font-weight: 700; text-transform: capitalize; padding: 2px 8px; border-radius: 9999px; border-width: 1px; border-style: solid;"
                    >
                        @{{ presenceStatus }}
                    </span>
                </div>

                <!-- 2 Manual Status Options (Online & Busy) -->
                <div style="padding: 8px 12px; display: flex; flex-direction: column; gap: 4px;">
                    <button
                        type="button"
                        @click="handleManualSelection('online')"
                        :style="presenceStatus === 'online' ? 'border: 2px solid #3b82f6 !important; background-color: rgba(59, 130, 246, 0.14) !important;' : 'border: 1px solid transparent; background-color: transparent;'"
                        style="padding: 7px 10px; border-radius: 8px; text-align: left; display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: all 0.15s ease;"
                        class="hover:bg-zinc-800/80"
                    >
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="background-color: #22c55e; height: 8px; width: 8px; border-radius: 9999px; display: inline-block; shrink: 0;"></span>
                            <span style="font-size: 12px; font-weight: 700; color: #ffffff;">Online</span>
                        </div>
                        <span v-if="presenceStatus === 'online'" style="color: #3b82f6; font-size: 14px; font-weight: 800;">✓</span>
                    </button>

                    <button
                        type="button"
                        @click="handleManualSelection('busy')"
                        :style="presenceStatus === 'busy' ? 'border: 2px solid #3b82f6 !important; background-color: rgba(59, 130, 246, 0.14) !important;' : 'border: 1px solid transparent; background-color: transparent;'"
                        style="padding: 7px 10px; border-radius: 8px; text-align: left; display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: all 0.15s ease;"
                        class="hover:bg-zinc-800/80"
                    >
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="background-color: #ef4444; height: 8px; width: 8px; border-radius: 9999px; display: inline-block; shrink: 0;"></span>
                            <span style="font-size: 12px; font-weight: 700; color: #ffffff;">Busy</span>
                        </div>
                        <span v-if="presenceStatus === 'busy'" style="color: #3b82f6; font-size: 14px; font-weight: 800;">✓</span>
                    </button>
                </div>

                <!-- Section 2: Group Agents List -->
                <div style="padding: 12px 16px; border-top: 1px solid #27272a; background-color: #141416;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 10px; font-weight: 800; letter-spacing: 0.12em; color: #a1a1aa; text-transform: uppercase;">
                            GROUP AGENTS
                        </span>
                        <span style="font-size: 11px; font-weight: 700; color: #f4f4f5;">
                            @{{ agents.length }}
                        </span>
                    </div>
                    <p style="font-size: 10px; color: #71717a; margin-top: 2px;">
                        Members of your group.
                    </p>

                    <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 8px; max-height: 180px; overflow-y: auto;">
                        <div 
                            v-for="ag in agents"
                            :key="ag.id"
                            style="display: flex; align-items: center; justify-content: space-between;"
                        >
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="position: relative;">
                                    <div style="height: 28px; width: 28px; border-radius: 9999px; background-color: #27272a; color: #e4e4e7; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center;">
                                        @{{ ag.initials }}
                                    </div>
                                    <span 
                                        :style="ag.status === 'online' ? 'background-color: #22c55e;' : (ag.status === 'busy' ? 'background-color: #ef4444;' : (ag.status === 'away' ? 'background-color: #f59e0b;' : 'background-color: #71717a;'))"
                                        style="position: absolute; bottom: -1px; right: -1px; height: 8px; width: 8px; border-radius: 9999px; border: 1.5px solid #18181b;"
                                    ></span>
                                </div>
                                <div>
                                    <div style="font-size: 11px; font-weight: 700; color: #f4f4f5;">
                                        @{{ ag.name }} <span v-if="ag.is_current" style="color: #a1a1aa; font-weight: 400;">(you)</span>
                                    </div>
                                    <div style="font-size: 10px; color: #71717a;">
                                        @{{ ag.role || 'Sales Agent' }}
                                    </div>
                                </div>
                            </div>

                            <span 
                                :style="ag.status === 'online' ? 'color: #22c55e;' : (ag.status === 'busy' ? 'color: #ef4444;' : (ag.status === 'away' ? 'color: #f59e0b;' : 'color: #71717a;'))"
                                style="font-size: 10px; font-weight: 700; text-transform: capitalize;"
                            >
                                @{{ ag.status }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-header-team-presence', {
            template: '#v-header-team-presence-template',

            data() {
                return {
                    isOpen: false,
                    presenceStatus: 'online',
                    manualPreference: localStorage.getItem('crm_presence_manual') || 'online',
                    currentAgentName: '{{ auth()->guard('user')->user()?->name ?? 'Agent' }}',
                    agents: [],
                    onlineCount: 1,
                    timer: null,
                    blurTimer: null,
                    broadcastChannel: null,
                };
            },

            computed: {
                previewAgents() {
                    if (!this.agents || this.agents.length === 0) {
                        return [];
                    }
                    // Show up to 3 agents (matching the Figma preview: AG, AG, MT)
                    const onlineFirst = [...this.agents].sort((a, b) => {
                        if (a.status === 'online' && b.status !== 'online') return -1;
                        if (a.status !== 'online' && b.status === 'online') return 1;
                        return 0;
                    });
                    return onlineFirst.slice(0, 3);
                },

                statusColor() {
                    switch (this.presenceStatus) {
                        case 'online': return '#22c55e';
                        case 'busy': return '#ef4444';
                        case 'away': return '#f59e0b';
                        case 'offline': return '#71717a';
                        default: return '#22c55e';
                    }
                }
            },

            mounted() {
                this.fetchPresence();

                // Poll every 15 seconds
                this.timer = setInterval(() => {
                    this.fetchPresence();
                }, 15000);

                // Setup broadcast channel for instant multi-tab sync
                if ('BroadcastChannel' in window) {
                    try {
                        this.broadcastChannel = new BroadcastChannel('crm_presence_channel');
                        this.broadcastChannel.onmessage = (event) => {
                            if (event.data && event.data.type === 'presence_updated') {
                                this.fetchPresence();
                            }
                        };
                    } catch (e) {}
                }

                // Window event listener for in-page updates
                window.addEventListener('crm:presence-updated', () => {
                    this.fetchPresence();
                });

                window.addEventListener('click', this.handleOutsideClick, true);

                // Auto-away detection when switching away from this CRM window/tab
                document.addEventListener('visibilitychange', this.handleVisibilityChange);
                window.addEventListener('blur', this.handleWindowBlur);
                window.addEventListener('focus', this.handleWindowFocus);
            },

            beforeUnmount() {
                if (this.timer) {
                    clearInterval(this.timer);
                }
                if (this.blurTimer) {
                    clearTimeout(this.blurTimer);
                }
                if (this.broadcastChannel) {
                    this.broadcastChannel.close();
                }
                window.removeEventListener('click', this.handleOutsideClick, true);
                document.removeEventListener('visibilitychange', this.handleVisibilityChange);
                window.removeEventListener('blur', this.handleWindowBlur);
                window.removeEventListener('focus', this.handleWindowFocus);
            },

            methods: {
                handleOutsideClick(event) {
                    if (this.isOpen && this.$el && !this.$el.contains(event.target)) {
                        this.isOpen = false;
                    }
                },

                handleManualSelection(status) {
                    this.manualPreference = status;
                    try {
                        localStorage.setItem('crm_presence_manual', status);
                    } catch (e) {}
                    this.setPresence(status, true);
                },

                handleVisibilityChange() {
                    if (document.hidden) {
                        // User switched away from this CRM tab/window
                        if (this.presenceStatus === 'online') {
                            this.setPresence('away', false);
                        }
                    } else {
                        // User returned to CRM window
                        if (this.manualPreference === 'online' && this.presenceStatus === 'away') {
                            this.setPresence('online', false);
                        }
                    }
                },

                handleWindowBlur() {
                    clearTimeout(this.blurTimer);
                    this.blurTimer = setTimeout(() => {
                        if (!document.hasFocus() && this.presenceStatus === 'online') {
                            this.setPresence('away', false);
                        }
                    }, 2000);
                },

                handleWindowFocus() {
                    clearTimeout(this.blurTimer);
                    if (this.manualPreference === 'online' && this.presenceStatus === 'away') {
                        this.setPresence('online', false);
                    }
                },

                getAvatarStyle(idx) {
                    const palettes = [
                        { bg: '#dbeafe', color: '#1e40af' }, // Blue
                        { bg: '#fee2e2', color: '#b91c1c' }, // Rose/Red
                        { bg: '#fef3c7', color: '#92400e' }, // Amber
                        { bg: '#dcfce7', color: '#15803d' }, // Emerald
                        { bg: '#f3e8ff', color: '#7e22ce' }, // Purple
                    ];
                    const chosen = palettes[idx % palettes.length];
                    return {
                        backgroundColor: chosen.bg,
                        color: chosen.color,
                    };
                },

                fetchPresence() {
                    this.$axios.get("{{ route('admin.dashboard.team_presence') }}")
                        .then((response) => {
                            if (response.data) {
                                this.agents = response.data.online_agents || [];
                                this.onlineCount = response.data.online_agents_count ?? this.agents.filter(a => a.status === 'online').length ?? 1;
                                const backendStatus = response.data.agent_presence;
                                if (backendStatus === 'busy') {
                                    this.manualPreference = 'busy';
                                }
                                this.presenceStatus = backendStatus || this.presenceStatus || 'online';
                                if (response.data.agent_name) {
                                    this.currentAgentName = response.data.agent_name;
                                }
                            }
                        })
                        .catch(() => {});
                },

                setPresence(status, showToast = true) {
                    this.presenceStatus = status;
                    this.$axios.post("{{ route('admin.dashboard.team_presence.update') }}", { presence: status })
                        .then(() => {
                            // Update current agent in list
                            const current = this.agents.find(a => a.is_current);
                            if (current) {
                                current.status = status;
                            }
                            this.onlineCount = this.agents.filter(a => a.status === 'online').length;

                            if (showToast && this.$emitter) {
                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: 'Status updated to ' + status.charAt(0).toUpperCase() + status.slice(1)
                                });
                            }

                            // Notify other tabs / components
                            if (this.broadcastChannel) {
                                this.broadcastChannel.postMessage({ type: 'presence_updated', status });
                            }
                            window.dispatchEvent(new CustomEvent('crm:presence-updated', { detail: { status } }));
                        })
                        .catch(() => {});
                }
            }
        });
    </script>
@endPushOnce
