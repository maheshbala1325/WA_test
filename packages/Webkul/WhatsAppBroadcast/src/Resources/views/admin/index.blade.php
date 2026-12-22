<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('whatsapp_broadcast', 'whatsapp_broadcast::app.menu.title') }}
    </x-slot>

    <div class="flex flex-col gap-4">
        @include('customer_database::admin.partials.tabs', ['activeTab' => 'broadcast'])

        <v-whatsapp-broadcast
            :initial-campaigns='@json($campaigns)'
            :initial-templates='@json($templates)'
            :initial-customer-count="{{ (int) $customerCount }}"
            :initial-draft='@json($initialDraft ?? null)'
            ref="whatsappBroadcast"
        ></v-whatsapp-broadcast>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-whatsapp-broadcast-template"
        >
            <div class="flex flex-col gap-3.5">
                <!-- Attio Page Header Bar -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h1 class="attio-page-title">
                            @lang('whatsapp_broadcast::app.index.title')
                        </h1>
                        <span class="attio-count-pill">
                            @{{ campaigns.length }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        @if (bouncer()->hasPermission('whatsapp_broadcast.create'))
                            <button
                                type="button"
                                class="attio-btn-primary"
                                @click="openCampaignModal"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"></path>
                                    <path d="M12 5v14"></path>
                                </svg>
                                <span>{{ ltrim(__('whatsapp_broadcast::app.index.new-campaign-btn'), '+ ') }}</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Unified Attio Campaigns Table Card -->
                <div class="attio-grid-card">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[920px] text-left text-sm">
                            <thead class="attio-table-head">
                                <tr>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.campaign-name')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.template-name')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.recipients')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.sent')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.delivered')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.read')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.failed')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_broadcast::app.index.columns.status')</th>
                                    <th class="px-4 py-2.5 text-right font-medium">@lang('whatsapp_broadcast::app.index.columns.actions')</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-if="! campaigns.length">
                                    <td
                                        colspan="9"
                                        class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        @lang('whatsapp_broadcast::app.index.no-campaigns')
                                    </td>
                                </tr>

                                <tr
                                    v-for="campaign in campaigns"
                                    :key="campaign.id"
                                    class="attio-table-row"
                                >
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                        @{{ campaign.name }}
                                    </td>

                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                        @{{ campaign.template_name }}
                                    </td>

                                    <td class="px-4 py-3 font-semibold tabular-nums text-gray-900 dark:text-white">
                                        @{{ campaign.recipients_count }}
                                    </td>

                                    <td class="px-4 py-3 font-medium tabular-nums text-emerald-600 dark:text-emerald-400">
                                        @{{ campaign.sent_count }}
                                    </td>

                                    <td class="px-4 py-3 font-medium tabular-nums text-blue-600 dark:text-blue-400">
                                        @{{ campaign.delivered_count }}
                                    </td>

                                    <td class="px-4 py-3 font-medium tabular-nums text-indigo-600 dark:text-indigo-400">
                                        @{{ campaign.read_count }}
                                    </td>

                                    <td class="px-4 py-3 font-medium tabular-nums text-red-600 dark:text-red-400">
                                        @{{ campaign.failed_count }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            :class="statusBadgeClass(campaign.status)"
                                        >
                                            @{{ campaign.status }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        @if (bouncer()->hasPermission('whatsapp_broadcast.logs'))
                                            <button
                                                type="button"
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white"
                                                @click="openLogsModal(campaign)"
                                            >
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                                                    <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                                                    <path d="M10 9H8"></path>
                                                    <path d="M16 13H8"></path>
                                                    <path d="M16 17H8"></path>
                                                </svg>
                                                <span>Logs</span>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- New Broadcast Campaign Modal -->
                <form @submit.prevent="queueBroadcastCampaign">
                    <x-admin::modal ref="campaignModal" size="medium">
                        <x-slot:header>
                            <p class="attio-modal-title">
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
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="relative">
                                        <label class="mb-1.5 block text-xs font-medium text-gray-800 dark:text-white">
                                            @lang('whatsapp_broadcast::app.index.campaign-modal.meta-template-name') *
                                        </label>

                                        <div class="relative">
                                            <input
                                                type="text"
                                                v-model="campaignForm.template_name"
                                                required
                                                autocomplete="off"
                                                placeholder="@lang('whatsapp_broadcast::app.index.campaign-modal.meta-template-placeholder')"
                                                class="w-full rounded border border-gray-300 px-2.5 py-2 pr-8 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                @focus="openTemplateDropdown"
                                                @input="onTemplateNameInput"
                                                @blur="closeTemplateDropdownDelayed"
                                                @keydown.escape="templateDropdownOpen = false"
                                            />

                                            <button
                                                type="button"
                                                tabindex="-1"
                                                class="absolute inset-y-0 right-0 flex items-center px-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                                @mousedown.prevent="toggleTemplateDropdown"
                                            >
                                                <span class="text-[10px]">▼</span>
                                            </button>
                                        </div>

                                        <div
                                            v-if="templateDropdownOpen"
                                            class="absolute left-0 right-0 z-50 mt-1 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
                                            style="max-height: 220px;"
                                        >
                                            <div
                                                v-if="! filteredBroadcastTemplates.length"
                                                class="px-3 py-2.5 text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                No matching templates
                                            </div>

                                            <button
                                                v-for="tpl in filteredBroadcastTemplates"
                                                :key="tpl.id"
                                                type="button"
                                                class="flex w-full items-center justify-between gap-2 border-b border-gray-100 px-3 py-2 text-left text-xs transition-colors last:border-b-0 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800"
                                                :class="{ 'bg-blue-50/70 dark:bg-blue-950/40': campaignForm.template_name === tpl.name && campaignForm.template_language === tpl.language }"
                                                @mousedown.prevent="selectBroadcastTemplate(tpl)"
                                            >
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate font-semibold text-gray-900 dark:text-white">
                                                        @{{ tpl.name }}
                                                    </p>
                                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                                        @{{ tpl.language }}
                                                    </p>
                                                </div>

                                                <span
                                                    class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                    :class="templateStatusBadgeClass(tpl.status)"
                                                >
                                                    @{{ tpl.status }}
                                                </span>
                                            </button>
                                        </div>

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

                                            <label class="attio-btn-outline shrink-0 cursor-pointer text-center">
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
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    class="attio-btn-outline"
                                    @click="$refs.campaignModal.close()"
                                >
                                    @lang('whatsapp_broadcast::app.index.campaign-modal.cancel-btn')
                                </button>

                                <button
                                    type="submit"
                                    class="attio-btn-primary"
                                    :disabled="isQueueingCampaign || isUploadingHeaderMedia"
                                >
                                    <svg
                                        v-if="isQueueingCampaign"
                                        class="h-3.5 w-3.5 animate-spin"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        aria-hidden="true"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>@lang('whatsapp_broadcast::app.index.campaign-modal.queue-btn')</span>
                                </button>
                            </div>
                        </x-slot>
                    </x-admin::modal>
                </form>

                <!-- Broadcast Logs Modal -->
                <x-admin::modal ref="logsModal" size="large">
                    <x-slot:header>
                        <p class="attio-modal-title">
                            @lang('whatsapp_broadcast::app.index.logs-modal.title')
                            <span v-if="activeLogCampaign" class="text-xs font-normal text-gray-500">
                                &mdash; @{{ activeLogCampaign.name }}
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
                                    class="attio-btn-outline"
                                    style="height: 28px; padding: 0 10px; font-size: 12px;"
                                    @click="openLogsModal(activeLogCampaign)"
                                >
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                        <path d="M3 3v5h5"></path>
                                        <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                                        <path d="M16 16h5v5"></path>
                                    </svg>
                                    <span>Refresh</span>
                                </button>
                            </div>

                            <div class="attio-grid-card max-h-[360px] overflow-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="attio-table-head">
                                        <tr>
                                            <th class="px-3 py-2.5 font-medium">Customer</th>
                                            <th class="px-3 py-2.5 font-medium">Mobile Number</th>
                                            <th class="px-3 py-2.5 font-medium">Status</th>
                                            <th class="px-3 py-2.5 font-medium">Updated</th>
                                            <th class="px-3 py-2.5 font-medium">Failure Reason</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        <tr v-if="! campaignLogs.length">
                                            <td colspan="5" class="px-3 py-6 text-center text-gray-500">
                                                @lang('whatsapp_broadcast::app.index.logs-modal.empty')
                                            </td>
                                        </tr>

                                        <tr
                                            v-for="log in campaignLogs"
                                            :key="log.id"
                                            class="attio-table-row"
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
                                            <td class="whitespace-nowrap px-3 py-2 text-gray-500 dark:text-gray-400">
                                                @{{ formatLogTime(log.read_at || log.delivered_at || log.sent_at || log.created_at) }}
                                            </td>
                                            <td class="max-w-[260px] break-words px-3 py-2">
                                                <span v-if="log.error_message" class="text-red-600 dark:text-red-400">
                                                    @{{ log.error_message }}
                                                </span>
                                                <span v-else class="text-gray-400">&mdash;</span>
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
                            class="attio-btn-outline"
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
                        isQueueingCampaign: false,
                        isUploadingHeaderMedia: false,
                        isLoadingLogs: false,
                        headerMediaUploadError: '',
                        templateDropdownOpen: false,
                        templateFilterActive: false,
                        campaignErrors: {},
                        activeLogCampaign: null,
                        campaignLogs: [],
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
                    filteredBroadcastTemplates() {
                        const q = (this.campaignForm.template_name || '').trim().toLowerCase();

                        if (! this.templateFilterActive || ! q) {
                            return this.templates;
                        }

                        return this.templates.filter(tpl => {
                            const name = (tpl?.name || '').toLowerCase();
                            const lang = (tpl?.language || '').toLowerCase();
                            const status = (tpl?.status || '').toLowerCase();

                            return name.includes(q) || lang.includes(q) || status.includes(q);
                        });
                    },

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

                    formatLogTime(value) {
                        if (! value) {
                            return '—';
                        }

                        const d = new Date(value);
                        if (Number.isNaN(d.getTime())) {
                            return value;
                        }

                        return d.toLocaleDateString([], { day: '2-digit', month: 'short' }) + ', ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });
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

                    refreshDashboard() {
                        return this.$axios.get("{{ route('admin.whatsapp_broadcast.index') }}")
                            .then(response => {
                                this.campaigns = response.data.campaigns || [];
                                this.templates = response.data.templates || [];
                                this.customerCount = response.data.customer_count ?? this.customerCount;
                            });
                    },

                    openTemplateDropdown() {
                        this.templateFilterActive = false;
                        this.templateDropdownOpen = true;
                    },

                    toggleTemplateDropdown() {
                        if (this.templateDropdownOpen) {
                            this.templateDropdownOpen = false;
                        } else {
                            this.openTemplateDropdown();
                        }
                    },

                    onTemplateNameInput() {
                        this.templateFilterActive = true;
                        this.templateDropdownOpen = true;
                    },

                    closeTemplateDropdownDelayed() {
                        setTimeout(() => {
                            this.templateDropdownOpen = false;
                        }, 150);
                    },

                    selectBroadcastTemplate(tpl) {
                        this.campaignForm.template_name = tpl.name || '';
                        if (tpl.language) {
                            this.campaignForm.template_language = tpl.language;
                        }
                        this.templateFilterActive = false;
                        this.templateDropdownOpen = false;
                        this.syncTemplateParamDefaults();
                    },

                    templateStatusBadgeClass(status) {
                        const upper = String(status || '').toUpperCase();
                        if (upper === 'APPROVED') {
                            return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                        }
                        if (upper === 'REJECTED') {
                            return 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300';
                        }

                        return 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
                    },

                    openCampaignModal() {
                        this.campaignErrors = {};
                        this.headerMediaUploadError = '';
                        this.templateDropdownOpen = false;
                        this.templateFilterActive = false;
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
                        this.templateDropdownOpen = false;
                        this.templateFilterActive = false;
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
