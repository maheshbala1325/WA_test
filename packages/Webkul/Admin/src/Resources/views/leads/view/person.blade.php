{!! view_render_event('admin.leads.view.person.before', ['lead' => $lead]) !!}

<div class="flex w-full flex-col gap-4 border-b border-gray-300 p-4 dark:border-gray-800">
    @if ($lead?->person)
        <x-admin::accordion class="select-none !border-none">
            <x-slot:header class="!p-0">
                <div class="flex w-full items-center justify-between gap-4 font-semibold dark:text-white">
                    <h4>@lang('admin::app.leads.view.persons.title')</h4>

                    <div class="flex items-center gap-1">
                        @if (bouncer()->hasPermission('leads.edit') && bouncer()->hasPermission('contacts.persons.edit'))
                            <v-lead-attach-person
                                url="{{ route('admin.leads.attributes.update', $lead->id) }}"
                                search-url="{{ route('admin.contacts.persons.search') }}"
                                mode="change"
                                :current-person='@json(['id' => $lead->person->id, 'name' => $lead->person->name])'
                            ></v-lead-attach-person>
                        @endif
                    </div>
                </div>
            </x-slot>

            <x-slot:content class="mt-2 !px-0 !pb-0">
                <div class="flex flex-col gap-1 w-full">
                    <!-- Name Row -->
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="font-medium text-gray-500 dark:text-gray-400 min-w-[70px]">Name :</span>
                        <div class="flex items-center gap-2 flex-1 justify-end">
                            @if ($lead->person?->name)
                                <a
                                    href="{{ route('admin.contacts.persons.view', $lead->person->id) }}"
                                    class="font-bold text-gray-900 dark:text-white hover:text-blue-600 truncate max-w-[180px]"
                                    target="_blank"
                                >
                                    {{ $lead->person->name }}
                                </a>
                            @else
                                <span class="text-gray-400 italic">Click to set</span>
                            @endif

                            @if (bouncer()->hasPermission('contacts.persons.edit'))
                                <a
                                    href="{{ route('admin.contacts.persons.edit', $lead->person->id) }}"
                                    class="text-gray-400 hover:text-gray-600 transition-colors p-0.5"
                                    title="Edit Person Details"
                                >
                                    <span class="icon-edit text-sm"></span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Email Row -->
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="font-medium text-gray-500 dark:text-gray-400 min-w-[70px]">Email :</span>
                        <div class="flex items-center gap-2 flex-1 justify-end">
                            @php
                                $emailVal = null;
                                $emailLabel = null;
                                if (! empty($lead->person->emails) && is_iterable($lead->person->emails)) {
                                    $firstEmail = is_array($lead->person->emails) ? ($lead->person->emails[0] ?? null) : $lead->person->emails->first();
                                    $emailVal = is_array($firstEmail) ? ($firstEmail['value'] ?? null) : (is_string($firstEmail) ? $firstEmail : ($firstEmail->value ?? null));
                                    $emailLabel = is_array($firstEmail) ? ($firstEmail['label'] ?? null) : ($firstEmail->label ?? null);
                                }
                            @endphp

                            @if ($emailVal)
                                <div class="flex items-center gap-1">
                                    <a
                                        href="mailto:{{ $emailVal }}"
                                        class="text-blue-600 dark:text-blue-400 font-medium hover:underline truncate max-w-[180px]"
                                    >
                                        {{ $emailVal }}
                                    </a>
                                    @if ($emailLabel)
                                        <span class="text-[10px] text-gray-400">({{ $emailLabel }})</span>
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-400 italic">Click to set</span>
                            @endif

                            @if (bouncer()->hasPermission('contacts.persons.edit'))
                                <a
                                    href="{{ route('admin.contacts.persons.edit', $lead->person->id) }}"
                                    class="text-gray-400 hover:text-gray-600 transition-colors p-0.5"
                                    target="_blank"
                                    title="Edit Email"
                                >
                                    <span class="icon-edit text-sm"></span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Contact Number Row -->
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-100 dark:border-gray-800">
                        <span class="font-medium text-gray-500 dark:text-gray-400 min-w-[105px]">Contact Number :</span>
                        <div class="flex items-center gap-2 flex-1 justify-end">
                            @php
                                $phoneVal = null;
                                if (! empty($lead->person->contact_numbers) && is_iterable($lead->person->contact_numbers)) {
                                    $firstPhone = is_array($lead->person->contact_numbers) ? ($lead->person->contact_numbers[0] ?? null) : $lead->person->contact_numbers->first();
                                    $phoneVal = is_array($firstPhone) ? ($firstPhone['value'] ?? null) : (is_string($firstPhone) ? $firstPhone : ($firstPhone->value ?? null));
                                }

                                $cleanPhone = $phoneVal ? ltrim(preg_replace('/\D/', '', (string) $phoneVal), '0') : '';
                                $phone10 = null;
                                if (preg_match('/^(?:91)*([6-9]\d{9})$/', $cleanPhone, $m)) {
                                    $phone10 = $m[1];
                                } elseif (strlen($cleanPhone) === 10) {
                                    $phone10 = $cleanPhone;
                                } elseif (strlen($cleanPhone) > 10 && str_starts_with($cleanPhone, '91') && strlen(substr($cleanPhone, 2)) === 10) {
                                    $phone10 = substr($cleanPhone, 2);
                                }

                                if ($phone10) {
                                    $displayPhone = '+91 ' . substr($phone10, 0, 5) . ' ' . substr($phone10, 5);
                                    $telPhone = '+91' . $phone10;
                                } elseif ($phoneVal) {
                                    $displayPhone = str_starts_with($phoneVal, '+') ? $phoneVal : ('+91 ' . $phoneVal);
                                    $telPhone = str_starts_with($phoneVal, '+') ? $phoneVal : ('+91' . $cleanPhone);
                                } else {
                                    $displayPhone = null;
                                    $telPhone = null;
                                }
                            @endphp

                            <div id="lead-person-phone-wrapper" class="flex items-center gap-1.5">
                                @if ($phoneVal)
                                    <a
                                        id="lead-person-phone-val"
                                        href="tel:{{ $telPhone }}"
                                        class="text-gray-900 dark:text-white font-mono font-bold hover:text-blue-600"
                                    >
                                        {{ $displayPhone }}
                                    </a>
                                    <a
                                        href="tel:{{ $telPhone }}"
                                        class="inline-flex items-center gap-1 rounded bg-cyan-100 hover:bg-cyan-200 dark:bg-cyan-950 dark:text-cyan-300 px-2 py-0.5 text-[10px] font-bold text-cyan-900 shadow-2xs"
                                        title="1-Click Phone Call"
                                    >
                                        <span>📞 Call</span>
                                    </a>
                                @else
                                    <span id="lead-person-phone-val" class="text-gray-400 italic">Click to set</span>
                                @endif
                            </div>

                            @if (bouncer()->hasPermission('contacts.persons.edit'))
                                <a
                                    href="{{ route('admin.contacts.persons.edit', $lead->person->id) }}"
                                    class="text-gray-400 hover:text-gray-600 transition-colors p-0.5"
                                    target="_blank"
                                    title="Edit Contact Number"
                                >
                                    <span class="icon-edit text-sm"></span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Location Row (Inline Editable) -->
                    <v-lead-inline-location
                        :lead-id="{{ $lead->id }}"
                        initial-location="{{ $lead->city_pincode ?: ($lead->person?->city_pincode ?: '') }}"
                        update-url="{{ route('admin.leads.attributes.update', $lead->id) }}"
                        :can-edit="{{ bouncer()->hasPermission('leads.edit') ? 'true' : 'false' }}"
                    ></v-lead-inline-location>

                    @php
                        $otherLeads = $lead->person 
                            ? $lead->person->leads()
                                ->with(['pipeline', 'stage', 'user'])
                                ->where('leads.id', '!=', $lead->id)
                                ->orderBy('leads.id', 'desc')
                                ->get() 
                            : collect([]);

                        $activeSisterLeads = $otherLeads->filter(function ($l) {
                            $stageCode = strtolower($l->stage?->code ?? '');
                            return (int) $l->status === 1 && ! in_array($stageCode, ['won', 'lost']);
                        });

                        $closedPastLeads = $otherLeads->filter(function ($l) {
                            $stageCode = strtolower($l->stage?->code ?? '');
                            return (int) $l->status === 0 || in_array($stageCode, ['won', 'lost']);
                        });

                        $getPipelineBadge = function ($pipelineName) {
                            $lower = strtolower($pipelineName ?? '');
                            if (str_contains($lower, 'chit')) {
                                return ['icon' => '🪙', 'bg' => '#fef3c7', 'text' => '#b45309', 'border' => '#fde68a'];
                            }
                            if (str_contains($lower, 'loan')) {
                                return ['icon' => '💸', 'bg' => '#eff6ff', 'text' => '#1d4ed8', 'border' => '#bfdbfe'];
                            }
                            if (str_contains($lower, 'insur')) {
                                return ['icon' => '🛡️', 'bg' => '#ecfdf5', 'text' => '#047857', 'border' => '#a7f3d0'];
                            }
                            if (str_contains($lower, 'partner')) {
                                return ['icon' => '🤝', 'bg' => '#faf5ff', 'text' => '#7e22ce', 'border' => '#e9d5ff'];
                            }
                            return ['icon' => '📊', 'bg' => '#f3f4f6', 'text' => '#374151', 'border' => '#e5e7eb'];
                        };
                    @endphp

                    <!-- 1. Active Sister Leads Across Other Pipelines (Collapsible) -->
                    @if ($activeSisterLeads->count() > 0)
                        <div class="mt-2.5 pt-2.5 border-t border-gray-100 dark:border-gray-800">
                            <details open class="group/active-leads">
                                <summary class="flex items-center justify-between text-xs text-gray-800 dark:text-gray-200 hover:text-gray-900 dark:hover:text-white cursor-pointer list-none py-1 select-none">
                                    <span class="font-bold flex items-center gap-1.5">
                                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Other Active Inquiries ({{ $activeSisterLeads->count() }}):
                                    </span>
                                    <span class="text-[10px] text-gray-400 transition-transform group-open/active-leads:rotate-180">▼</span>
                                </summary>

                                <div class="flex flex-col gap-2 mt-2">
                                    @foreach ($activeSisterLeads as $sisterLead)
                                        @php
                                            $pBadge = $getPipelineBadge($sisterLead->pipeline?->name);
                                        @endphp
                                        <a 
                                            href="{{ route('admin.leads.view', $sisterLead->id) }}"
                                            target="_blank"
                                            class="flex flex-col gap-1.5 p-2 rounded-lg bg-gray-50/90 dark:bg-gray-800/60 hover:bg-blue-50/90 dark:hover:bg-blue-950/40 border border-gray-200/80 dark:border-gray-700/80 text-xs transition-all hover:shadow-xs group cursor-pointer"
                                            title="Click to open {{ $sisterLead->pipeline?->name ?? 'Pipeline' }} Lead #{{ $sisterLead->id }}"
                                        >
                                            <!-- Top Row: Pipeline Pill & Stage Badge -->
                                            <div class="flex items-center justify-between gap-1.5">
                                                <span 
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold border"
                                                    style="background-color: {{ $pBadge['bg'] }}; color: {{ $pBadge['text'] }}; border-color: {{ $pBadge['border'] }};"
                                                >
                                                    <span>{{ $pBadge['icon'] }}</span>
                                                    <span>{{ $sisterLead->pipeline?->name ?? 'Pipeline' }}</span>
                                                </span>

                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300">
                                                    {{ $sisterLead->stage?->name ?: 'Active' }}
                                                </span>
                                            </div>

                                            <!-- Middle Row: Lead Title -->
                                            <div class="font-bold text-gray-900 dark:text-gray-100 group-hover:text-brandColor truncate">
                                                #{{ $sisterLead->id }} {{ $sisterLead->title }}
                                            </div>

                                            <!-- Bottom Row: Assigned Agent Status & Click Prompt -->
                                            <div class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                                                <div>
                                                    @if ($sisterLead->user)
                                                        <span class="text-gray-700 dark:text-gray-300 font-medium">👤 {{ $sisterLead->user->name }}</span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 text-[10px] font-semibold border border-amber-200/60 dark:border-amber-800/60">
                                                            ⚡ Unassigned
                                                        </span>
                                                    @endif
                                                </div>

                                                <span class="text-[10px] text-brandColor font-semibold group-hover:underline flex items-center gap-0.5">
                                                    Open Lead ➔
                                                </span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        </div>
                    @endif

                    <!-- 2. Past / Closed Leads History (Collapsible if any) -->
                    @if ($closedPastLeads->count() > 0)
                        <div class="mt-2.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <details class="group/history">
                                <summary class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 cursor-pointer list-none py-1 select-none">
                                    <span class="font-semibold flex items-center gap-1">
                                        <span>🕒 Past / Closed Leads ({{ $closedPastLeads->count() }})</span>
                                    </span>
                                    <span class="text-[10px] text-gray-400 transition-transform group-open/history:rotate-180">▼</span>
                                </summary>

                                <div class="flex flex-col gap-1.5 mt-2">
                                    @foreach ($closedPastLeads as $pastLead)
                                        <a 
                                            href="{{ route('admin.leads.view', $pastLead->id) }}"
                                            target="_blank"
                                            class="flex items-center justify-between p-1.5 rounded bg-gray-50/70 dark:bg-gray-800/40 hover:bg-gray-100 dark:hover:bg-gray-800 border border-gray-200/60 dark:border-gray-700/60 text-xs transition-colors group cursor-pointer"
                                        >
                                            <div class="flex items-center gap-1.5 min-w-0 truncate">
                                                <span class="font-medium text-gray-700 dark:text-gray-300 group-hover:text-blue-600 truncate">
                                                    #{{ $pastLead->id }} {{ $pastLead->title }}
                                                </span>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ in_array($pastLead->stage?->code, ['won']) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' }}">
                                                {{ $pastLead->stage?->name ?: 'Closed' }}
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        </div>
                    @endif
                </div>
            </x-slot>
        </x-admin::accordion>
    @else
        <div class="flex w-full items-center justify-between gap-4 font-semibold dark:text-white">
            <h4>@lang('admin::app.leads.view.persons.title')</h4>
        </div>

        @if (bouncer()->hasPermission('leads.edit') && bouncer()->hasPermission('contacts.persons.edit'))
            <v-lead-attach-person
                url="{{ route('admin.leads.attributes.update', $lead->id) }}"
                search-url="{{ route('admin.contacts.persons.search') }}"
            ></v-lead-attach-person>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-300">
                @lang('admin::app.leads.view.persons.no-person')
            </p>
        @endif
    @endif
</div>

{!! view_render_event('admin.leads.view.person.after', ['lead' => $lead]) !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-lead-attach-person-template"
    >
        <div class="flex flex-col gap-2">
            <!-- Inline attach form (no person allocated) -->
            <template v-if="mode === 'attach'">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    @lang('admin::app.leads.view.persons.no-person')
                </p>

                <x-admin::form
                    v-slot="{ meta, errors, handleSubmit }"
                    as="div"
                    ref="attachPersonFormWrapper"
                >
                    <form
                        @submit="handleSubmit($event, savePerson)"
                        ref="attachPersonForm"
                    >
                        <x-admin::form.control-group>
                            <x-admin::lookup
                                ::src="searchUrl"
                                name="person[id]"
                                ::value="selectedPerson"
                                rules="required"
                                :label="trans('admin::app.leads.common.contact.name')"
                                :placeholder="trans('admin::app.leads.common.contact.name')"
                                @on-selected="onPersonSelected"
                            />

                            <x-admin::form.control-group.error control-name="person[id]" />
                        </x-admin::form.control-group>

                        <div class="flex justify-end">
                            <x-admin::button
                                class="primary-button"
                                :title="trans('admin::app.leads.view.persons.attach-btn')"
                                ::loading="isStoring"
                                ::disabled="isStoring || ! selectedPerson.id"
                            />
                        </div>
                    </form>
                </x-admin::form>
            </template>

            <!-- Change person inline dropdown trigger -->
            <template v-else>
                <div
                    class="relative"
                    ref="changeWrapper"
                >
                    @if (bouncer()->hasPermission('leads.edit') && bouncer()->hasPermission('contacts.persons.edit'))
                        <a
                            type="button"
                            class="icon-edit rounded-md p-1.5 text-2xl transition-all hover:bg-gray-100 dark:hover:bg-gray-950"
                            @click="toggleChangeForm"
                        ></a>
                    @endif

                    <div
                        v-if="showChangeForm"
                        class="absolute right-0 top-full z-20 mt-2 flex w-72 flex-col gap-2 rounded-lg border border-gray-300 bg-white p-3 shadow-lg dark:border-gray-800 dark:bg-gray-900"
                        @click.stop
                    >
                        <x-admin::form
                            v-slot="{ meta, errors, handleSubmit }"
                            as="div"
                            ref="changePersonFormWrapper"
                        >
                            <form
                                @submit="handleSubmit($event, savePerson)"
                                ref="changePersonForm"
                            >
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label class="required">
                                        @lang('admin::app.leads.common.contact.name')
                                    </x-admin::form.control-group.label>

                                    <x-admin::lookup
                                        ::src="searchUrl"
                                        name="person[id]"
                                        ::value="selectedPerson"
                                        rules="required"
                                        :label="trans('admin::app.leads.common.contact.name')"
                                        :placeholder="trans('admin::app.leads.common.contact.name')"
                                        @on-selected="onPersonSelected"
                                    />

                                    <x-admin::form.control-group.error control-name="person[id]" />
                                </x-admin::form.control-group>

                                <div class="flex justify-end gap-2">
                                    <button
                                        type="button"
                                        class="transparent-button"
                                        @click="toggleChangeForm"
                                    >
                                        @lang('admin::app.leads.view.persons.cancel-btn')
                                    </button>

                                    <x-admin::button
                                        class="primary-button"
                                        :title="trans('admin::app.leads.view.persons.save-btn')"
                                        ::loading="isStoring"
                                        ::disabled="isStoring || ! selectedPerson.id || selectedPerson.id == currentPerson.id"
                                    />
                                </div>
                            </form>
                        </x-admin::form>
                    </div>
                </div>
            </template>
        </div>
    </script>

    <script type="module">
        app.component('v-lead-attach-person', {
            template: '#v-lead-attach-person-template',

            props: {
                url: {
                    type: String,
                    required: true,
                },

                searchUrl: {
                    type: String,
                    required: true,
                },

                mode: {
                    type: String,
                    default: 'attach',
                },

                currentPerson: {
                    type: Object,
                    default: () => ({ id: '', name: '' }),
                },
            },

            data() {
                return {
                    isStoring: false,

                    showChangeForm: false,

                    selectedPerson: {
                        id: this.currentPerson?.id ?? '',
                        name: this.currentPerson?.name ?? '',
                    },
                };
            },

            mounted() {
                window.addEventListener('click', this.handleOutsideClick);
            },

            beforeDestroy() {
                window.removeEventListener('click', this.handleOutsideClick);
            },

            methods: {
                onPersonSelected(person) {
                    this.selectedPerson = {
                        id: person?.id ?? '',
                        name: person?.name ?? '',
                    };
                },

                toggleChangeForm(event) {
                    event?.preventDefault();
                    event?.stopPropagation();

                    this.showChangeForm = ! this.showChangeForm;

                    if (this.showChangeForm) {
                        this.selectedPerson = {
                            id: this.currentPerson?.id ?? '',
                            name: this.currentPerson?.name ?? '',
                        };
                    }
                },

                handleOutsideClick(event) {
                    const wrapper = this.$refs.changeWrapper;

                    if (
                        this.showChangeForm
                        && wrapper
                        && ! wrapper.contains(event.target)
                    ) {
                        this.showChangeForm = false;
                    }
                },

                savePerson() {
                    if (! this.selectedPerson.id) {
                        return;
                    }

                    this.isStoring = true;

                    const formData = new FormData();

                    formData.append('_method', 'PUT');
                    formData.append('person[id]', this.selectedPerson.id);
                    formData.append('person[name]', this.selectedPerson.name);

                    this.$axios.post(this.url, formData)
                        .then(response => {
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: response.data.message,
                            });

                            window.location.reload();
                        })
                        .catch(error => {
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: error.response?.data?.message || error.message,
                            });
                        })
                        .finally(() => {
                            this.isStoring = false;
                        });
                },
            },
        });
    </script>

    <script
        type="text/x-template"
        id="v-lead-inline-location-template"
    >
        <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-100 dark:border-gray-800">
            <span class="font-medium text-gray-500 dark:text-gray-400 min-w-[70px]">Location :</span>
            
            <!-- View Mode -->
            <div v-if="!isEditing" class="flex items-center gap-2 flex-1 justify-end min-w-0">
                <span 
                    class="font-medium text-gray-900 dark:text-white truncate max-w-[170px]"
                    :class="[canEdit ? 'cursor-pointer hover:text-blue-600' : '', !location ? 'text-gray-400 italic' : '']"
                    @click="canEdit ? startEdit() : null"
                    :title="location || 'Click to set location'"
                >
                    @{{ location || 'Click to set' }}
                </span>

                <button
                    v-if="canEdit"
                    type="button"
                    @click="startEdit"
                    class="text-gray-400 hover:text-gray-600 transition-colors p-0.5 shrink-0"
                    title="Edit Location"
                >
                    <span class="icon-edit text-sm"></span>
                </button>
            </div>

            <!-- Edit Mode -->
            <div v-else class="flex items-center gap-1 flex-1 justify-end">
                <input
                    type="text"
                    v-model="tempLocation"
                    @keyup.enter="saveLocation"
                    @keyup.esc="cancelEdit"
                    placeholder="City / Pincode"
                    class="w-full max-w-[140px] rounded border border-blue-400 bg-white dark:bg-gray-900 px-2 py-1 text-xs text-gray-800 dark:text-gray-200 focus:outline-hidden focus:ring-1 focus:ring-blue-500"
                    ref="locationInput"
                    :disabled="isSaving"
                />

                <button
                    type="button"
                    @click="saveLocation"
                    :disabled="isSaving"
                    class="flex h-6 w-6 items-center justify-center rounded bg-emerald-100 hover:bg-emerald-200 dark:bg-emerald-950 dark:hover:bg-emerald-900 text-emerald-700 dark:text-emerald-300 transition-colors shrink-0"
                    title="Save Location"
                >
                    <span v-if="!isSaving" class="icon-tick text-xs font-bold"></span>
                    <span v-else class="text-[10px] animate-spin">⌛</span>
                </button>

                <button
                    type="button"
                    @click="cancelEdit"
                    :disabled="isSaving"
                    class="flex h-6 w-6 items-center justify-center rounded bg-rose-100 hover:bg-rose-200 dark:bg-rose-950 dark:hover:bg-rose-900 text-rose-700 dark:text-rose-300 transition-colors shrink-0"
                    title="Cancel"
                >
                    <span class="icon-cross-large text-xs font-bold"></span>
                </button>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-lead-inline-location', {
            template: '#v-lead-inline-location-template',

            props: {
                leadId: {
                    type: Number,
                    required: true,
                },

                initialLocation: {
                    type: String,
                    default: '',
                },

                updateUrl: {
                    type: String,
                    required: true,
                },

                canEdit: {
                    type: Boolean,
                    default: true,
                },
            },

            data() {
                return {
                    location: this.initialLocation,
                    tempLocation: this.initialLocation,
                    isEditing: false,
                    isSaving: false,
                };
            },

            watch: {
                initialLocation(newVal) {
                    this.location = newVal;
                    this.tempLocation = newVal;
                },
            },

            methods: {
                startEdit() {
                    this.tempLocation = this.location;
                    this.isEditing = true;
                    this.$nextTick(() => {
                        if (this.$refs.locationInput) {
                            this.$refs.locationInput.focus();
                            this.$refs.locationInput.select();
                        }
                    });
                },

                cancelEdit() {
                    this.tempLocation = this.location;
                    this.isEditing = false;
                },

                saveLocation() {
                    if (this.isSaving) {
                        return;
                    }

                    this.isSaving = true;

                    const formData = new FormData();
                    formData.append('_method', 'PUT');
                    formData.append('city_pincode', this.tempLocation);

                    this.$axios.post(this.updateUrl, formData)
                        .then((response) => {
                            this.location = this.tempLocation;
                            this.isEditing = false;

                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: response.data.message || 'Location updated successfully.',
                            });

                            // Also sync any Customer Profile city_pincode inputs if present on the page
                            const profileInput = document.querySelector('input[name="city_pincode"]');
                            if (profileInput) {
                                profileInput.value = this.location;
                            }
                        })
                        .catch((error) => {
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: error.response?.data?.message || 'Failed to update location.',
                            });
                        })
                        .finally(() => {
                            this.isSaving = false;
                        });
                },
            },
        });
    </script>
@endPushOnce
