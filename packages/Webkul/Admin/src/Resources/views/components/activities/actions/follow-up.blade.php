@props([
    'entity' => null,
    'entityControlName' => null,
])

@php
    $allUsers = \Webkul\User\Models\User::with('groups')
        ->select('id', 'name', 'email', 'status')
        ->where('status', 1)
        ->get()
        ->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'groups' => $u->groups->pluck('name', 'id')->toArray(),
            ];
        });

    $currentUserId = auth()->guard('user')->id();
    $defaultLeadOwnerId = $entity?->user_id ?? $currentUserId;

    // Determine if lead is finalized to Won or Lost stage
    $isInitiallyClosed = false;
    if ($entity && method_exists($entity, 'stage')) {
        $isInitiallyClosed = in_array($entity->stage?->code, ['won', 'lost']);
    } elseif ($entity && isset($entity->stage) && is_object($entity->stage)) {
        $isInitiallyClosed = in_array($entity->stage->code ?? null, ['won', 'lost']);
    } elseif ($entity && isset($entity->stage_id)) {
        $st = \Webkul\Lead\Models\Stage::find($entity->stage_id);
        $isInitiallyClosed = in_array($st?->code, ['won', 'lost']);
    }

    // Resolve lead branch
    $leadBranchName = null;
    $leadBranchId = null;
    if ($entity) {
        $rawBranch = $entity->branch ?? ($entity->branches ?? ($entity->lead_branch ?? null));
        if (! $rawBranch && method_exists($entity, 'attribute_values')) {
            $branchVal = $entity->attribute_values->first(function ($val) {
                return in_array($val->attribute?->code, ['branch', 'branches', 'lead_branch']);
            });
            $rawBranch = $branchVal?->integer_value ?? ($branchVal?->text_value ?? null);
        }

        if ($rawBranch) {
            $group = \Webkul\User\Models\Group::find($rawBranch);
            if ($group) {
                $leadBranchName = $group->name;
                $leadBranchId = $group->id;
            } else {
                $opt = \Webkul\Attribute\Models\AttributeOption::find($rawBranch);
                if ($opt) {
                    $matchedG = \Webkul\User\Models\Group::all()->first(fn ($g) => stripos($opt->name, $g->name) !== false || stripos($g->name, $opt->name) !== false);
                    $leadBranchName = $matchedG ? $matchedG->name : $opt->name;
                    $leadBranchId = $matchedG ? $matchedG->id : $opt->id;
                }
            }
        }

        // If no lead branch found yet, resolve from lead owner's or current user's group
        if (! $leadBranchId) {
            $owner = $entity->user ?? auth()->guard('user')->user();
            if ($owner && $owner->groups && $owner->groups->isNotEmpty()) {
                $firstG = $owner->groups->first();
                $leadBranchName = $firstG->name;
                $leadBranchId = $firstG->id;
            }
        }
    }

    // Authoritative Application Server Time (Asia/Kolkata)
    $serverNow = \Carbon\Carbon::now(config('app.timezone', 'Asia/Kolkata'));
    $serverDateStr = $serverNow->format('Y-m-d');
    $serverTimeStr = $serverNow->format('H:i');
    $serverIsoString = $serverNow->toIso8601String();
    $serverTomorrowStr = $serverNow->copy()->addDay()->format('Y-m-d');
    $serverNextMonStr = $serverNow->copy()->next(\Carbon\Carbon::MONDAY)->format('Y-m-d');
    $serverTimestamp = $serverNow->getTimestamp() * 1000;
@endphp

<!-- Follow-up Vue Component -->
<v-followup-activity
    ref="followUpActionComponent"
    :entity="{{ json_encode($entity) }}"
    entity-control-name="{{ $entityControlName }}"
    :available-users="{{ json_encode($allUsers) }}"
    :current-user-id="{{ json_encode($currentUserId) }}"
    :default-owner-id="{{ json_encode($defaultLeadOwnerId) }}"
    :lead-branch-name="{{ json_encode($leadBranchName) }}"
    :lead-branch-id="{{ json_encode($leadBranchId) }}"
    :is-initially-closed="{{ json_encode($isInitiallyClosed) }}"
    server-now="{{ $serverIsoString }}"
    server-date="{{ $serverDateStr }}"
    server-time="{{ $serverTimeStr }}"
    server-tomorrow="{{ $serverTomorrowStr }}"
    server-next-monday="{{ $serverNextMonStr }}"
    :server-timestamp="{{ $serverTimestamp }}"
></v-followup-activity>

@pushOnce('scripts')
    <script type="text/x-template" id="v-followup-activity-template">
        <div>
            <!-- Follow-up / Reminder Action Button -->
            <button
                type="button"
                :disabled="isLeadClosed"
                @click="!isLeadClosed && openModal()"
                :style="isLeadClosed ? 'background-color: #f3f4f6; color: #9ca3af; cursor: not-allowed;' : 'background-color: #fef08a; color: #854d0e;'"
                :class="isLeadClosed ? 'opacity-60 cursor-not-allowed' : 'hover:opacity-90 hover:shadow-xs'"
                class="flex h-[60px] w-[72px] text-xs flex-col items-center justify-center gap-1 rounded-lg border border-transparent font-medium transition-all"
                :title="isLeadClosed ? 'Follow-up cannot be scheduled on Won or Lost leads' : 'Schedule Follow-up & Set Reminder'"
            >
                <span class="icon-calendar text-xl" :style="isLeadClosed ? 'color: #9ca3af;' : 'color: #854d0e;'"></span>

                <span>Follow-up</span>
            </button>

            <Teleport to="body">
                <x-admin::form
                    v-slot="{ meta, errors, handleSubmit }"
                    as="div"
                    ref="modalForm"
                >
                <form @submit="handleSubmit($event, save)">
                    <x-admin::modal 
                        ref="followUpModal"
                        position="top-center"
                    >
                        <x-slot:header>
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300 text-base">
                                    ⏰
                                </span>
                                <div>
                                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                        Schedule Follow-up & Set Reminder
                                    </h3>
                                    <p class="text-xs text-gray-500">Log discussion notes, schedule callback, and notify assigned agents</p>
                                </div>
                            </div>
                        </x-slot>

                        <x-slot:content>
                            <div style="max-height: calc(85vh - 160px); overflow-y: auto; padding-right: 6px;">
                                <!-- Activity Type (Call / Follow-up) -->
                                <x-admin::form.control-group.control
                                    type="hidden"
                                    name="type"
                                    value="call"
                                />

                                <!-- Follow-up Identifier -->
                                <input
                                    type="hidden"
                                    name="is_follow_up"
                                    value="1"
                                />

                                <!-- Lead Id -->
                                <x-admin::form.control-group.control
                                    type="hidden"
                                    ::name="entityControlName"
                                    ::value="entity.id"
                                />

                                <!-- Follow-up Subject / Purpose -->
                                <x-admin::form.control-group class="!mb-3">
                                    <x-admin::form.control-group.label class="required">
                                        Follow-up Purpose / Subject
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="text"
                                        name="title"
                                        rules="required|max:120"
                                        v-model="title"
                                        placeholder="e.g. Call back regarding loan document collection"
                                    />

                                    <x-admin::form.control-group.error control-name="title" />
                                </x-admin::form.control-group>

                                <!-- Notes Related to Lead -->
                                <x-admin::form.control-group class="!mb-3">
                                    <x-admin::form.control-group.label class="required">
                                        Lead Discussion Notes & Next Action
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="textarea"
                                        name="comment"
                                        rules="required"
                                        v-model="comment"
                                        rows="2"
                                        placeholder="Enter conversation summary, customer feedback, next steps, documents requested..."
                                    />

                                    <x-admin::form.control-group.error control-name="comment" />
                                </x-admin::form.control-group>

                                <!-- Reminder Schedule Date & Time (Option 2: Compact Inline Date + Time) -->
                                <x-admin::form.control-group class="!mb-3">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <x-admin::form.control-group.label class="required font-semibold text-gray-800 dark:text-gray-200 !mb-0 text-xs">
                                            Connect-back Date & Time
                                        </x-admin::form.control-group.label>

                                        <!-- Selected live preview badge -->
                                        <span class="text-xs font-bold text-amber-800 dark:text-amber-200 bg-amber-100 dark:bg-amber-950/80 px-2 py-0.5 rounded-md border border-amber-300 dark:border-amber-800/60">
                                            ⏰ @{{ formattedPreview }}
                                        </span>
                                    </div>

                                    <!-- Quick 1-Click Shortcut Chips -->
                                    <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                        <button 
                                            type="button" 
                                            @click="applyPreset('30m')"
                                            :style="activePreset === '30m' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important;' : ''"
                                            :class="activePreset === '30m' ? 'shadow-xs font-bold' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:border-amber-400'"
                                            class="px-2.5 py-1 rounded text-xs border transition-all cursor-pointer select-none"
                                        >
                                            ⚡ In 30 mins
                                        </button>

                                        <button 
                                            type="button" 
                                            @click="applyPreset('2h')"
                                            :style="activePreset === '2h' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important;' : ''"
                                            :class="activePreset === '2h' ? 'shadow-xs font-bold' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:border-amber-400'"
                                            class="px-2.5 py-1 rounded text-xs border transition-all cursor-pointer select-none"
                                        >
                                            ⚡ In 2 hrs
                                        </button>

                                        <button 
                                            type="button" 
                                            @click="applyPreset('tomorrow_10am')"
                                            :style="activePreset === 'tomorrow_10am' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important;' : ''"
                                            :class="activePreset === 'tomorrow_10am' ? 'shadow-xs font-bold' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:border-amber-400'"
                                            class="px-2.5 py-1 rounded text-xs border transition-all cursor-pointer select-none"
                                        >
                                            ☀️ Tomorrow 10 AM
                                        </button>

                                        <button 
                                            type="button" 
                                            @click="applyPreset('tomorrow_3pm')"
                                            :style="activePreset === 'tomorrow_3pm' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important;' : ''"
                                            :class="activePreset === 'tomorrow_3pm' ? 'shadow-xs font-bold' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:border-amber-400'"
                                            class="px-2.5 py-1 rounded text-xs border transition-all cursor-pointer select-none"
                                        >
                                            🌤️ Tomorrow 3 PM
                                        </button>

                                        <button 
                                            type="button" 
                                            @click="applyPreset('next_monday')"
                                            :style="activePreset === 'next_monday' ? 'background-color: #d97706 !important; color: #ffffff !important; border-color: #b45309 !important;' : ''"
                                            :class="activePreset === 'next_monday' ? 'shadow-xs font-bold' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:border-amber-400'"
                                            class="px-2.5 py-1 rounded text-xs border transition-all cursor-pointer select-none"
                                        >
                                            📅 Next Mon 10 AM
                                        </button>
                                    </div>

                                    <!-- Compact 2-Column Inline Date & Time Selector -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/40">
                                        <!-- Date Selector -->
                                        <div>
                                            <label for="followup_callback_date" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1 cursor-pointer">
                                                📅 Callback Date
                                            </label>
                                            <input 
                                                id="followup_callback_date"
                                                ref="dateInput"
                                                type="date" 
                                                v-model="selectedDateStr" 
                                                @click.stop="togglePicker('dateInput')"
                                                @blur="onPickerBlur('dateInput')"
                                                @change="onDateChange"
                                                :min="minDate"
                                                class="w-full text-xs py-1.5 px-2.5 rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 cursor-pointer"
                                            />
                                        </div>

                                        <!-- Time Input Selector -->
                                        <div>
                                            <div class="flex items-center justify-between mb-1">
                                                <label for="followup_callback_time" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 cursor-pointer">
                                                    🕒 Callback Time
                                                </label>
                                                <span v-if="isToday && minTime" class="text-[10px] text-amber-600 dark:text-amber-400 font-medium">
                                                    (Min: @{{ minTime }})
                                                </span>
                                            </div>
                                            <input 
                                                id="followup_callback_time"
                                                ref="timeInput"
                                                type="time" 
                                                v-model="selectedTimeSlot" 
                                                @click.stop="togglePicker('timeInput')"
                                                @blur="onPickerBlur('timeInput')"
                                                @change="onTimeChange"
                                                :min="minTime"
                                                class="w-full text-xs py-1.5 px-2.5 rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:outline-none focus:ring-1 focus:ring-blue-500 cursor-pointer"
                                            />
                                            <p v-if="isPastTimeSelected" class="text-[11px] text-red-500 font-semibold mt-1">
                                                ⚠️ Please select a future time
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Hidden input for form submission -->
                                    <input 
                                        type="hidden" 
                                        name="schedule_from" 
                                        :value="computedScheduleFrom" 
                                    />
                                    <x-admin::form.control-group.error control-name="schedule_from" />
                                </x-admin::form.control-group>

                                <!-- Assign Sales Agent(s) (Strictly Branch-Scoped Multi-select) -->
                                <x-admin::form.control-group class="!mb-3">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <x-admin::form.control-group.label class="font-semibold text-gray-800 dark:text-gray-200 !mb-0">
                                            Assign to Sales Agent(s)
                                            <span v-if="leadBranchName" class="text-xs font-normal text-blue-600 dark:text-blue-400">
                                                (🏢 @{{ leadBranchName }} Branch)
                                            </span>
                                        </x-admin::form.control-group.label>
                                    </div>

                                    <!-- Agent Multi-select Pill Selector (Branch Agents Only) -->
                                    <div class="rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/60 p-2.5">
                                        <div v-if="displayedUsers.length === 0" class="py-3 text-center text-xs text-gray-500 dark:text-gray-400">
                                            No sales agents found in @{{ leadBranchName ? leadBranchName + ' Branch' : 'this branch' }}.
                                        </div>
                                        <div v-else class="flex flex-wrap gap-2 max-h-36 overflow-y-auto pr-1">
                                            <div 
                                                v-for="user in displayedUsers" 
                                                :key="user.id"
                                                @click="toggleUser(user.id)"
                                                :style="selectedUserIds.includes(user.id) ? 'background-color: #2563eb !important; color: #ffffff !important; border-color: #2563eb !important;' : ''"
                                                :class="selectedUserIds.includes(user.id) ? 'shadow-xs' : 'bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-700 hover:border-blue-400'"
                                                class="flex items-center gap-1.5 px-3 py-1.5 rounded-md border text-xs font-semibold cursor-pointer transition-all select-none"
                                            >
                                                <span v-if="selectedUserIds.includes(user.id)" class="text-xs font-bold" style="color: #ffffff !important;">✓</span>
                                                <span v-else class="text-gray-400">+</span>
                                                <span :style="selectedUserIds.includes(user.id) ? 'color: #ffffff !important;' : ''">@{{ user.name }}</span>
                                                <span class="text-[10px]" :style="selectedUserIds.includes(user.id) ? 'color: rgba(255, 255, 255, 0.85) !important;' : 'opacity: 0.75;'">(@{{ user.email }})</span>
                                            </div>
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2">
                                            Selected: <strong>@{{ selectedUserIds.length }}</strong> agent(s) from @{{ leadBranchName ? leadBranchName + ' Branch' : 'this branch' }} will receive reminder notifications.
                                        </p>
                                    </div>

                                    <!-- Hidden participant inputs for submission -->
                                    <template v-for="(userId, idx) in selectedUserIds" :key="userId">
                                        <input 
                                            type="hidden" 
                                            :name="'participants[users][' + idx + ']'" 
                                            :value="userId"
                                        />
                                    </template>
                                </x-admin::form.control-group>

                                <!-- In-App Reminder Notification Status -->
                                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/50 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-base">🔔</span>
                                        <div class="text-xs">
                                            <div class="font-bold text-amber-900 dark:text-amber-200">Instant Alert & Push Notification Active</div>
                                            <div class="text-[11px] text-amber-700 dark:text-amber-400">Assigned agents will receive an audio chime and top-right reminder banner</div>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200">
                                        Enabled
                                    </span>
                                </div>
                            </div>
                        </x-slot>

                        <x-slot:footer>
                            <div class="flex items-center justify-end gap-2 w-full">
                                <button
                                    type="button"
                                    @click="$refs.followUpModal.close()"
                                    class="px-3 py-2 text-xs font-semibold rounded-md border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-all"
                                >
                                    Cancel
                                </button>

                                <x-admin::button
                                    class="primary-button !bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-xs font-bold"
                                    title="Save Follow-up & Set Reminder"
                                    ::loading="isStoring"
                                    ::disabled="isStoring"
                                />
                            </div>
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>
        </Teleport>
    </div>
</script>

<script type="module">
    app.component('v-followup-activity', {
        template: '#v-followup-activity-template',

        props: [
            'entity',
            'entityControlName',
            'availableUsers',
            'currentUserId',
            'defaultOwnerId',
            'leadBranchName',
            'leadBranchId',
            'isInitiallyClosed',
            'serverNow',
            'serverDate',
            'serverTime',
            'serverTomorrow',
            'serverNextMonday',
            'serverTimestamp',
        ],

        data() {
            const pad = (n) => String(n).padStart(2, '0');

            // Authoritative server date and time (isolated from client OS clock manipulation)
            const todayStr = this.serverDate || (() => {
                const d = new Date();
                return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            })();

            const tmrwStr = this.serverTomorrow || (() => {
                const d = new Date();
                d.setDate(d.getDate() + 1);
                return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            })();

            // Server-based current time
            let serverHour = 10;
            let serverMin = 0;
            if (this.serverTime && this.serverTime.includes(':')) {
                const parts = this.serverTime.split(':');
                serverHour = parseInt(parts[0], 10);
                serverMin = parseInt(parts[1], 10);
            }

            // Pick next available 30 min slot or +1 hour based on server time
            const nextSlotHour = (serverMin >= 30) ? (serverHour + 1) : serverHour;
            const nextSlotMin = (serverMin >= 30) ? '00' : '30';
            const defaultSlot = (nextSlotHour >= 9 && nextSlotHour <= 19) ? `${pad(nextSlotHour)}:${nextSlotMin}` : '10:00';
            const defaultDate = (serverHour >= 19) ? tmrwStr : todayStr;

            return {
                isStoring: false,
                isClosed: !!this.isInitiallyClosed,
                currentStageCode: this.isInitiallyClosed ? 'closed' : ((this.entity?.stage?.code || '').toLowerCase()),
                title: 'Follow-up Call with ' + (this.entity?.person?.name || this.entity?.title || 'Customer'),
                comment: '',
                selectedUserIds: [],

                // Date & Time selection state
                selectedDateStr: defaultDate,
                minDate: todayStr,
                todayStr: todayStr,
                tomorrowStr: tmrwStr,
                nextMondayStr: this.serverNextMonday,
                selectedTimeSlot: defaultSlot,
                activePreset: '',
                activePicker: null,
                loadTimestamp: Date.now(),
            };
        },

        mounted() {
            this.initSelectedUsers();

            this.$emitter.on('lead-stage-updated', (stage) => {
                if (stage && stage.code) {
                    const code = String(stage.code).toLowerCase();
                    this.currentStageCode = code;
                    this.isClosed = ['won', 'lost'].includes(code);
                }
            });
        },

        computed: {
            isLeadClosed() {
                if (this.entityControlName !== 'lead_id') {
                    return false;
                }
                return this.isClosed || ['won', 'lost'].includes(this.currentStageCode);
            },

            isToday() {
                return this.selectedDateStr === this.todayStr;
            },

            currentServerMinutes() {
                const elapsedMillis = Math.max(0, Date.now() - this.loadTimestamp);
                const currentServerMillis = (this.serverTimestamp || Date.now()) + elapsedMillis;
                const d = new Date(currentServerMillis);
                const pad = (n) => String(n).padStart(2, '0');
                return `${pad(d.getHours())}:${pad(d.getMinutes())}`;
            },

            minTime() {
                if (this.isToday) {
                    return this.currentServerMinutes;
                }
                return null;
            },

            isPastTimeSelected() {
                if (this.isToday && this.selectedTimeSlot) {
                    return this.selectedTimeSlot < this.minTime;
                }
                return false;
            },

            todayDisplay() {
                return this.todayStr;
            },

            tomorrowDisplay() {
                return this.tomorrowStr;
            },

                computedScheduleFrom() {
                    const timeVal = this.selectedTimeSlot || '10:00';
                    const cleanTime = timeVal.length === 5 ? timeVal + ':00' : timeVal;
                    return `${this.selectedDateStr} ${cleanTime}`;
                },

                formattedPreview() {
                    try {
                        const dt = new Date(this.computedScheduleFrom.replace(' ', 'T'));
                        if (isNaN(dt.getTime())) return this.computedScheduleFrom;
                        return dt.toLocaleString('en-US', {
                            weekday: 'short',
                            day: 'numeric',
                            month: 'short',
                            hour: 'numeric',
                            minute: '2-digit',
                            hour12: true,
                        });
                    } catch (e) {
                        return this.computedScheduleFrom;
                    }
                },

                branchAgents() {
                    if (!this.leadBranchName && !this.leadBranchId) {
                        return this.availableUsers;
                    }

                    const bName = (this.leadBranchName || '').toLowerCase().trim();
                    const bId = this.leadBranchId;

                    return this.availableUsers.filter(user => {
                        if (user.groups) {
                            for (const [groupId, groupName] of Object.entries(user.groups)) {
                                const gn = (groupName || '').toLowerCase().trim();
                                if (groupId == bId || gn.includes(bName) || bName.includes(gn)) {
                                    return true;
                                }
                            }
                        }
                        return false;
                    });
                },

                displayedUsers() {
                    return this.branchAgents;
                }
            },

            methods: {
                initSelectedUsers() {
                    const branchUserIds = this.branchAgents.map(u => u.id);
                    if (this.defaultOwnerId && branchUserIds.includes(this.defaultOwnerId)) {
                        this.selectedUserIds = [this.defaultOwnerId];
                    } else if (this.currentUserId && branchUserIds.includes(this.currentUserId)) {
                        this.selectedUserIds = [this.currentUserId];
                    } else if (branchUserIds.length > 0) {
                        this.selectedUserIds = [branchUserIds[0]];
                    } else {
                        this.selectedUserIds = [];
                    }
                },

                openModal() {
                    if (this.isLeadClosed) {
                        this.$emitter.emit('add-flash', {
                            type: 'warning',
                            message: 'Follow-up cannot be scheduled on Won or Lost leads.',
                        });
                        return;
                    }

                    if (this.selectedUserIds.length === 0) {
                        this.initSelectedUsers();
                    }
                    this.$refs.followUpModal.open();
                },

                onDateChange() {
                    this.activePreset = '';
                    this.activePicker = null;
                    if (this.isToday && this.isPastTimeSelected) {
                        const next = new Date(Date.now() + 15 * 60 * 1000);
                        const pad = (n) => String(n).padStart(2, '0');
                        this.selectedTimeSlot = `${pad(next.getHours())}:${pad(next.getMinutes())}`;
                    }
                },

                onTimeChange() {
                    this.activePreset = '';
                    this.activePicker = null;
                    if (this.isToday && this.isPastTimeSelected) {
                        const next = new Date(Date.now() + 15 * 60 * 1000);
                        const pad = (n) => String(n).padStart(2, '0');
                        this.selectedTimeSlot = `${pad(next.getHours())}:${pad(next.getMinutes())}`;
                        this.$emitter.emit('add-flash', { 
                            type: 'warning', 
                            message: 'Past time cannot be selected. Adjusted to upcoming slot.' 
                        });
                    }
                },

                togglePicker(pickerName) {
                    const el = this.$refs[pickerName];
                    if (!el) return;

                    if (this.activePicker === pickerName) {
                        el.blur();
                        this.activePicker = null;
                    } else {
                        this.activePicker = pickerName;
                        if (typeof el.showPicker === 'function') {
                            try {
                                el.showPicker();
                            } catch (e) {
                                el.focus();
                            }
                        } else {
                            el.focus();
                        }
                    }
                },

                onPickerBlur(pickerName) {
                    setTimeout(() => {
                        if (this.activePicker === pickerName) {
                            this.activePicker = null;
                        }
                    }, 250);
                },

                applyPreset(presetKey) {
                    this.activePreset = presetKey;
                    const pad = (n) => String(n).padStart(2, '0');

                    const elapsedMillis = Math.max(0, Date.now() - this.loadTimestamp);
                    const currentServerMillis = (this.serverTimestamp || Date.now()) + elapsedMillis;

                    if (presetKey === '30m') {
                        const target = new Date(currentServerMillis + 30 * 60 * 1000);
                        this.selectedDateStr = `${target.getFullYear()}-${pad(target.getMonth() + 1)}-${pad(target.getDate())}`;
                        this.selectedTimeSlot = `${pad(target.getHours())}:${pad(target.getMinutes())}`;
                    } else if (presetKey === '2h') {
                        const target = new Date(currentServerMillis + 2 * 60 * 60 * 1000);
                        this.selectedDateStr = `${target.getFullYear()}-${pad(target.getMonth() + 1)}-${pad(target.getDate())}`;
                        this.selectedTimeSlot = `${pad(target.getHours())}:${pad(target.getMinutes())}`;
                    } else if (presetKey === 'tomorrow_10am') {
                        this.selectedDateStr = this.tomorrowStr;
                        this.selectedTimeSlot = '10:00';
                    } else if (presetKey === 'tomorrow_3pm') {
                        this.selectedDateStr = this.tomorrowStr;
                        this.selectedTimeSlot = '15:00';
                    } else if (presetKey === 'next_monday') {
                        this.selectedDateStr = this.nextMondayStr || (() => {
                            const d = new Date(currentServerMillis);
                            const day = d.getDay();
                            const diff = (day === 0 ? 1 : (8 - day));
                            d.setDate(d.getDate() + diff);
                            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                        })();
                        this.selectedTimeSlot = '10:00';
                    }
                },

                toggleUser(userId) {
                    const idx = this.selectedUserIds.indexOf(userId);
                    if (idx > -1) {
                        this.selectedUserIds.splice(idx, 1);
                    } else {
                        this.selectedUserIds.push(userId);
                    }
                },

                save(params, { resetForm, setErrors }) {
                    if (this.isLeadClosed) {
                        this.isStoring = false;
                        this.$emitter.emit('add-flash', {
                            type: 'error',
                            message: 'Follow-up cannot be scheduled on Won or Lost leads.',
                        });
                        this.$refs.followUpModal.close();
                        return;
                    }

                    if (this.selectedDateStr < this.todayStr) {
                        this.isStoring = false;
                        this.$emitter.emit('add-flash', { 
                            type: 'error', 
                            message: 'Follow-up cannot be scheduled in the past. Current application date is ' + this.todayStr + '.' 
                        });
                        return;
                    }

                    if (this.isPastTimeSelected) {
                        this.isStoring = false;
                        this.$emitter.emit('add-flash', { 
                            type: 'error', 
                            message: 'Please select a future time for today\'s follow-up.' 
                        });
                        return;
                    }

                    this.isStoring = true;

                    // Guarantee schedule_from is assigned from computed value
                    params.schedule_from = this.computedScheduleFrom;

                    // Automatically calculate schedule_to as schedule_from + 15 minutes
                    if (params.schedule_from) {
                        try {
                            const cleanStr = String(params.schedule_from).replace(' ', 'T');
                            const fromDate = new Date(cleanStr);
                            if (!isNaN(fromDate.getTime())) {
                                const toDate = new Date(fromDate.getTime() + 15 * 60 * 1000);
                                const pad = (n) => String(n).padStart(2, '0');
                                params.schedule_to = `${toDate.getFullYear()}-${pad(toDate.getMonth() + 1)}-${pad(toDate.getDate())} ${pad(toDate.getHours())}:${pad(toDate.getMinutes())}:${pad(toDate.getSeconds())}`;
                            } else {
                                params.schedule_to = params.schedule_from;
                            }
                        } catch (e) {
                            params.schedule_to = params.schedule_from;
                        }
                    }

                    this.$axios.post("{{ route('admin.activities.store') }}", params)
                        .then((response) => {
                            this.isStoring = false;

                            this.$emitter.emit('add-flash', { 
                                type: 'success', 
                                message: 'Follow-up & Reminder scheduled successfully!' 
                            });

                            this.$emitter.emit('on-activity-added', response.data.data);

                            this.$refs.followUpModal.close();

                            // Trigger instant notification check
                            if (window.dispatchEvent) {
                                window.dispatchEvent(new CustomEvent('reminder:refresh'));
                            }

                            resetForm();
                        })
                        .catch((error) => {
                            this.isStoring = false;

                            if (error.response && error.response.status == 422) {
                                setErrors(error.response.data.errors);
                            } else {
                                this.$emitter.emit('add-flash', { 
                                    type: 'error', 
                                    message: error.response?.data?.message || 'Error scheduling follow-up.' 
                                });
                            }
                        });
                },
            },
        });
    </script>
@endPushOnce
