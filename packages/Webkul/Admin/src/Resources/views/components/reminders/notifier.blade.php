<!-- Reminder Floating Notifier Component -->
<v-reminder-notifier></v-reminder-notifier>

@pushOnce('scripts')
    <script type="text/x-template" id="v-reminder-notifier-template">
        <Teleport to="body">
            <div class="fixed top-20 right-6 z-[99999] flex flex-col gap-3 max-w-sm w-full pointer-events-none">
                <div 
                    v-for="item in visibleReminders" 
                    :key="item.id"
                    class="pointer-events-auto bg-white dark:bg-gray-900 border-2 border-amber-500 rounded-xl shadow-2xl p-4 transition-all duration-300 transform scale-100 animate-pulse-short"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-300 text-lg shadow-xs">
                                ⏰
                            </span>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h4 class="text-xs font-extrabold text-gray-900 dark:text-white uppercase tracking-wider">
                                        Follow-up Reminder Due
                                    </h4>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 animate-ping">
                                        ●
                                    </span>
                                </div>
                                <p class="text-[11px] text-amber-600 dark:text-amber-400 font-bold">
                                    @{{ item.schedule_from }}
                                </p>
                            </div>
                        </div>

                        <button 
                            type="button"
                            @click="dismiss(item.id)"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-sm font-bold p-1"
                            title="Dismiss"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="mt-2.5 text-xs text-gray-700 dark:text-gray-300">
                        <div class="font-bold text-gray-900 dark:text-white text-sm mb-0.5">
                            @{{ item.title }}
                        </div>
                        <div v-if="item.lead_title" class="text-blue-600 dark:text-blue-400 font-semibold text-xs flex items-center gap-1 mt-1">
                            <span>📋</span> Lead: @{{ item.lead_title }}
                        </div>
                        <div v-if="item.comment" class="mt-1.5 text-gray-600 dark:text-gray-300 text-[11px] bg-amber-50/70 dark:bg-gray-800/80 p-2.5 rounded-md border border-amber-200/60 dark:border-gray-700 leading-relaxed">
                            "@{{ item.comment }}"
                        </div>
                    </div>

                    <div class="mt-3.5 flex items-center justify-between gap-2 pt-2.5 border-t border-gray-100 dark:border-gray-800">
                        <button
                            type="button"
                            @click="dismiss(item.id)"
                            class="text-xs text-gray-500 hover:text-gray-800 dark:text-gray-400 font-medium transition-colors"
                        >
                            Snooze / Dismiss
                        </button>

                        <a 
                            v-if="item.view_url"
                            :href="getSafeUrl(item.view_url)"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition-all shadow-xs"
                        >
                            Open Lead ➔
                        </a>
                    </div>
                </div>
            </div>
        </Teleport>
    </script>

    <script type="module">
        const STORAGE_KEY_NOTIFIED = 'crm_reminder_notified_ids';
        const STORAGE_KEY_DISMISSED = 'crm_reminder_dismissed_ids';

        const getSessionIds = (key) => {
            try {
                const val = localStorage.getItem(key) || sessionStorage.getItem(key);
                return val ? JSON.parse(val) : [];
            } catch (e) {
                return [];
            }
        };

        const saveSessionIds = (key, ids) => {
            try {
                localStorage.setItem(key, JSON.stringify(ids));
            } catch (e) {}
            try {
                sessionStorage.setItem(key, JSON.stringify(ids));
            } catch (e) {}
        };

        app.component('v-reminder-notifier', {
            template: '#v-reminder-notifier-template',

            data() {
                return {
                    reminders: [],
                    dismissedIds: getSessionIds(STORAGE_KEY_DISMISSED),
                    timer: null,
                    notifiedIds: getSessionIds(STORAGE_KEY_NOTIFIED),
                    lastWhatsAppTimestamp: null,
                };
            },

            computed: {
                visibleReminders() {
                    const isFormPage = window.location.pathname.includes('/edit') || window.location.pathname.includes('/create');
                    if (isFormPage) {
                        return [];
                    }

                    return this.reminders.filter(r => !this.dismissedIds.includes(r.id)).slice(0, 3);
                }
            },

            watch: {
                reminders: {
                    handler(newList) {
                        if (!newList || newList.length === 0) return;
                        const unnotified = newList.filter(r => !this.notifiedIds.includes(r.id) && !this.dismissedIds.includes(r.id));
                        if (unnotified.length > 0) {
                            unnotified.forEach(r => {
                                if (!this.notifiedIds.includes(r.id)) {
                                    this.notifiedIds.push(r.id);
                                }
                                if (this.$emitter) {
                                    this.$emitter.emit('add-flash', { 
                                        type: 'warning', 
                                        message: '⏰ Follow-up Reminder Due: ' + (r.title || 'Follow-up') + (r.lead_title ? ' (Lead: ' + r.lead_title + ')' : '') 
                                    });
                                }
                            });
                            saveSessionIds(STORAGE_KEY_NOTIFIED, this.notifiedIds);
                            this.playChime();
                            this.triggerDesktopPush(unnotified[0]);
                        }
                    },
                    deep: true,
                }
            },

            mounted() {
                this.requestNotificationPermission();
                this.checkReminders();
                this.checkWhatsApp();

                // Poll every 10 seconds for due reminders and inbound WhatsApp messages
                this.timer = setInterval(() => {
                    this.checkReminders();
                    if (!window.location.pathname.includes('/whatsapp')) {
                        this.checkWhatsApp();
                    }
                }, 10000);

                window.addEventListener('reminder:refresh', () => {
                    this.checkReminders();
                });
            },

            beforeUnmount() {
                if (this.timer) {
                    clearInterval(this.timer);
                }
            },

            methods: {
                requestNotificationPermission() {
                    if (window.Notification && Notification.permission === 'default') {
                        try {
                            Notification.requestPermission();
                        } catch (e) {}
                    }
                },

                checkReminders() {
                    this.$axios.get("{{ route('admin.dashboard.reminders.due') }}")
                        .then((response) => {
                            this.reminders = response.data.reminders || [];
                        })
                        .catch(() => {});
                },

                checkWhatsApp() {
                    this.$axios.get("{{ route('admin.whatsapp.index') }}")
                        .then((response) => {
                            const convs = response.data.data || [];
                            if (convs.length > 0) {
                                const topConv = convs[0];
                                if (this.lastWhatsAppTimestamp && topConv.last_message_at && topConv.last_message_at > this.lastWhatsAppTimestamp) {
                                    if (topConv.last_message_direction === 'inbound') {
                                        if (this.$emitter) {
                                            this.$emitter.emit('add-flash', {
                                                type: 'info',
                                                message: '💬 New WhatsApp from ' + (topConv.contact_name || topConv.phone_number) + ': ' + (topConv.last_message ? (topConv.last_message.length > 40 ? topConv.last_message.substring(0, 40) + '...' : topConv.last_message) : 'New message')
                                            });
                                        }
                                        this.playChime();
                                        if (window.Notification && Notification.permission === 'granted') {
                                            try {
                                                new Notification('💬 WhatsApp from ' + (topConv.contact_name || topConv.phone_number), {
                                                    body: topConv.last_message || 'New incoming message',
                                                    icon: '/favicon.ico'
                                                });
                                            } catch (e) {}
                                        }
                                    }
                                }
                                this.lastWhatsAppTimestamp = topConv.last_message_at;
                            }
                        })
                        .catch(() => {});
                },

                dismiss(id) {
                    if (!this.dismissedIds.includes(id)) {
                        this.dismissedIds.push(id);
                        saveSessionIds(STORAGE_KEY_DISMISSED, this.dismissedIds);
                    }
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
                        osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                        osc.frequency.setValueAtTime(880, ctx.currentTime + 0.15); // A5

                        gain.gain.setValueAtTime(0.2, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);

                        osc.connect(gain);
                        gain.connect(ctx.destination);

                        osc.start();
                        osc.stop(ctx.currentTime + 0.5);
                    } catch (e) {}
                },

                getSafeUrl(url) {
                    if (!url) return '#';
                    try {
                        const parsed = new URL(url, window.location.origin);
                        return parsed.pathname + parsed.search + parsed.hash;
                    } catch (e) {
                        return url;
                    }
                },

                triggerDesktopPush(reminder) {
                    if (window.Notification && Notification.permission === 'granted') {
                        try {
                            const notif = new Notification('⏰ Follow-up Reminder Due!', {
                                body: (reminder.title || 'Follow-up') + (reminder.lead_title ? ' - Lead: ' + reminder.lead_title : ''),
                                icon: '{{ core()->getConfigData('general.general.admin_logo.logo_image') ? Storage::url(core()->getConfigData('general.general.admin_logo.logo_image')) : asset('favicon.ico') }}'
                            });

                            notif.onclick = () => {
                                if (reminder.view_url) {
                                    try {
                                        const parsed = new URL(reminder.view_url, window.location.origin);
                                        window.location.href = parsed.pathname + parsed.search + parsed.hash;
                                    } catch (e) {
                                        window.location.href = reminder.view_url;
                                    }
                                }
                            };
                        } catch (e) {}
                    }
                }
            }
        });
    </script>
@endPushOnce
