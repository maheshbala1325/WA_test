<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('whatsapp_broadcast', 'whatsapp_broadcast::app.menu.title') }}
    </x-slot>

    <v-whatsapp-broadcast
        :initial-campaigns='@json($campaigns)'
        :initial-templates='@json($templates)'
        :initial-customer-count="{{ (int) $customerCount }}"
        :initial-draft='@json($initialDraft ?? null)'
        ref="whatsappBroadcast"
    ></v-whatsapp-broadcast>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-whatsapp-broadcast-template"
        >
            <div class="flex flex-col gap-4">
                <!-- Header Bar -->
                <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                    <div class="text-xl font-bold text-gray-900 dark:text-white">
                        @lang('whatsapp_broadcast::app.index.title')
                    </div>

                    <div class="flex items-center gap-x-2.5">
                        @if (bouncer()->hasPermission('whatsapp.settings'))
                            <a
                                href="{{ route('admin.whatsapp.settings.edit') }}"
                                class="secondary-button"
                            >
                                Settings
                            </a>
                        @endif

                        @if (bouncer()->hasPermission('whatsapp_broadcast.templates'))
                            <button
                                type="button"
                                class="secondary-button"
                                @click="openTemplatesModal"
                            >
                                @lang('whatsapp_broadcast::app.index.templates-btn') (@{{ templates.length }})
                            </button>
                        @endif

                        @if (bouncer()->hasPermission('whatsapp_broadcast.create'))
                            <button
                                type="button"
                                class="primary-button"
                                @click="openCampaignModal"
                            >
                                @lang('whatsapp_broadcast::app.index.new-campaign-btn')
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Campaigns Table -->
                <div class="overflow-hidden rounded-lg border border-gray-300 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[920px] text-left text-sm">
                            <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400">
                                <tr>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.campaign-name')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.template-name')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.recipients')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.sent')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.delivered')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.read')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.failed')</th>
                                    <th class="px-4 py-3">@lang('whatsapp_broadcast::app.index.columns.status')</th>
                                    <th class="px-4 py-3 text-right">@lang('whatsapp_broadcast::app.index.columns.actions')</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                <tr v-if="! campaigns.length">
                                    <td
                                        colspan="9"
                                        class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        @lang('whatsapp_broadcast::app.index.no-campaigns')
                                    </td>
                                </tr>

                                <tr
                                    v-for="campaign in campaigns"
                                    :key="campaign.id"
                                    class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-950"
                                >
                                    <td class="px-4 py-3.5 font-medium text-gray-900 dark:text-white">
                                        @{{ campaign.name }}
                                    </td>

                                    <td class="px-4 py-3.5 text-gray-700 dark:text-gray-300">
                                        @{{ campaign.template_name }}
                                    </td>

                                    <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-white">
                                        @{{ campaign.recipients_count }}
                                    </td>

                                    <td class="px-4 py-3.5 font-semibold text-emerald-600 dark:text-emerald-400">
                                        @{{ campaign.sent_count }}
                                    </td>

                                    <td class="px-4 py-3.5 font-semibold text-blue-600 dark:text-blue-400">
                                        @{{ campaign.delivered_count }}
                                    </td>

                                    <td class="px-4 py-3.5 font-semibold text-purple-600 dark:text-purple-400">
                                        @{{ campaign.read_count }}
                                    </td>

                                    <td class="px-4 py-3.5 font-semibold text-red-600 dark:text-red-400">
                                        @{{ campaign.failed_count }}
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <span
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            :class="statusBadgeClass(campaign.status)"
                                        >
                                            @{{ campaign.status }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5 text-right">
                                        @if (bouncer()->hasPermission('whatsapp_broadcast.logs'))
                                            <button
                                                type="button"
                                                class="cursor-pointer font-semibold text-brandColor hover:underline"
                                                @click="openLogsModal(campaign)"
                                            >
                                                Logs
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- WhatsApp Templates Modal -->
                <x-admin::modal ref="templatesModal" size="medium">
                    <x-slot:header>
                        <p class="text-lg font-bold text-gray-800 dark:text-white">
                            @lang('whatsapp_broadcast::app.index.templates-modal.title')
                        </p>
                    </x-slot>

                    <x-slot:content>
                        <div class="flex flex-col gap-4 py-1">
                            <!-- Create Template & Submit Request to Meta -->
                            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                                <p class="mb-3 text-sm font-semibold text-gray-800 dark:text-white">
                                    @lang('whatsapp_broadcast::app.index.templates-modal.create-heading')
                                </p>

                                <form @submit.prevent="submitTemplateToMeta" class="flex flex-col gap-3">
                                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                        <input
                                            type="text"
                                            v-model="templateForm.name"
                                            required
                                            placeholder="@lang('whatsapp_broadcast::app.index.templates-modal.name-placeholder')"
                                            class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />

                                        <input
                                            type="text"
                                            v-model="templateForm.language"
                                            required
                                            placeholder="@lang('whatsapp_broadcast::app.index.templates-modal.language-placeholder')"
                                            class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />

                                        <select
                                            v-model="templateForm.category"
                                            class="custom-select w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        >
                                            <option value="MARKETING">MARKETING</option>
                                            <option value="UTILITY">UTILITY</option>
                                            <option value="AUTHENTICATION">AUTHENTICATION</option>
                                        </select>
                                    </div>

                                    <textarea
                                        v-model="templateForm.body"
                                        required
                                        rows="3"
                                        placeholder="@lang('whatsapp_broadcast::app.index.templates-modal.body-placeholder')"
                                        class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                    ></textarea>

                                    <p
                                        v-if="templateError"
                                        class="text-xs font-medium text-red-600 dark:text-red-400"
                                    >
                                        @{{ templateError }}
                                    </p>

                                    <div class="flex justify-end">
                                        <x-admin::button
                                            button-type="submit"
                                            class="primary-button justify-center"
                                            :title="trans('whatsapp_broadcast::app.index.templates-modal.submit-btn')"
                                            ::loading="isSubmittingTemplate"
                                            ::disabled="isSubmittingTemplate"
                                        />
                                    </div>
                                </form>
                            </div>

                            <!-- Sync Bar -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    @lang('whatsapp_broadcast::app.index.templates-modal.sync-help')
                                </p>

                                <x-admin::button
                                    button-type="button"
                                    class="secondary-button justify-center"
                                    :title="trans('whatsapp_broadcast::app.index.templates-modal.sync-btn')"
                                    ::loading="isSyncingTemplates"
                                    ::disabled="isSyncingTemplates"
                                    @click="syncTemplatesFromMeta"
                                />
                            </div>

                            <!-- Synced Templates Table -->
                            <div class="max-h-[260px] overflow-auto rounded-lg border border-gray-200 dark:border-gray-800">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-gray-200 bg-gray-50 font-semibold text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400">
                                        <tr>
                                            <th class="px-3 py-2.5">Name</th>
                                            <th class="px-3 py-2.5">Category</th>
                                            <th class="px-3 py-2.5">Language</th>
                                            <th class="px-3 py-2.5">Status</th>
                                            <th class="px-3 py-2.5">Body</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                        <tr v-if="! templates.length">
                                            <td colspan="5" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">
                                                @lang('whatsapp_broadcast::app.index.templates-modal.empty')
                                            </td>
                                        </tr>

                                        <tr
                                            v-for="tpl in templates"
                                            :key="tpl.id"
                                            class="hover:bg-gray-50 dark:hover:bg-gray-950"
                                        >
                                            <td class="px-3 py-2.5 font-semibold text-gray-900 dark:text-white">
                                                @{{ tpl.name }}
                                            </td>
                                            <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                                @{{ tpl.category }}
                                            </td>
                                            <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                                @{{ tpl.language }}
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                    :class="templateStatusClass(tpl.status)"
                                                >
                                                    @{{ tpl.status }}
                                                </span>
                                            </td>
                                            <td class="max-w-[220px] truncate px-3 py-2.5 text-gray-600 dark:text-gray-300" :title="tpl.body || ''">
                                                @{{ tpl.body || '-' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </x-slot>

                    <x-slot:footer>
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.templatesModal.close()"
                        >
                            @lang('whatsapp_broadcast::app.index.templates-modal.close-btn')
                        </button>
                    </x-slot>
                </x-admin::modal>

                <!-- New Broadcast Campaign Modal -->
                <form @submit.prevent="queueBroadcastCampaign">
                    <x-admin::modal ref="campaignModal" size="medium">
                        <x-slot:header>
                            <p class="text-lg font-bold text-gray-800 dark:text-white">
                                @lang('whatsapp_broadcast::app.index.campaign-modal.title')
                            </p>
                        </x-slot>

                        <x-slot:content>
                            <div class="flex flex-col gap-3.5 py-1">
                                <!-- Pre-filled Customer Selection Summary -->
                                <div
                                    v-if="draftSummary"
                                    class="rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-900 dark:border-blue-800/80 dark:bg-blue-950/50 dark:text-blue-200"
                                >
                                    <p class="font-semibold">
                                        @{{ "@lang('whatsapp_broadcast::app.index.campaign-modal.selected-recipients-info')".replace(':count', draftSummary.valid_count) }}
                                    </p>
                                    <p v-if="draftSummary.skipped_count > 0" class="mt-0.5 text-amber-700 dark:text-amber-300">
                                        @{{ "@lang('whatsapp_broadcast::app.index.campaign-modal.skipped-recipients-info')".replace(':count', draftSummary.skipped_count) }}
                                    </p>
                                </div>

                                <!-- Campaign Name -->
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                                        @lang('whatsapp_broadcast::app.index.campaign-modal.campaign-name') *
                                    </label>

                                    <input
                                        type="text"
                                        v-model="campaignForm.name"
                                        required
                                        class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                    />

                                    <p v-if="campaignErrors.name" class="mt-1 text-xs text-red-600">
                                        @{{ campaignErrors.name[0] }}
                                    </p>
                                </div>

                                <!-- Meta Template Name & Template Language -->
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                                            @lang('whatsapp_broadcast::app.index.campaign-modal.meta-template-name') *
                                        </label>

                                        <input
                                            type="text"
                                            v-model="campaignForm.template_name"
                                            list="whatsapp-broadcast-template-list"
                                            required
                                            placeholder="@lang('whatsapp_broadcast::app.index.campaign-modal.meta-template-placeholder')"
                                            class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />

                                        <datalist id="whatsapp-broadcast-template-list">
                                            <option
                                                v-for="tpl in templates"
                                                :key="tpl.id"
                                                :value="tpl.name"
                                            >
                                                @{{ tpl.name }} (@{{ tpl.language }}) - @{{ tpl.status }}
                                            </option>
                                        </datalist>

                                        <p v-if="campaignErrors.template_name" class="mt-1 text-xs text-red-600">
                                            @{{ campaignErrors.template_name[0] }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                                            @lang('whatsapp_broadcast::app.index.campaign-modal.template-language')
                                        </label>

                                        <input
                                            type="text"
                                            v-model="campaignForm.template_language"
                                            class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />
                                    </div>
                                </div>

                                <!-- Dynamic Template Parameters (Header / Body / Buttons) -->
                                <div
                                    v-if="hasTemplateParameters"
                                    class="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50/60 p-3 dark:border-amber-800/60 dark:bg-amber-950/30"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-gray-800 dark:text-white">
                                            Template Parameters Required by Meta
                                        </p>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                            @{{ matchedTemplate?.name }} (@{{ matchedTemplate?.language }})
                                        </span>
                                    </div>

                                    <!-- Media Header -->
                                    <div v-if="templateRequirements.headerMedia" class="flex flex-col gap-1.5">
                                        <label class="block text-xs font-medium text-gray-800 dark:text-white">
                                            Header @{{ templateRequirements.headerMedia.format }} (URL or Upload) *
                                        </label>

                                        <div v-if="campaignForm.template_params.header.media_id" class="flex items-center justify-between rounded border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                                            <span class="truncate">
                                                Uploaded to Meta: <strong>@{{ campaignForm.template_params.header.filename || campaignForm.template_params.header.media_id }}</strong>
                                            </span>
                                            <button
                                                type="button"
                                                class="ml-2 font-semibold text-red-600 hover:underline"
                                                @click="clearUploadedHeaderMedia"
                                            >
                                                Remove
                                            </button>
                                        </div>

                                        <div v-else class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                            <input
                                                type="url"
                                                v-model="campaignForm.template_params.header.link"
                                                :placeholder="`https://example.com/sample.${templateRequirements.headerMedia.format === 'IMAGE' ? 'jpg' : (templateRequirements.headerMedia.format === 'VIDEO' ? 'mp4' : 'pdf')}`"
                                                class="w-full rounded border border-gray-300 bg-white px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                            />

                                            <label class="secondary-button shrink-0 cursor-pointer text-center">
                                                @{{ isUploadingHeaderMedia ? 'Uploading...' : 'Upload File' }}
                                                <input
                                                    type="file"
                                                    class="hidden"
                                                    :disabled="isUploadingHeaderMedia"
                                                    :accept="templateRequirements.headerMedia.accept"
                                                    @change="uploadHeaderMediaFile"
                                                />
                                            </label>
                                        </div>

                                        <p v-if="headerMediaError" class="text-xs text-red-600">
                                            @{{ headerMediaError }}
                                        </p>
                                    </div>

                                    <!-- Text Header Variables -->
                                    <div
                                        v-for="item in templateRequirements.headerVars"
                                        :key="`hdr-${item.key}`"
                                    >
                                        <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                                            Header Variable @{{ formatPlaceholderLabel(item.key) }} *
                                        </label>

                                        <input
                                            type="text"
                                            v-model="campaignForm.template_params.header.variables[item.key]"
                                            required
                                            :placeholder="item.example ? `e.g. ${item.example}` : `Enter value for ${formatPlaceholderLabel(item.key)}`"
                                            class="w-full rounded border border-gray-300 bg-white px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />

                                        <p v-if="campaignErrors[`template_params.header.${item.key}`]" class="mt-1 text-xs text-red-600">
                                            @{{ campaignErrors[`template_params.header.${item.key}`][0] }}
                                        </p>
                                    </div>

                                    <!-- Body Variables -->
                                    <div
                                        v-for="item in templateRequirements.bodyVars"
                                        :key="`body-${item.key}`"
                                    >
                                        <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                                            Body Variable @{{ formatPlaceholderLabel(item.key) }} *
                                        </label>

                                        <input
                                            type="text"
                                            v-model="campaignForm.template_params.body[item.key]"
                                            required
                                            :placeholder="item.example ? `e.g. ${item.example}` : `Enter value for ${formatPlaceholderLabel(item.key)}`"
                                            class="w-full rounded border border-gray-300 bg-white px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />

                                        <p v-if="campaignErrors[`template_params.body.${item.key}`]" class="mt-1 text-xs text-red-600">
                                            @{{ campaignErrors[`template_params.body.${item.key}`][0] }}
                                        </p>
                                    </div>

                                    <!-- Button Parameters (Copy Offer Code / Dynamic URL) -->
                                    <div
                                        v-for="btn in templateRequirements.buttons"
                                        :key="`btn-${btn.index}`"
                                    >
                                        <label class="mb-1 block text-xs font-medium text-gray-800 dark:text-white">
                                            @{{ btn.label }} *
                                        </label>

                                        <input
                                            type="text"
                                            v-model="campaignForm.template_params.buttons[btn.index]"
                                            required
                                            :placeholder="btn.placeholder"
                                            class="w-full rounded border border-gray-300 bg-white px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                        />

                                        <p v-if="campaignErrors[`template_params.buttons.${btn.index}`]" class="mt-1 text-xs text-red-600">
                                            @{{ campaignErrors[`template_params.buttons.${btn.index}`][0] }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Send to all customers checkbox -->
                                <label class="flex cursor-pointer select-none items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <input
                                        type="checkbox"
                                        v-model="campaignForm.send_all_customers"
                                        class="h-4 w-4 rounded border-gray-300 text-brandColor focus:ring-brandColor"
                                    />
                                    <span>
                                        @lang('whatsapp_broadcast::app.index.campaign-modal.send-all-customers') (@{{ customerCount }})
                                    </span>
                                </label>

                                <!-- Or paste mobile numbers -->
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                                        @lang('whatsapp_broadcast::app.index.campaign-modal.paste-numbers')
                                    </label>

                                    <textarea
                                        v-model="campaignForm.mobile_numbers"
                                        rows="3"
                                        placeholder="@lang('whatsapp_broadcast::app.index.campaign-modal.paste-placeholder')"
                                        class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                    ></textarea>

                                    <p v-if="campaignErrors.mobile_numbers" class="mt-1 text-xs text-red-600">
                                        @{{ campaignErrors.mobile_numbers[0] }}
                                    </p>
                                </div>
                            </div>
                        </x-slot>

                        <x-slot:footer>
                            <div class="flex items-center justify-end gap-2.5">
                                <button
                                    type="button"
                                    class="secondary-button"
                                    @click="$refs.campaignModal.close()"
                                >
                                    @lang('whatsapp_broadcast::app.index.campaign-modal.cancel-btn')
                                </button>

                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    :title="trans('whatsapp_broadcast::app.index.campaign-modal.queue-btn')"
                                    ::loading="isQueueingCampaign"
                                    ::disabled="isQueueingCampaign || isUploadingHeaderMedia"
                                />
                            </div>
                        </x-slot>
                    </x-admin::modal>
                </form>

                <!-- Broadcast Logs Modal -->
                <x-admin::modal ref="logsModal" size="large">
                    <x-slot:header>
                        <p class="text-lg font-bold text-gray-800 dark:text-white">
                            @lang('whatsapp_broadcast::app.index.logs-modal.title')
                            <span v-if="activeLogCampaign" class="text-sm font-normal text-gray-500">
                                — @{{ activeLogCampaign.name }}
                            </span>
                        </p>
                    </x-slot>

                    <x-slot:content>
                        <div v-if="isLoadingLogs" class="py-8 text-center text-sm text-gray-500">
                            Loading logs...
                        </div>

                        <div v-else class="flex flex-col gap-3 py-1">
                            <div
                                v-if="activeLogCampaign"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs dark:border-gray-800 dark:bg-gray-950"
                            >
                                <div class="flex flex-wrap items-center gap-4">
                                    <span><strong>Template:</strong> @{{ activeLogCampaign.template_name }} (@{{ activeLogCampaign.template_language }})</span>
                                    <span><strong>Recipients:</strong> @{{ activeLogCampaign.recipients_count }}</span>
                                    <span class="text-emerald-600"><strong>Sent:</strong> @{{ activeLogCampaign.sent_count }}</span>
                                    <span class="text-blue-600"><strong>Delivered:</strong> @{{ activeLogCampaign.delivered_count }}</span>
                                    <span class="text-purple-600"><strong>Read:</strong> @{{ activeLogCampaign.read_count }}</span>
                                    <span class="text-red-600"><strong>Failed:</strong> @{{ activeLogCampaign.failed_count }}</span>
                                </div>

                                <button
                                    type="button"
                                    class="cursor-pointer font-semibold text-brandColor hover:underline"
                                    @click="openLogsModal(activeLogCampaign)"
                                >
                                    Refresh
                                </button>
                            </div>

                            <div class="max-h-[360px] overflow-auto rounded-lg border border-gray-200 dark:border-gray-800">
                                <table class="w-full text-left text-xs">
                                    <thead class="border-b border-gray-200 bg-gray-50 font-semibold text-gray-600 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400">
                                        <tr>
                                            <th class="px-3 py-2.5">Customer</th>
                                            <th class="px-3 py-2.5">Mobile Number</th>
                                            <th class="px-3 py-2.5">Status</th>
                                            <th class="px-3 py-2.5">Message ID</th>
                                            <th class="px-3 py-2.5">Error</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                        <tr v-if="! campaignLogs.length">
                                            <td colspan="5" class="px-3 py-6 text-center text-gray-500">
                                                @lang('whatsapp_broadcast::app.index.logs-modal.empty')
                                            </td>
                                        </tr>

                                        <tr
                                            v-for="log in campaignLogs"
                                            :key="log.id"
                                            class="hover:bg-gray-50 dark:hover:bg-gray-950"
                                        >
                                            <td class="px-3 py-2 text-gray-800 dark:text-gray-200">
                                                @{{ log.customer_name || '-' }}
                                            </td>
                                            <td class="px-3 py-2 font-mono text-gray-800 dark:text-gray-200">
                                                @{{ log.mobile_number }}
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                    :class="statusBadgeClass(log.status)"
                                                >
                                                    @{{ log.status }}
                                                </span>
                                            </td>
                                            <td class="max-w-[160px] truncate px-3 py-2 font-mono text-gray-500" :title="log.wa_message_id || ''">
                                                @{{ log.wa_message_id || '-' }}
                                            </td>
                                            <td class="max-w-[260px] break-words px-3 py-2 text-red-600 dark:text-red-400">
                                                @{{ log.error_message || '-' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </x-slot>

                    <x-slot:footer>
                        <button
                            type="button"
                            class="secondary-button"
                            @click="$refs.logsModal.close()"
                        >
                            Close
                        </button>
                    </x-slot>
                </x-admin::modal>
            </div>
        </script>

        <script type="module">
            app.component('v-whatsapp-broadcast', {
                template: '#v-whatsapp-broadcast-template',

                props: {
                    initialCampaigns: {
                        type: Array,
                        default: () => [],
                    },
                    initialTemplates: {
                        type: Array,
                        default: () => [],
                    },
                    initialCustomerCount: {
                        type: Number,
                        default: 0,
                    },
                    initialDraft: {
                        type: Object,
                        default: null,
                    },
                },

                data() {
                    return {
                        campaigns: this.initialCampaigns,
                        templates: this.initialTemplates,
                        customerCount: this.initialCustomerCount,
                        draftSummary: null,
                        isSubmittingTemplate: false,
                        isSyncingTemplates: false,
                        isQueueingCampaign: false,
                        isUploadingHeaderMedia: false,
                        isLoadingLogs: false,
                        templateError: '',
                        headerMediaUploadError: '',
                        campaignErrors: {},
                        activeLogCampaign: null,
                        campaignLogs: [],
                        templateForm: {
                            name: '',
                            language: 'en_US',
                            category: 'MARKETING',
                            body: '',
                        },
                        campaignForm: {
                            name: '',
                            template_name: '',
                            template_language: 'en_US',
                            template_params: {
                                header: {
                                    link: '',
                                    media_id: '',
                                    filename: '',
                                    variables: {},
                                },
                                body: {},
                                buttons: {},
                            },
                            send_all_customers: false,
                            customer_ids: [],
                            mobile_numbers: '',
                        },
                    };
                },

                computed: {
                    matchedTemplate() {
                        const name = (this.campaignForm.template_name || '').trim();
                        if (! name) {
                            return null;
                        }

                        const lang = (this.campaignForm.template_language || '').trim();

                        return this.templates.find(t => t.name === name && t.language === lang)
                            || this.templates.find(t => t.name === name)
                            || null;
                    },

                    templateRequirements() {
                        const reqs = {
                            headerMedia: null,
                            headerVars: [],
                            bodyVars: [],
                            buttons: [],
                        };

                        const components = this.matchedTemplate?.components;
                        if (! Array.isArray(components)) {
                            return reqs;
                        }

                        for (const comp of components) {
                            const type = String(comp?.type || '').toUpperCase();

                            if (type === 'HEADER') {
                                const format = String(comp?.format || '').toUpperCase();

                                if (['IMAGE', 'VIDEO', 'DOCUMENT'].includes(format)) {
                                    const acceptMap = {
                                        IMAGE: 'image/jpeg,image/png,image/webp',
                                        VIDEO: 'video/mp4,video/3gpp',
                                        DOCUMENT: '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt',
                                    };

                                    reqs.headerMedia = {
                                        format,
                                        accept: acceptMap[format] || '*',
                                    };
                                } else if (format === 'TEXT') {
                                    const keys = this.extractPlaceholderKeys(comp?.text || '');
                                    const named = Array.isArray(comp?.example?.header_text_named_params)
                                        ? comp.example.header_text_named_params
                                        : [];
                                    const positional = Array.isArray(comp?.example?.header_text)
                                        ? comp.example.header_text
                                        : [];

                                    reqs.headerVars = keys.map((key, idx) => ({
                                        key,
                                        example: named.find(n => n?.param_name === key)?.example || positional[idx] || '',
                                    }));
                                }
                            } else if (type === 'BODY') {
                                const keys = this.extractPlaceholderKeys(comp?.text || '');
                                const named = Array.isArray(comp?.example?.body_text_named_params)
                                    ? comp.example.body_text_named_params
                                    : [];
                                const positional = Array.isArray(comp?.example?.body_text?.[0])
                                    ? comp.example.body_text[0]
                                    : [];

                                reqs.bodyVars = keys.map((key, idx) => ({
                                    key,
                                    example: named.find(n => n?.param_name === key)?.example || positional[idx] || '',
                                }));
                            } else if (type === 'BUTTONS' && Array.isArray(comp?.buttons)) {
                                comp.buttons.forEach((btn, index) => {
                                    const btnType = String(btn?.type || '').toUpperCase();
                                    const indexKey = String(index);
                                    const rawExample = Array.isArray(btn?.example) ? (btn.example[0] || '') : (btn?.example || '');

                                    if (btnType === 'COPY_CODE') {
                                        reqs.buttons.push({
                                            index: indexKey,
                                            type: 'COPY_CODE',
                                            label: `Offer / Coupon Code (Button #${index + 1})`,
                                            placeholder: rawExample ? `e.g. ${rawExample}` : 'Enter offer code',
                                            defaultValue: String(rawExample || ''),
                                        });
                                    } else if (btnType === 'URL' && this.extractPlaceholderKeys(btn?.url || '').length) {
                                        reqs.buttons.push({
                                            index: indexKey,
                                            type: 'URL',
                                            label: `Dynamic URL Suffix (Button #${index + 1}: ${btn.text || btn.url})`,
                                            placeholder: rawExample ? `e.g. ${rawExample}` : 'Enter dynamic URL parameter',
                                            defaultValue: String(rawExample || ''),
                                        });
                                    }
                                });
                            }
                        }

                        return reqs;
                    },

                    hasTemplateParameters() {
                        const r = this.templateRequirements;

                        return Boolean(
                            r.headerMedia
                            || r.headerVars.length
                            || r.bodyVars.length
                            || r.buttons.length
                        );
                    },

                    headerMediaError() {
                        return this.headerMediaUploadError
                            || this.campaignErrors['template_params.header.link']?.[0]
                            || '';
                    },
                },

                watch: {
                    'campaignForm.template_name'(newName) {
                        const trimmed = (newName || '').trim();
                        if (! trimmed) {
                            return;
                        }

                        const exactMatch = this.templates.find(
                            t => t.name === trimmed && t.language === (this.campaignForm.template_language || '').trim()
                        );
                        if (! exactMatch) {
                            const firstMatch = this.templates.find(t => t.name === trimmed);
                            if (firstMatch?.language) {
                                this.campaignForm.template_language = firstMatch.language;
                            }
                        }

                        this.syncTemplateParamDefaults();
                    },

                    'campaignForm.template_language'() {
                        this.syncTemplateParamDefaults();
                    },
                },

                mounted() {
                    if (this.initialDraft && Array.isArray(this.initialDraft.mobile_numbers) && this.initialDraft.mobile_numbers.length) {
                        this.openDraftCampaignModal(this.initialDraft);

                        if (window.location.search.includes('compose=1')) {
                            window.history.replaceState({}, '', window.location.pathname);
                        }
                    }
                },

                methods: {
                    emptyTemplateParams() {
                        return {
                            header: {
                                link: '',
                                media_id: '',
                                filename: '',
                                variables: {},
                            },
                            body: {},
                            buttons: {},
                        };
                    },

                    extractPlaceholderKeys(text) {
                        const pattern = new RegExp('[{][{]\\s*([a-zA-Z0-9_]+)\\s*[}][}]', 'g');
                        const matches = [...String(text || '').matchAll(pattern)].map(m => m[1]);
                        const unique = [...new Set(matches)];

                        if (unique.length && unique.every(k => /^\d+$/.test(k))) {
                            unique.sort((a, b) => Number(a) - Number(b));
                        }

                        return unique;
                    },

                    formatPlaceholderLabel(key) {
                        return '{' + '{' + key + '}' + '}';
                    },

                    syncTemplateParamDefaults() {
                        const reqs = this.templateRequirements;
                        const params = this.emptyTemplateParams();

                        for (const item of reqs.headerVars) {
                            params.header.variables[item.key] = this.campaignForm.template_params?.header?.variables?.[item.key] ?? '';
                        }

                        for (const item of reqs.bodyVars) {
                            params.body[item.key] = this.campaignForm.template_params?.body?.[item.key] ?? '';
                        }

                        for (const btn of reqs.buttons) {
                            const existing = this.campaignForm.template_params?.buttons?.[btn.index];
                            params.buttons[btn.index] = (existing !== undefined && existing !== '')
                                ? existing
                                : (btn.defaultValue || '');
                        }

                        if (reqs.headerMedia) {
                            params.header.link = this.campaignForm.template_params?.header?.link ?? '';
                            params.header.media_id = this.campaignForm.template_params?.header?.media_id ?? '';
                            params.header.filename = this.campaignForm.template_params?.header?.filename ?? '';
                        }

                        this.headerMediaUploadError = '';
                        this.campaignForm.template_params = params;
                    },

                    clearUploadedHeaderMedia() {
                        this.campaignForm.template_params.header.media_id = '';
                        this.campaignForm.template_params.header.filename = '';
                        this.headerMediaUploadError = '';
                    },

                    uploadHeaderMediaFile(event) {
                        const file = event?.target?.files?.[0];
                        if (! file) {
                            return;
                        }

                        this.isUploadingHeaderMedia = true;
                        this.headerMediaUploadError = '';

                        const formData = new FormData();
                        formData.append('file', file);

                        this.$axios.post("{{ route('admin.whatsapp_broadcast.templates.upload_media') }}", formData, {
                            headers: { 'Content-Type': 'multipart/form-data' },
                        })
                            .then(response => {
                                this.isUploadingHeaderMedia = false;
                                this.campaignForm.template_params.header.media_id = response.data.media_id || '';
                                this.campaignForm.template_params.header.filename = response.data.filename || file.name;
                                this.campaignForm.template_params.header.link = '';
                            })
                            .catch(error => {
                                this.isUploadingHeaderMedia = false;
                                this.headerMediaUploadError = error?.response?.data?.errors?.file?.[0]
                                    || error?.response?.data?.message
                                    || 'Failed to upload header media.';
                            })
                            .finally(() => {
                                if (event?.target) {
                                    event.target.value = '';
                                }
                            });
                    },

                    defaultCampaignName() {
                        const now = new Date();
                        const pad = (n) => String(n).padStart(2, '0');

                        return `Broadcast ${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`;
                    },

                    statusBadgeClass(status) {
                        switch ((status || '').toLowerCase()) {
                            case 'completed':
                            case 'sent':
                            case 'delivered':
                            case 'read':
                                return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                            case 'failed':
                                return 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300';
                            default:
                                return 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300';
                        }
                    },

                    templateStatusClass(status) {
                        switch ((status || '').toUpperCase()) {
                            case 'APPROVED':
                                return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                            case 'REJECTED':
                                return 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300';
                            default:
                                return 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
                        }
                    },

                    refreshDashboard() {
                        return this.$axios.get("{{ route('admin.whatsapp_broadcast.index') }}")
                            .then(response => {
                                this.campaigns = response.data.campaigns || [];
                                this.templates = response.data.templates || [];
                                this.customerCount = response.data.customer_count ?? this.customerCount;
                            });
                    },

                    openTemplatesModal() {
                        this.templateError = '';
                        this.$refs.templatesModal.open();
                    },

                    submitTemplateToMeta() {
                        this.isSubmittingTemplate = true;
                        this.templateError = '';

                        this.$axios.post("{{ route('admin.whatsapp_broadcast.templates.submit') }}", this.templateForm)
                            .then(response => {
                                this.isSubmittingTemplate = false;
                                this.templates = response.data.templates || this.templates;
                                this.templateForm.name = '';
                                this.templateForm.body = '';

                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message,
                                });
                            })
                            .catch(error => {
                                this.isSubmittingTemplate = false;

                                const errors = error?.response?.data?.errors;
                                const firstFieldError = errors ? Object.values(errors).flat()[0] : null;
                                this.templateError = firstFieldError || error?.response?.data?.message || 'Failed to submit template to Meta.';

                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: this.templateError,
                                });
                            });
                    },

                    syncTemplatesFromMeta() {
                        this.isSyncingTemplates = true;
                        this.templateError = '';

                        this.$axios.post("{{ route('admin.whatsapp_broadcast.templates.sync') }}")
                            .then(response => {
                                this.isSyncingTemplates = false;
                                this.templates = response.data.data || [];

                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message,
                                });
                            })
                            .catch(error => {
                                this.isSyncingTemplates = false;

                                const message = error?.response?.data?.message || 'Failed to sync templates from Meta.';
                                this.templateError = message;

                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message,
                                });
                            });
                    },

                    openCampaignModal() {
                        this.campaignErrors = {};
                        this.headerMediaUploadError = '';
                        this.draftSummary = null;
                        this.campaignForm = {
                            name: this.defaultCampaignName(),
                            template_name: '',
                            template_language: 'en_US',
                            template_params: this.emptyTemplateParams(),
                            send_all_customers: false,
                            customer_ids: [],
                            mobile_numbers: '',
                        };

                        this.refreshDashboard().finally(() => {
                            this.$refs.campaignModal.open();
                        });
                    },

                    openDraftCampaignModal(draft) {
                        this.campaignErrors = {};
                        this.headerMediaUploadError = '';
                        this.draftSummary = {
                            valid_count: draft.valid_count ?? draft.mobile_numbers.length,
                            skipped_count: draft.skipped_count ?? 0,
                        };
                        this.campaignForm = {
                            name: this.defaultCampaignName(),
                            template_name: '',
                            template_language: 'en_US',
                            template_params: this.emptyTemplateParams(),
                            send_all_customers: false,
                            customer_ids: Array.isArray(draft.customer_ids) ? draft.customer_ids : [],
                            mobile_numbers: draft.mobile_numbers.join(', '),
                        };

                        this.$nextTick(() => {
                            this.$refs.campaignModal?.open();
                        });
                    },

                    queueBroadcastCampaign() {
                        this.isQueueingCampaign = true;
                        this.campaignErrors = {};

                        this.$axios.post("{{ route('admin.whatsapp_broadcast.campaigns.store') }}", this.campaignForm)
                            .then(response => {
                                this.isQueueingCampaign = false;
                                this.$refs.campaignModal.close();

                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message,
                                });

                                this.refreshDashboard();
                            })
                            .catch(error => {
                                this.isQueueingCampaign = false;

                                if (error?.response?.status === 422 && error?.response?.data?.errors) {
                                    this.campaignErrors = error.response.data.errors;
                                } else {
                                    this.$emitter.emit('add-flash', {
                                        type: 'error',
                                        message: error?.response?.data?.message || 'Failed to queue broadcast campaign.',
                                    });
                                }
                            });
                    },

                    openLogsModal(campaign) {
                        this.activeLogCampaign = campaign;
                        this.campaignLogs = [];
                        this.isLoadingLogs = true;
                        this.$refs.logsModal.open();

                        const url = "{{ route('admin.whatsapp_broadcast.campaigns.logs', ':id') }}".replace(':id', campaign.id);

                        this.$axios.get(url)
                            .then(response => {
                                this.isLoadingLogs = false;
                                this.activeLogCampaign = response.data.campaign || campaign;
                                this.campaignLogs = response.data.logs || [];
                            })
                            .catch(error => {
                                this.isLoadingLogs = false;
                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: error?.response?.data?.message || 'Failed to load broadcast logs.',
                                });
                            });
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
