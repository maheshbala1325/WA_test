@props([
    'endpoint',
    'emailDetachEndpoint' => null,
    'activeType' => 'all',
    'types' => null,
    'extraTypes' => null,
])

{!! view_render_event('admin.components.activities.before') !!}

<!-- Lead Activities Vue Component -->
<v-activities
    endpoint="{{ $endpoint }}"
    email-detach-endpoint="{{ $emailDetachEndpoint }}"
    active-type="{{ $activeType }}"
    @if($types):types='@json($types)'@endif
    @if($extraTypes):extra-types='@json($extraTypes)'@endif
    ref="activities"
>
    <!-- Shimmer -->
    <x-admin::shimmer.activities />

    @foreach ($extraTypes ?? [] as $type)
        <template v-slot:{{ $type['name'] }}>
            {{ ${$type['name']} ?? '' }}
        </template>
    @endforeach
</v-activities>

{!! view_render_event('admin.components.activities.after') !!}

@pushOnce('scripts')
    <script type="text/x-template" id="v-activities-template">
        <template v-if="isLoading">
            <!-- Shimmer -->
            <x-admin::shimmer.activities />
        </template>

        <template v-else>
            {!! view_render_event('admin.components.activities.content.before') !!}

            <div class="rounded-md border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900">
                <div class="flex overflow-x-auto whitespace-nowrap gap-1 border-b border-gray-300 dark:border-gray-800">
                    {!! view_render_event('admin.components.activities.content.types.before') !!}

                    <div
                        v-for="type in types"
                        class="cursor-pointer px-3 py-2.5 text-sm font-medium dark:text-white"
                        :class="{'border-brandColor border-b-2 !text-brandColor transition': selectedType == type.name }"
                        :data-tab-name="type.name"
                        @click="onTabChange(type.name)"
                    >
                        @{{ type.label }}
                    </div>

                    {!! view_render_event('admin.components.activities.content.types.after') !!}
                </div>

                <!-- Show Default Activities if selectedType not in extraTypes -->
                <template v-if="! extraTypes.find(type => type.name == selectedType)">
                    <div class="animate-[on-fade_0.5s_ease-in-out] p-4">
                        {!! view_render_event('admin.components.activities.content.activity.list.before') !!}

                        <!-- Activity List -->
                        <div class="flex flex-col gap-4">
                            {!! view_render_event('admin.components.activities.content.activity.item.before') !!}

                            <!-- Activity Item -->
                            <div
                                class="flex gap-2"
                                v-for="(activity, index) in filteredActivities"
                            >
                                {!! view_render_event('admin.components.activities.content.activity.item.icon.before') !!}

                                <!-- Activity Icon -->
                                <div
                                    class="mt-2 flex h-9 min-h-9 w-9 min-w-9 items-center justify-center rounded-full text-xl"
                                    :class="typeClasses[activity.type] ?? typeClasses['default']"
                                >
                                </div>

                                {!! view_render_event('admin.components.activities.content.activity.item.icon.after') !!}

                                {!! view_render_event('admin.components.activities.content.activity.item.details.before') !!}

                                <!-- Activity Details -->
                                <div
                                    class="flex w-full justify-between gap-4 rounded-md p-4"
                                    :class="{'bg-gray-100 dark:bg-gray-950': index % 2 != 0 }"
                                >
                                    <div class="flex flex-col gap-2">
                                        {!! view_render_event('admin.components.activities.content.activity.item.title.before') !!}

                                        <!-- Activity Title -->
                                        <div
                                            class="flex flex-col gap-1"
                                            v-if="activity.title"
                                        >
                                            <p class="flex flex-wrap items-center gap-1 font-medium dark:text-white">
                                                @{{ activity.title }}

                                                <span 
                                                    v-if="selectedType == 'file'" 
                                                    class="ml-1 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                    :class="{
                                                        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': activity.type == 'whatsapp' || String(activity.title).includes('WhatsApp'),
                                                        'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300': activity.type == 'email',
                                                        'bg-cyan-100 text-cyan-800 dark:bg-cyan-950/60 dark:text-cyan-300': activity.type == 'file',
                                                        'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300': activity.type != 'whatsapp' && !String(activity.title).includes('WhatsApp') && activity.type != 'email' && activity.type != 'file'
                                                    }"
                                                >
                                                    @{{ (activity.type == 'whatsapp' || String(activity.title).includes('WhatsApp')) ? 'WhatsApp Media' : (activity.type == 'email' ? 'Email Attachment' : 'Manual Upload') }}
                                                </span>

                                                <template v-if="activity.type == 'system' && activity.additional && (activity.additional.new || activity.additional.old)">
                                                    <p class="flex flex-wrap items-center gap-1.5 text-xs">
                                                        <span class="font-medium text-gray-500 dark:text-gray-400">:</span>

                                                        <span class="break-words font-normal text-gray-600 dark:text-gray-400">
                                                            @{{ formatSystemLabel(activity.additional.old?.label) }}
                                                        </span>

                                                        <span class="icon-stats-up rotate-90 text-sm text-gray-400"></span>

                                                        <span class="break-words font-medium text-gray-800 dark:text-gray-200">
                                                            @{{ formatSystemLabel(activity.additional.new?.label) }}
                                                        </span>
                                                    </p>
                                                </template>
                                            </p>

                                            <template v-if="activity.type == 'email'">
                                                <p class="dark:text-white text-xs">
                                                    <span class="font-medium text-gray-500 dark:text-gray-400">@lang('admin::app.components.activities.index.from'):</span>
                                                    <span class="text-gray-800 dark:text-white ml-1">@{{ formatEmailSender(activity.additional.from) }}</span>
                                                </p>

                                                <p class="dark:text-white text-xs">
                                                    <span class="font-medium text-gray-500 dark:text-gray-400">@lang('admin::app.components.activities.index.to'):</span>
                                                    <span class="text-gray-800 dark:text-white ml-1">@{{ formatEmailReceivers(activity.additional.to) }}</span>
                                                </p>

                                                <p
                                                    v-if="activity.additional.cc && activity.additional.cc.length"
                                                    class="dark:text-white text-xs"
                                                >
                                                    <span class="font-medium text-gray-500 dark:text-gray-400">@lang('admin::app.components.activities.index.cc'):</span>
                                                    <span class="text-gray-800 dark:text-white ml-1">@{{ formatEmailReceivers(activity.additional.cc) }}</span>
                                                </p>

                                                <p
                                                    v-if="activity.additional.bcc && activity.additional.bcc.length"
                                                    class="dark:text-white text-xs"
                                                >
                                                    <span class="font-medium text-gray-500 dark:text-gray-400">@lang('admin::app.components.activities.index.bcc'):</span>
                                                    <span class="text-gray-800 dark:text-white ml-1">@{{ formatEmailReceivers(activity.additional.bcc) }}</span>
                                                </p>
                                            </template>

                                            <template v-else>
                                                <!-- Activity Schedule -->
                                                <p
                                                    v-if="activity.schedule_from && activity.type !== 'note' && activity.type !== 'file'"
                                                    class="dark:text-white"
                                                >
                                                    @lang('admin::app.components.activities.index.scheduled-on'):

                                                    <template v-if="activity.schedule_to && $admin.formatDate(activity.schedule_from, 'd MMM yyyy, h:mm A', timezone) !== $admin.formatDate(activity.schedule_to, 'd MMM yyyy, h:mm A', timezone)">
                                                        @{{ $admin.formatDate(activity.schedule_from, 'd MMM yyyy, h:mm A', timezone) + ' - ' + $admin.formatDate(activity.schedule_to, 'd MMM yyyy, h:mm A', timezone) }}
                                                    </template>
                                                    <template v-else>
                                                        @{{ $admin.formatDate(activity.schedule_from, 'd MMM yyyy, h:mm A', timezone) }}
                                                    </template>
                                                </p>

                                                <!-- Activity Participants -->
                                                <p
                                                    v-if="activity.participants?.length"
                                                    class="dark:text-white"
                                                >
                                                    @lang('admin::app.components.activities.index.participants'):

                                                    <span class="after:content-[',_'] last:after:content-['']" v-for="(participant, index) in activity.participants">
                                                        @{{ participant.user?.name ?? participant.person.name }}
                                                    </span>
                                                </p>

                                                <!-- Activity Location -->
                                                <p
                                                    v-if="activity.location"
                                                    class="dark:text-white"
                                                >
                                                    @lang('admin::app.components.activities.index.location'):

                                                    @{{ activity.location }}
                                                </p>
                                            </template>
                                        </div>

                                        {!! view_render_event('admin.components.activities.content.activity.item.title.after') !!}

                                        {!! view_render_event('admin.components.activities.content.activity.item.description.before') !!}

                                        <!-- Activity Description -->
                                        <template v-if="activity.type == 'email'">
                                            <div class="text-sm dark:text-white leading-relaxed" v-if="activity.comment">
                                                <div class="whitespace-pre-line break-words" v-html="getEmailBody(activity).main"></div>

                                                <div v-if="getEmailBody(activity).hasQuote" class="mt-2.5">
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium text-gray-600 dark:text-gray-300 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 rounded transition cursor-pointer border border-gray-200 dark:border-gray-700"
                                                        @click="toggleEmailQuote(activity.id)"
                                                    >
                                                        <span class="icon-more text-base"></span>
                                                        <span>@{{ isQuoteExpanded(activity.id) ? 'Hide quoted text' : 'Show quoted text' }}</span>
                                                    </button>

                                                    <div
                                                        v-if="isQuoteExpanded(activity.id)"
                                                        class="mt-2.5 pl-3 border-l-2 border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 text-xs leading-relaxed overflow-x-auto whitespace-pre-line"
                                                        v-html="getEmailBody(activity).quote"
                                                    ></div>
                                                </div>
                                            </div>
                                        </template>

                                        <template v-else>
                                            <div
                                                class="dark:text-white text-sm whitespace-pre-line leading-relaxed"
                                                v-if="activity.comment"
                                                v-html="activity.comment"
                                            ></div>
                                        </template>

                                        {!! view_render_event('admin.components.activities.content.activity.item.description.after') !!}

                                        {!! view_render_event('admin.components.activities.content.activity.item.attachments.before') !!}

                                        <!-- Attachments -->
                                        <div
                                            class="flex flex-wrap gap-2"
                                            v-if="activity.files.length"
                                        >
                                            <a
                                                :href="
                                                    file.id
                                                        ? (activity.type == 'email'
                                                            ? `{{ route('admin.mail.attachment_download', 'replaceID') }}`.replace('replaceID', file.id)
                                                            : `{{ route('admin.activities.file_download', 'replaceID') }}`.replace('replaceID', file.id))
                                                        : file.url
                                                "
                                                class="flex cursor-pointer items-center gap-1 rounded-md p-1.5"
                                                target="_blank"
                                                v-for="(file, index) in activity.files"
                                            >
                                                <span class="icon-attached-file text-xl"></span>

                                                <span class="font-medium text-brandColor">
                                                    @{{ file.name }}
                                                </span>
                                            </a>
                                        </div>

                                        {!! view_render_event('admin.components.activities.content.activity.item.attachments.after') !!}

                                        {!! view_render_event('admin.components.activities.content.activity.item.time_and_user.before') !!}

                                        <!-- Activity Time and User -->
                                        <div class="text-gray-500 dark:text-gray-300">
                                            @{{ $admin.formatDate(activity.created_at, 'd MMM yyyy, h:mm A', timezone) }},

                                            @{{ "@lang('admin::app.components.activities.index.by-user', ['user' => 'replace'])".replace('replace', activity.user?.name ?? '@lang('admin::app.components.activities.index.system')') }}
                                        </div>

                                        {!! view_render_event('admin.components.activities.content.activity.item.time_and_user.after') !!}
                                    </div>

                                    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.before') !!}

                                    <!-- Activity More Options -->
                                    <template v-if="canShowMoreActions(activity)">
                                        {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.after') !!}

                                        <div class="flex items-center gap-1 self-start">
                                            @if (bouncer()->hasPermission('mail.view'))
                                                <a
                                                    v-if="activity.type == 'email'"
                                                    :href="'{{ route('admin.mail.view', ['route' => 'replaceFolder', 'id' => 'replaceMailId']) }}?action=reply'.replace('replaceFolder', (activity.additional && activity.additional.folders && activity.additional.folders[0]) ? activity.additional.folders[0] : 'inbox').replace('replaceMailId', activity.id)"
                                                    target="_blank"
                                                    class="flex h-7 items-center gap-1 rounded-md px-2 text-xs font-semibold text-brandColor transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                                    title="@lang('admin::app.components.activities.index.reply')"
                                                >
                                                    <span class="icon-reply text-lg"></span>
                                                    <span>@lang('admin::app.components.activities.index.reply')</span>
                                                </a>
                                            @endif

                                            <x-admin::dropdown position="bottom-{{ in_array(app()->getLocale(), ['fa', 'ar']) ? 'left' : 'right' }}">
                                                <x-slot:toggle>
                                                    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.toggle.before') !!}

                                                    <template v-if="! isUpdating[activity.id]">
                                                        <button
                                                            class="icon-more flex h-7 w-7 cursor-pointer items-center justify-center rounded-md text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800"
                                                        ></button>
                                                    </template>

                                                    <template v-else>
                                                        <x-admin::spinner />
                                                    </template>

                                                    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.toggle.after') !!}
                                                </x-slot>

                                                <x-slot:menu class="!min-w-40">
                                                    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.menu_item.before') !!}

                                                    <template v-if="activity.type != 'email'">
                                                        @if (bouncer()->hasPermission('activities.edit'))
                                                            <x-admin::dropdown.menu.item
                                                                v-if="! activity.is_done && ['call', 'meeting', 'lunch'].includes(activity.type)"
                                                                @click="markAsDone(activity)"
                                                            >
                                                                <div class="flex items-center gap-2">
                                                                    <span class="icon-tick text-2xl"></span>

                                                                    @lang('admin::app.components.activities.index.mark-as-done')
                                                                </div>
                                                            </x-admin::dropdown.menu.item>

                                                            <x-admin::dropdown.menu.item v-if="['call', 'meeting', 'lunch'].includes(activity.type)">
                                                                <a
                                                                    class="flex items-center gap-2"
                                                                    :href="'{{ route('admin.activities.edit', 'replaceId') }}'.replace('replaceId', activity.id)"
                                                                    target="_blank"
                                                                >
                                                                    <span class="icon-edit text-2xl"></span>

                                                                    @lang('admin::app.components.activities.index.edit')
                                                                </a>
                                                            </x-admin::dropdown.menu.item>
                                                        @endif

                                                        @if (bouncer()->hasPermission('activities.delete'))
                                                            <x-admin::dropdown.menu.item @click="remove(activity)">
                                                                <div class="flex items-center gap-2">
                                                                    <span class="icon-delete text-2xl"></span>

                                                                    @lang('admin::app.components.activities.index.delete')
                                                                </div>
                                                            </x-admin::dropdown.menu.item>
                                                        @endif
                                                    </template>

                                                    <template v-else>
                                                        @if (bouncer()->hasPermission('mail.view'))
                                                            <x-admin::dropdown.menu.item>
                                                                <a
                                                                    :href="'{{ route('admin.mail.view', ['route' => 'replaceFolder', 'id' => 'replaceMailId']) }}?action=reply'.replace('replaceFolder', (activity.additional && activity.additional.folders && activity.additional.folders[0]) ? activity.additional.folders[0] : 'inbox').replace('replaceMailId', activity.id)"
                                                                    class="flex items-center gap-2"
                                                                    target="_blank"
                                                                >
                                                                    <span class="icon-reply text-2xl"></span>

                                                                    @lang('admin::app.components.activities.index.reply')
                                                                </a>
                                                            </x-admin::dropdown.menu.item>

                                                            <x-admin::dropdown.menu.item>
                                                                <a
                                                                    :href="'{{ route('admin.mail.view', ['route' => 'replaceFolder', 'id' => 'replaceMailId']) }}'.replace('replaceFolder', (activity.additional && activity.additional.folders && activity.additional.folders[0]) ? activity.additional.folders[0] : 'inbox').replace('replaceMailId', activity.id)"
                                                                    class="flex items-center gap-2"
                                                                    target="_blank"
                                                                >
                                                                    <span class="icon-eye text-2xl"></span>

                                                                    @lang('admin::app.components.activities.index.view')
                                                                </a>
                                                            </x-admin::dropdown.menu.item>
                                                        @endif

                                                        <x-admin::dropdown.menu.item @click="unlinkEmail(activity)">
                                                            <div class="flex items-center gap-2">
                                                                <span class="icon-attachment text-2xl"></span>

                                                                @lang('admin::app.components.activities.index.unlink')
                                                            </div>
                                                        </x-admin::dropdown.menu.item>
                                                    </template>

                                                    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.menu_item.after') !!}
                                                </x-slot>
                                            </x-admin::dropdown>
                                        </div>

                                        {!! view_render_event('admin.components.activities.content.activity.item.more_actions.dropdown.after') !!}
                                    </template>

                                    {!! view_render_event('admin.components.activities.content.activity.item.more_actions.after') !!}
                                </div>

                                {!! view_render_event('admin.components.activities.content.activity.item.details.after') !!}
                            </div>

                            {!! view_render_event('admin.components.activities.content.activity.item.after') !!}

                            <!-- Empty Placeholder -->
                            <div
                                class="grid justify-center justify-items-center gap-3.5 py-12"
                                v-if="! filteredActivities.length"
                            >
                                <img
                                    class="dark:mix-blend-exclusion dark:invert"
                                    :src="typeIllustrations[selectedType]?.image ?? typeIllustrations['all'].image"
                                >

                                <div class="flex flex-col items-center gap-2">
                                    <p class="text-xl font-semibold dark:text-white">
                                        @{{ typeIllustrations[selectedType]?.title ?? typeIllustrations['all'].title }}
                                    </p>

                                    <p class="text-gray-400 dark:text-gray-400">
                                        @{{ typeIllustrations[selectedType]?.description ?? typeIllustrations['all'].description }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {!! view_render_event('admin.components.activities.content.activity.list.after') !!}
                    </div>
                </template>

                <template v-else>
                    <template v-for="type in extraTypes">
                        {!! view_render_event('admin.components.activities.content.activity.extra_types.before') !!}

                        <div v-show="selectedType == type.name">
                            <slot :name="type.name"></slot>
                        </div>

                        {!! view_render_event('admin.components.activities.content.activity.extra_types.after') !!}
                    </template>
                </template>
            </div>

            {!! view_render_event('admin.components.activities.content.after') !!}
        </template>
    </script>

    <script type="module">
        app.component('v-activities', {
            template: '#v-activities-template',

            props: {
                endpoint: {
                    type: String,
                    default: '',
                },

                emailDetachEndpoint: {
                    type: String,
                    default: '',
                },

                activeType: {
                    type: String,
                    default: 'all',
                },

                types: {
                    type: Array,
                    default: [
                        {
                            name: 'all',
                            label: "{{ trans('admin::app.components.activities.index.all') }}",
                        }, {
                            name: 'call',
                            label: "{{ trans('admin::app.components.activities.index.calls') }}",
                        }, {
                            name: 'planned',
                            label: "{{ trans('admin::app.components.activities.index.planned') }}",
                        }, {
                            name: 'note',
                            label: "{{ trans('admin::app.components.activities.index.notes') }}",
                        }, {
                            name: 'file',
                            label: "{{ trans('admin::app.components.activities.index.files') }}",
                        }, {
                            name: 'email',
                            label: "{{ trans('admin::app.components.activities.index.emails') }}",
                        }, {
                            name: 'meeting',
                            label: "{{ trans('admin::app.components.activities.index.meetings') }}",
                        }, {
                            name: 'system',
                            label: "{{ trans('admin::app.components.activities.index.change-log') }}",
                        }, {
                            name: 'lunch',
                            label: "{{ trans('admin::app.components.activities.index.lunches') }}",
                        }
                    ],
                },

                extraTypes: {
                    type: Array,
                    default: [],
                },
            },

            data() {
                return {
                    isLoading: false,

                    isUpdating: {},

                    expandedQuotes: {},

                    activities: [],

                    selectedType: this.activeType,

                    typeClasses: {
                        email: 'icon-mail bg-green-200 text-green-900 dark:!text-green-900',
                        note: 'icon-note bg-orange-200 text-orange-800 dark:!text-orange-800',
                        call: 'icon-call bg-cyan-200 text-cyan-800 dark:!text-cyan-800',
                        meeting: 'icon-activity bg-blue-200 text-blue-800 dark:!text-blue-800',
                        lunch: 'icon-activity bg-blue-200 text-blue-800 dark:!text-blue-800',
                        file: 'icon-file bg-cyan-200 text-cyan-900 dark:!text-cyan-900',
                        whatsapp: 'icon-activity bg-emerald-200 text-emerald-900 dark:!text-emerald-900',
                        system: 'icon-system-generate bg-yellow-200 text-yellow-900 dark:!text-yellow-900',
                        default: 'icon-activity bg-blue-200 text-blue-800 dark:!text-blue-800',
                    },

                    typeIllustrations: {
                        all: {
                            image: "{{ vite()->asset('images/empty-placeholders/activities.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.all.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.all.description') }}",
                        },

                        planned: {
                            image: "{{ vite()->asset('images/empty-placeholders/plans.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.planned.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.planned.description') }}",
                        },

                        note: {
                            image: "{{ vite()->asset('images/empty-placeholders/notes.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.notes.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.notes.description') }}",
                        },

                        call: {
                            image: "{{ vite()->asset('images/empty-placeholders/calls.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.calls.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.calls.description') }}",
                        },

                        meeting: {
                            image: "{{ vite()->asset('images/empty-placeholders/meetings.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.meetings.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.meetings.description') }}",
                        },

                        lunch: {
                            image: "{{ vite()->asset('images/empty-placeholders/lunches.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.lunches.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.lunches.description') }}",
                        },

                        file: {
                            image: "{{ vite()->asset('images/empty-placeholders/files.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.files.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.files.description') }}",
                        },

                        email: {
                            image: "{{ vite()->asset('images/empty-placeholders/emails.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.emails.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.emails.description') }}",
                        },

                        system: {
                            image: "{{ vite()->asset('images/empty-placeholders/activities.svg') }}",
                            title: "{{ trans('admin::app.components.activities.index.empty-placeholders.system.title') }}",
                            description: "{{ trans('admin::app.components.activities.index.empty-placeholders.system.description') }}",
                        }
                    },

                    timezone: "{{ config('app.timezone') }}",
                }
            },

            computed: {
                filteredActivities() {
                    if (this.selectedType == 'all') {
                        return this.activities.filter(activity => ! activity.is_past_lead);
                    } else if (this.selectedType == 'planned') {
                        return this.activities.filter(activity => ! activity.is_done && ! activity.is_past_lead);
                    } else if (this.selectedType == 'file') {
                        return this.activities.filter(activity => activity.type == 'file' || (activity.files && activity.files.length > 0));
                    }

                    return this.activities.filter(activity => activity.type == this.selectedType);
                }
            },

            mounted() {
                this.get();

                if (this.extraTypes?.length) {
                    this.extraTypes.forEach(type => {
                        if (! this.types.find(t => t.name == type.name)) {
                            this.types.push(type);
                        }
                    });
                }

                this.$emitter.on('on-activity-added', (activity) => this.activities.unshift(activity));
                this.$emitter.on('change-activity-tab', (tabName) => this.onTabChange(tabName));
            },

            methods: {
                onTabChange(tabName) {
                    this.selectedType = tabName;

                    // Update URL query parameter to persist tab selection
                    const url = new window['URL'](window.location);
                    url.searchParams.set('tab', tabName);
                    window.history.replaceState({}, '', url.toString());
                },

                get() {
                    this.isLoading = true;

                    this.$axios.get(this.endpoint)
                        .then(response => {
                            this.activities = response.data.data;

                            this.isLoading = false;
                        })
                        .catch(error => {
                            console.error(error);
                        });
                },

                markAsDone(activity) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            this.isUpdating[activity.id] = true;

                            this.$axios.put("{{ route('admin.activities.update', 'replaceId') }}".replace('replaceId', activity.id), {
                                    'is_done': 1
                                })
                                .then((response) => {
                                    this.isUpdating[activity.id] = false;

                                    activity.is_done = 1;

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                })
                                .catch((error) => {
                                    this.isUpdating[activity.id] = false;

                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                                });
                        },
                    });
                },

                remove(activity) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            this.isUpdating[activity.id] = true;

                            this.$axios.delete("{{ route('admin.activities.delete', 'replaceId') }}".replace('replaceId', activity.id))
                                .then((response) => {
                                    this.isUpdating[activity.id] = false;

                                    this.activities.splice(this.activities.indexOf(activity), 1);

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                })
                                .catch((error) => {
                                    this.isUpdating[activity.id] = false;

                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                                });
                        },
                    });
                },

                unlinkEmail(activity) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            let emailId = activity.parent_id ?? activity.id;

                            this.$axios.delete(this.emailDetachEndpoint, {
                                    data: {
                                        email_id: emailId,
                                    }
                                })
                                .then((response) => {
                                    let relatedActivities = this.activities.filter(activity => activity.parent_id == emailId || activity.id == emailId);

                                    relatedActivities.forEach(activity => {
                                        const index = this.activities.findIndex(a => a === activity);

                                        if (index !== -1) {
                                            this.activities.splice(index, 1);
                                        }
                                    });

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                })
                                .catch((error) => {
                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                                });
                        }
                    });
                },

                canShowMoreActions(activity) {
                    if (activity.type === 'system') {
                        return false;
                    }

                    if (String(activity.id).startsWith('wa_') || activity.additional?.wa_message_id || (activity.title && activity.title.includes('WhatsApp Message'))) {
                        return false;
                    }

                    if (activity.type === 'email') {
                        return true;
                    }

                    const canEdit = @json(bouncer()->hasPermission('activities.edit'));
                    const canDelete = @json(bouncer()->hasPermission('activities.delete'));

                    if (canEdit && ['call', 'meeting', 'lunch'].includes(activity.type)) {
                        return true;
                    }

                    if (canDelete) {
                        return true;
                    }

                    return false;
                },

                toggleEmailQuote(id) {
                    this.expandedQuotes[id] = ! this.expandedQuotes[id];
                },

                isQuoteExpanded(id) {
                    return Boolean(this.expandedQuotes[id]);
                },

                getEmailBody(activity) {
                    const raw = activity.comment || '';
                    if (! raw) {
                        return { main: '', quote: '', hasQuote: false };
                    }

                    // Check if contains HTML markup
                    if (raw.includes('<') && raw.includes('>')) {
                        try {
                            const parser = new DOMParser();
                            const doc = parser.parseFromString(raw, 'text/html');

                            const quoteEl = doc.querySelector('.gmail_quote, .gmail_quote_container, blockquote.gmail_quote, blockquote[type="cite"], .moz-cite-prefix, #divRplyFwdMsg, #appendonsend, .quoted-text');

                            if (quoteEl) {
                                const quoteHtml = quoteEl.outerHTML;
                                quoteEl.remove();
                                const mainHtml = doc.body.innerHTML.trim();
                                return {
                                    main: mainHtml || '(Empty message)',
                                    quote: quoteHtml,
                                    hasQuote: true,
                                };
                            }
                        } catch (e) {
                            console.error(e);
                        }
                    }

                    // Plain text quote splitting (e.g. "On Sat, Sep 12 ... wrote:" or "--- Original Message ---")
                    const match = raw.match(/(\n\s*(?:On\s+[^\n\r]+wrote:|--- Original Message ---|---------- Forwarded message ---------)[\s\S]*)/i);
                    if (match && match.index !== undefined && match.index > 0) {
                        const main = raw.substring(0, match.index).trim();
                        const quote = raw.substring(match.index).trim();
                        return {
                            main: main || '(Empty message)',
                            quote: quote,
                            hasQuote: true,
                        };
                    }

                    return {
                        main: raw,
                        quote: '',
                        hasQuote: false,
                    };
                },

                formatSystemLabel(label) {
                    if (! label) {
                        return "{{ trans('admin::app.components.activities.index.empty') }}";
                    }

                    let text = String(label);

                    // If string contains HTML markup, strip it to plain text
                    if (text.includes('<') && text.includes('>')) {
                        const temp = document.createElement('div');
                        temp.innerHTML = text;
                        text = temp.textContent || temp.innerText || '';
                    }

                    text = text.replace(/\s+/g, ' ').trim();

                    if (text.length > 140) {
                        text = text.substring(0, 140) + '...';
                    }

                    return text || "{{ trans('admin::app.components.activities.index.empty') }}";
                },

                formatEmailSender(from) {
                    if (! from) return '';
                    if (typeof from === 'string') return from;
                    if (Array.isArray(from)) {
                        return from.map(f => (typeof f === 'object' && f) ? (f.name ? `${f.name} <${f.value}>` : f.value) : String(f)).filter(Boolean).join(', ');
                    }
                    if (typeof from === 'object') {
                        return from.name ? `${from.name} <${from.value}>` : (from.value || '');
                    }
                    return String(from);
                },

                formatEmailReceivers(to) {
                    if (! to) return '';
                    if (typeof to === 'string') return to;
                    if (Array.isArray(to)) {
                        return to.map(t => (typeof t === 'object' && t) ? (t.name ? `${t.name} <${t.value}>` : (t.value || t.email || '')) : String(t)).filter(Boolean).join(', ');
                    }
                    return String(to);
                },
            },
        });
    </script>
@endPushOnce
