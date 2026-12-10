<!-- Reminder Header Bell Component -->
<v-reminder-header-bell></v-reminder-header-bell>

@pushOnce('scripts')
    <script type="text/x-template" id="v-reminder-header-bell-template">
        <div class="relative">
            <!-- Follow-up Clock Trigger Button with Counter Badge Matching Figma Design -->
            <button 
                type="button" 
                @click="toggleDropdown"
                style="position: relative; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 9999px;"
                class="text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 transition-all focus:outline-none cursor-pointer"
                title="Follow-up Reminders"
            >
                <svg class="w-5 h-5 text-gray-800 dark:text-gray-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>

                <!-- Orange Badge directly on Clock Symbol matching Image 1 -->
                <span 
                    v-if="totalCount > 0"
                    style="position: absolute; top: 0px; right: 0px; min-width: 17px; height: 17px; padding: 0 4px; border-radius: 9999px; background-color: #f59e0b; color: #ffffff; font-size: 10px; font-weight: 800; line-height: 17px; text-align: center; border: 2px solid #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.25); z-index: 10; display: flex; align-items: center; justify-content: center;"
                >
                    @{{ totalCount > 99 ? '99+' : totalCount }}
                </span>
            </button>

            <!-- Dropdown Menu -->
            <div 
                v-if="isOpen"
                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-2xl z-[10002] overflow-hidden"
            >
                <!-- Header -->
                <div class="flex items-center justify-between px-4 py-3 bg-amber-50/80 dark:bg-amber-950/40 border-b border-gray-200 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                            Follow-up Reminders (@{{ totalCount }})
                        </h4>
                    </div>
                </div>

                <!-- Reminders List -->
                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
                    <div 
                        v-if="reminders.length === 0"
                        class="p-6 text-center text-xs text-gray-500 dark:text-gray-400"
                    >
                        ✨ No pending reminders due right now.
                    </div>

                    <div 
                        v-for="item in reminders" 
                        :key="item.id"
                        class="p-3.5 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-all"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-bold text-xs text-gray-900 dark:text-white">
                                @{{ item.title }}
                            </div>
                            <span 
                                :class="item.is_overdue ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300'"
                                class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0"
                            >
                                @{{ item.schedule_from }}
                            </span>
                        </div>

                        <div v-if="item.lead_title" class="text-blue-600 dark:text-blue-400 text-xs font-semibold mt-1">
                            📋 @{{ item.lead_title }}
                        </div>

                        <div v-if="item.comment" class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 italic bg-gray-50 dark:bg-gray-800/60 p-2 rounded border border-gray-100 dark:border-gray-800">
                            "@{{ item.comment }}"
                        </div>

                        <div class="mt-2.5 flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <button
                                type="button"
                                @click="markCompleted(item.id)"
                                class="text-[11px] text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 font-bold flex items-center gap-1"
                            >
                                ✓ Mark Completed
                            </button>

                            <a 
                                v-if="item.view_url"
                                :href="item.view_url"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition-all"
                            >
                                Open Lead ➔
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-reminder-header-bell', {
            template: '#v-reminder-header-bell-template',

            data() {
                return {
                    isOpen: false,
                    reminders: [],
                    totalCount: 0,
                    timer: null,
                };
            },

            mounted() {
                this.checkReminders();
                // Check every 15 seconds
                this.timer = setInterval(() => {
                    this.checkReminders();
                }, 15000);

                window.addEventListener('reminder:refresh', () => {
                    this.checkReminders();
                });

                window.addEventListener('click', this.handleOutsideClick, true);
            },

            beforeUnmount() {
                if (this.timer) {
                    clearInterval(this.timer);
                }

                window.removeEventListener('click', this.handleOutsideClick, true);
            },

            methods: {
                toggleDropdown() {
                    this.isOpen = !this.isOpen;
                    if (this.isOpen) {
                        this.checkReminders();
                    }
                },

                handleOutsideClick(event) {
                    if (this.isOpen && this.$el && !this.$el.contains(event.target)) {
                        this.isOpen = false;
                    }
                },

                closeDropdown() {
                    this.isOpen = false;
                },

                checkReminders() {
                    this.$axios.get("{{ route('admin.dashboard.reminders.due') }}")
                        .then((response) => {
                            this.reminders = response.data.reminders || [];
                            this.totalCount = response.data.total_count ?? this.reminders.length;
                        })
                        .catch(() => {});
                },

                markCompleted(id) {
                    this.$axios.post("{{ route('admin.dashboard.reminders.done', ':id') }}".replace(':id', id))
                        .then(() => {
                            this.reminders = this.reminders.filter(r => r.id !== id);
                            if (this.totalCount > 0) {
                                this.totalCount--;
                            }
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: 'Follow-up marked as completed!'
                            });
                            if (window.dispatchEvent) {
                                window.dispatchEvent(new CustomEvent('reminder:refresh'));
                            }
                        })
                        .catch(() => {});
                }
            }
        });
    </script>
@endPushOnce
