<!-- CRM System Notifications Header Bell & Slack-Style Banners Component -->
<v-crm-header-notifications></v-crm-header-notifications>

@pushOnce('scripts')
    <script type="text/x-template" id="v-crm-header-notifications-template">
        <div class="relative">
            <!-- Bell Trigger Button with Unread Badge Matching Figma Design -->
            <button 
                type="button"
                @click="toggleDropdown"
                style="position: relative; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 9999px;"
                class="text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition-all focus:outline-none cursor-pointer"
                title="System Notifications"
            >
                <svg class="w-5 h-5 text-gray-800 dark:text-gray-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>

                <!-- Red Counter Badge directly on Bell (Always Visible) matching Image 1 -->
                <span 
                    v-if="unreadCount > 0"
                    style="position: absolute; top: 0px; right: 0px; min-width: 17px; height: 17px; padding: 0 4px; border-radius: 9999px; background-color: #ef4444; color: #ffffff; font-size: 10px; font-weight: 800; line-height: 17px; text-align: center; border: 2px solid #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.25); z-index: 10; display: flex; align-items: center; justify-content: center;"
                >
                    @{{ unreadCount > 99 ? '99+' : unreadCount }}
                </span>
            </button>

            <!-- Dropdown Menu -->
            <div 
                v-if="isOpen"
                style="width: 360px; max-width: 90vw; z-index: 10002;"
                class="absolute right-0 mt-2 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-2xl overflow-hidden"
            >
                <!-- Dropdown Header -->
                <div 
                    style="background-color: #f1f5f9; padding: 10px 14px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;"
                >
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <svg class="w-4 h-4 text-gray-700 dark:text-gray-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <h4 style="font-size: 11px; font-weight: 800; color: #0f172a; text-transform: uppercase; letter-spacing: 0.05em; margin: 0;">
                            Notifications
                            <span v-if="unreadCount > 0" style="color: #dc2626; font-weight: 900;">(@{{ unreadCount }} unread)</span>
                        </h4>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px;">
                        <!-- Sound Toggle (🔊 / 🔇) -->
                        <button 
                            type="button" 
                            @click="toggleSound"
                            style="font-size: 13px; cursor: pointer; background: none; border: none; padding: 2px; line-height: 1;"
                            :title="soundEnabled ? 'Alert Sound: ON (click to mute)' : 'Alert Sound: MUTED (click to unmute)'"
                        >
                            @{{ soundEnabled ? '🔊' : '🔇' }}
                        </button>

                        <button 
                            v-if="unreadCount > 0"
                            type="button" 
                            @click="markAllAsRead"
                            style="font-size: 11px; font-weight: 700; color: #2563eb; cursor: pointer; background: none; border: none; padding: 0; text-decoration: underline;"
                        >
                            Mark all read
                        </button>

                        <button 
                            v-if="hasReadNotifications"
                            type="button" 
                            @click="clearRead"
                            style="font-size: 11px; font-weight: 600; color: #64748b; cursor: pointer; background: none; border: none; padding: 0;"
                            title="Clear read notifications"
                        >
                            Clear
                        </button>

                        <button 
                            type="button" 
                            @click="fetchFeed"
                            style="font-size: 12px; cursor: pointer; background: none; border: none; padding: 0; opacity: 0.7;"
                            title="Refresh"
                        >
                            🔄
                        </button>
                    </div>
                </div>

                <!-- Scrollable Notifications List (Fixed Max Height 380px) -->
                <div 
                    style="max-height: 380px; overflow-y: auto; overscroll-behavior: contain;"
                    class="divide-y divide-gray-100 dark:divide-gray-800"
                >
                    <div 
                        v-if="notifications.length === 0"
                        style="padding: 24px; text-align: center; font-size: 12px; color: #64748b;"
                    >
                        ✨ No notifications yet.
                    </div>

                    <div 
                        v-for="item in notifications" 
                        :key="item.id"
                        @click="handleNotificationClick(item)"
                        style="padding: 12px; transition: all 0.15s ease; cursor: pointer; display: flex; align-items: flex-start; gap: 10px; user-select: none; border-bottom: 1px solid #f1f5f9;"
                        :style="!item.is_read 
                            ? 'border-left: 4px solid #2563eb; background-color: #f0f7ff;' 
                            : 'border-left: 4px solid transparent; background-color: #ffffff; opacity: 0.85;'"
                    >
                        <!-- Icon Avatar -->
                        <div style="flex-shrink: 0; margin-top: 2px;">
                            <span 
                                style="display: flex; height: 32px; width: 32px; align-items: center; justify-content: center; border-radius: 9999px; font-size: 14px; font-weight: bold; background-color: #f1f5f9;"
                                :style="{ backgroundColor: (item.accent_color || '#3b82f6') + '20', color: item.accent_color || '#3b82f6' }"
                            >
                                @{{ item.icon || '🔔' }}
                            </span>
                        </div>

                        <!-- Body Content -->
                        <div style="flex: 1; min-width: 0;">
                            <!-- Title & Unread Badges -->
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                <div style="display: flex; align-items: center; gap: 6px; min-width: 0; flex-wrap: wrap;">
                                    <p 
                                        style="font-size: 12px; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                        :style="item.is_read ? 'font-weight: 600; color: #334155;' : 'font-weight: 800; color: #0f172a;'"
                                    >
                                        @{{ item.customer_name || item.title }}
                                    </p>

                                    <!-- Dark Unread Message Count Badge -->
                                    <span 
                                        v-if="!item.is_read" 
                                        style="background-color: #0f172a; color: #ffffff; font-size: 9px; font-weight: 800; padding: 2px 7px; border-radius: 9999px; box-shadow: 0 1px 2px rgba(0,0,0,0.25); white-space: nowrap; display: inline-flex; align-items: center; letter-spacing: 0.02em;"
                                    >
                                        @{{ item.message_count && item.message_count > 1 ? item.message_count + ' unread' : '1 unread' }}
                                    </span>
                                </div>

                                <!-- Pulsing Unread Dot -->
                                <span 
                                    v-if="!item.is_read" 
                                    style="display: inline-block; width: 8px; height: 8px; border-radius: 9999px; background-color: #2563eb; box-shadow: 0 0 6px #3b82f6; flex-shrink: 0;"
                                ></span>
                            </div>

                            <!-- Subtitle (Pipeline • Stage) -->
                            <p v-if="item.subtitle" style="font-size: 10px; font-weight: 600; color: #64748b; margin: 2px 0 0 0;" class="truncate">
                                🏷️ @{{ item.subtitle }}
                            </p>

                            <!-- Message Snippet -->
                            <p 
                                style="font-size: 11px; margin: 4px 0 0 0; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                :style="item.is_read ? 'font-weight: 400; color: #64748b;' : 'font-weight: 600; color: #1e293b;'"
                            >
                                @{{ item.message }}
                            </p>

                            <!-- Source & Time Ago -->
                            <div style="margin-top: 6px; display: flex; align-items: center; justify-content: space-between; font-size: 10px; color: #94a3b8;">
                                <span 
                                    v-if="item.source" 
                                    style="font-weight: 700; color: #475569; background-color: #e2e8f0; padding: 1px 6px; border-radius: 4px; font-size: 9px;"
                                >
                                    @{{ item.source }}
                                </span>
                                <span style="font-weight: 500; color: #64748b;">@{{ item.time_ago }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Floating Slack-Style Banner Alerts Stack in Top-Right Corner -->
            <teleport to="body">
                <div 
                    style="position: fixed; top: 20px; right: 20px; z-index: 999999; display: flex; flex-direction: column; gap: 10px; width: 360px; max-width: calc(100vw - 32px); pointer-events: none;"
                    aria-live="polite"
                >
                    <transition-group name="slack-banner" tag="div" style="display: flex; flex-direction: column; gap: 10px;">
                        <div
                            v-for="banner in activeBanners"
                            :key="banner.bannerKey || banner.id"
                            @mouseenter="pauseBannerTimer(banner)"
                            @mouseleave="resumeBannerTimer(banner)"
                            style="pointer-events: auto; position: relative; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 12px 32px -4px rgba(0, 0, 0, 0.18), 0 4px 12px -2px rgba(0, 0, 0, 0.08); padding: 12px 14px; transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1); overflow: hidden; display: flex; flex-direction: column; gap: 6px; border-left: 5px solid;"
                            :style="{ borderLeftColor: banner.accent_color || '#3b82f6' }"
                            class="hover:shadow-2xl dark:bg-gray-900 dark:border-gray-800"
                        >
                            <!-- Banner Header: Icon, Category Badge, Count & Dismiss Button -->
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <div style="display: flex; align-items: center; gap: 6px; min-width: 0;">
                                    <span style="font-size: 15px; line-height: 1;">@{{ banner.icon }}</span>
                                    <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;" :style="{ color: banner.accent_color || '#3b82f6' }">
                                        @{{ banner.category_label }}
                                    </span>
                                    <span v-if="banner.message_count > 1" style="background: #fee2e2; color: #b91c1c; font-size: 9px; font-weight: 900; padding: 1px 5px; border-radius: 9999px;">
                                        +@{{ banner.message_count }}
                                    </span>
                                </div>

                                <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                                    <span style="font-size: 10px; color: #94a3b8; font-weight: 500;">
                                        @{{ banner.time_ago || 'Just now' }}
                                    </span>
                                    <button 
                                        type="button" 
                                        @click.stop="dismissBanner(banner.id)"
                                        style="border: none; background: transparent; color: #94a3b8; font-size: 14px; line-height: 1; padding: 2px 4px; border-radius: 4px; cursor: pointer;"
                                        class="hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800"
                                        title="Dismiss"
                                    >
                                        ✕
                                    </button>
                                </div>
                            </div>

                            <!-- Customer / Lead Title Line -->
                            <div style="display: flex; flex-direction: column; gap: 2px;">
                                <h5 style="font-size: 13px; font-weight: 700; color: #0f172a; margin: 0; line-height: 1.3;" class="dark:text-white truncate">
                                    @{{ banner.customer_name || banner.title }}
                                </h5>
                                <div v-if="banner.subtitle" style="font-size: 11px; color: #64748b; font-weight: 600; display: flex; align-items: center; gap: 4px;" class="dark:text-gray-400">
                                    <span>🏷️</span>
                                    <span class="truncate">@{{ banner.subtitle }}</span>
                                </div>
                            </div>

                            <!-- Message Snippet -->
                            <div style="font-size: 12px; color: #334155; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" class="dark:text-gray-300">
                                @{{ banner.message }}
                            </div>

                            <!-- Footer CTA and Source Badge -->
                            <div style="display: flex; align-items: center; justify-content: space-between; font-size: 10px; color: #64748b; margin-top: 2px; padding-top: 4px; border-top: 1px dashed #f1f5f9;" class="dark:border-gray-800">
                                <button 
                                    type="button"
                                    @click.stop="handleBannerClick(banner)"
                                    style="background: transparent; border: none; padding: 0; font-size: 11px; font-weight: 700; color: #2563eb; display: inline-flex; align-items: center; gap: 3px; cursor: pointer;"
                                    class="dark:text-blue-400 hover:underline"
                                    title="Open Record in CRM"
                                >
                                    <span>Click to open record</span>
                                    <span>➔</span>
                                </button>
                                <span v-if="banner.source" style="font-size: 9px; font-weight: 700; background: #f8fafc; color: #475569; padding: 1px 6px; border-radius: 4px; border: 1px solid #e2e8f0;" class="dark:bg-gray-800 dark:border-gray-700">
                                    @{{ banner.source }}
                                </span>
                            </div>

                            <!-- Remaining Time Progress Bar -->
                            <div 
                                style="position: absolute; bottom: 0; left: 0; height: 3px; transition: width 0.1s linear;" 
                                :style="{ 
                                    width: ((banner.remainingTime / banner.totalDuration) * 100) + '%',
                                    backgroundColor: banner.accent_color || '#3b82f6'
                                }"
                            ></div>
                        </div>
                    </transition-group>
                </div>
            </teleport>
        </div>
    </script>

    <style>
        .slack-banner-enter-active {
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .slack-banner-leave-active {
            transition: all 0.25s cubic-bezier(0.4, 0, 1, 1);
        }
        .slack-banner-enter-from {
            opacity: 0;
            transform: translateX(60px) scale(0.92);
        }
        .slack-banner-leave-to {
            opacity: 0;
            transform: translateX(60px) scale(0.9);
        }
        .slack-banner-move {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
    </style>

    <script type="module">
        app.component('v-crm-header-notifications', {
            template: '#v-crm-header-notifications-template',

            data() {
                return {
                    isOpen: false,
                    unreadCount: 0,
                    notifications: [],
                    activeBanners: [],
                    displayedBannerIds: new Set(),
                    soundEnabled: localStorage.getItem('crm_notification_sound_enabled') !== 'false',
                    timer: null,
                    bannerTickTimer: null,
                    lastNotifiedCount: null,
                    visibilityHandler: null,
                };
            },

            computed: {
                hasReadNotifications() {
                    return this.notifications.some(n => n.is_read);
                }
            },

            mounted() {
                this.fetchFeed();

                // Poll every 5 seconds for real-time responsiveness
                this.timer = setInterval(() => {
                    this.fetchFeed();
                }, 5000);

                // 100ms ticker for auto-dismiss timer and progress bar
                this.bannerTickTimer = setInterval(() => {
                    if (this.activeBanners.length === 0) return;

                    for (let i = this.activeBanners.length - 1; i >= 0; i--) {
                        const b = this.activeBanners[i];
                        if (!b.isPaused) {
                            b.remainingTime -= 100;
                            if (b.remainingTime <= 0) {
                                this.activeBanners.splice(i, 1);
                            }
                        }
                    }
                }, 100);

                if ('Notification' in window && Notification.permission === 'default') {
                    Notification.requestPermission();
                }

                // Page visibility guard: pause 5s polling when tab is hidden, resume immediately when visible
                this.visibilityHandler = () => {
                    if (document.hidden) {
                        if (this.timer) {
                            clearInterval(this.timer);
                            this.timer = null;
                        }
                    } else {
                        this.fetchFeed();
                        if (!this.timer) {
                            this.timer = setInterval(() => {
                                this.fetchFeed();
                            }, 5000);
                        }
                    }
                };
                document.addEventListener('visibilitychange', this.visibilityHandler);

                window.addEventListener('click', this.handleOutsideClick, true);
            },

            beforeUnmount() {
                if (this.timer) {
                    clearInterval(this.timer);
                }
                if (this.bannerTickTimer) {
                    clearInterval(this.bannerTickTimer);
                }
                if (this.visibilityHandler) {
                    document.removeEventListener('visibilitychange', this.visibilityHandler);
                }

                window.removeEventListener('click', this.handleOutsideClick, true);
            },

            methods: {
                handleOutsideClick(event) {
                    if (this.isOpen && this.$el && !this.$el.contains(event.target)) {
                        this.isOpen = false;
                    }
                },

                toggleDropdown() {
                    this.isOpen = !this.isOpen;
                    if (this.isOpen) {
                        this.fetchFeed();
                    }
                },

                closeDropdown() {
                    this.isOpen = false;
                },

                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    localStorage.setItem('crm_notification_sound_enabled', this.soundEnabled ? 'true' : 'false');
                    if (this.soundEnabled) {
                        this.playChime();
                    }
                },

                getBannerKey(item) {
                    return item.id + '_' + (item.message_count || 1);
                },

                fetchFeed() {
                    this.$axios.get("{{ route('admin.crm_notifications.feed') }}")
                        .then((response) => {
                            const newUnread = response.data.unread_count || 0;
                            const newNotifications = response.data.notifications || [];

                            if (this.lastNotifiedCount !== null) {
                                // Find unread notifications whose current version has not yet been displayed as a banner
                                const unshown = newNotifications.filter(item => {
                                    return !item.is_read && !this.displayedBannerIds.has(this.getBannerKey(item));
                                });

                                if (unshown.length > 0) {
                                    // Play sound once per poll cycle if enabled
                                    if (this.soundEnabled) {
                                        this.playChime();
                                    }

                                    // Display up to 3 newest as Slack-style banners
                                    unshown.slice(0, 3).forEach(item => {
                                        this.triggerSlackBanner(item);
                                    });

                                    // Auto-refresh Kanban board and Datagrids
                                    if (this.$emitter) {
                                        this.$emitter.emit('reload-datagrids');
                                    }
                                }
                            } else {
                                // First load: seed displayedBannerIds with all existing unread notifications so page load does not flood screen
                                newNotifications.forEach(item => {
                                    this.displayedBannerIds.add(this.getBannerKey(item));
                                });
                            }

                            this.unreadCount = newUnread;
                            this.notifications = newNotifications;
                            this.lastNotifiedCount = newUnread;
                        })
                        .catch(() => {});
                },

                triggerSlackBanner(notif) {
                    const bannerKey = this.getBannerKey(notif);

                    // Suppress banner popup if user is already viewing the exact lead details page
                    if (notif.lead_id) {
                        const currentPath = window.location.pathname;
                        if (currentPath.includes('/leads/view/' + notif.lead_id)) {
                            this.displayedBannerIds.add(bannerKey);
                            return;
                        }
                    }

                    this.displayedBannerIds.add(bannerKey);

                    const banner = {
                        ...notif,
                        bannerKey: bannerKey,
                        totalDuration: 7000,
                        remainingTime: 7000,
                        isPaused: false,
                    };

                    // Replace any currently showing banner for the same notification ID
                    this.activeBanners = this.activeBanners.filter(b => b.id !== notif.id);
                    this.activeBanners.unshift(banner);

                    // Keep maximum 4 banners visible simultaneously
                    if (this.activeBanners.length > 4) {
                        this.activeBanners.pop();
                    }

                    // Also dispatch desktop notification if tab is in background
                    if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
                        try {
                            new Notification(notif.customer_name ? (notif.category_label + ' - ' + notif.customer_name) : notif.title, {
                                body: notif.message || 'New notification in CRM',
                                icon: '/favicon.ico'
                            });
                        } catch (e) {}
                    }
                },

                pauseBannerTimer(banner) {
                    banner.isPaused = true;
                },

                resumeBannerTimer(banner) {
                    banner.isPaused = false;
                },

                dismissBanner(bannerId) {
                    this.activeBanners = this.activeBanners.filter(b => b.id !== bannerId);
                },

                safeNavigate(url) {
                    if (!url) return;
                    try {
                        const parsed = new URL(url, window.location.origin);
                        // Stay strictly on current host/origin (localhost:8000, 127.0.0.1:8000, etc.)
                        window.location.href = parsed.pathname + parsed.search + parsed.hash;
                    } catch (e) {
                        window.location.href = url;
                    }
                },

                handleBannerClick(banner) {
                    // Mark as read in backend
                    if (!banner.is_read) {
                        this.$axios.post("{{ route('admin.crm_notifications.read', ':id') }}".replace(':id', banner.id))
                            .then(() => {
                                banner.is_read = true;
                                if (this.unreadCount > 0) this.unreadCount--;
                                const match = this.notifications.find(n => n.id === banner.id);
                                if (match) match.is_read = true;
                            })
                            .catch(() => {});
                    }

                    // Dismiss from banner stack
                    this.dismissBanner(banner.id);

                    // Navigate directly to record safely on current origin
                    if (banner.redirect_url) {
                        this.safeNavigate(banner.redirect_url);
                    }
                },

                handleNotificationClick(item) {
                    if (!item.is_read) {
                        this.$axios.post("{{ route('admin.crm_notifications.read', ':id') }}".replace(':id', item.id))
                            .then(() => {
                                item.is_read = true;
                                if (this.unreadCount > 0) this.unreadCount--;
                            })
                            .catch(() => {});
                    }

                    this.isOpen = false;

                    if (item.redirect_url) {
                        this.safeNavigate(item.redirect_url);
                    }
                },

                markAllAsRead() {
                    this.$axios.post("{{ route('admin.crm_notifications.read_all') }}")
                        .then(() => {
                            this.unreadCount = 0;
                            this.notifications.forEach(n => n.is_read = true);
                            this.activeBanners = [];
                        })
                        .catch(() => {});
                },

                clearRead() {
                    this.$axios.post("{{ route('admin.crm_notifications.clear_read') }}")
                        .then(() => {
                            this.notifications = this.notifications.filter(n => !n.is_read);
                        })
                        .catch(() => {});
                },

                playChime() {
                    try {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if (!AudioContext) return;
                        const ctx = new AudioContext();
                        if (ctx.state === 'suspended') {
                            ctx.resume();
                        }
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();

                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(659.25, ctx.currentTime); // E5
                        osc.frequency.setValueAtTime(880.00, ctx.currentTime + 0.1); // A5

                        gain.gain.setValueAtTime(0.25, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);

                        osc.connect(gain);
                        gain.connect(ctx.destination);

                        osc.start();
                        osc.stop(ctx.currentTime + 0.4);
                    } catch (e) {}
                }
            }
        });
    </script>
@endPushOnce
