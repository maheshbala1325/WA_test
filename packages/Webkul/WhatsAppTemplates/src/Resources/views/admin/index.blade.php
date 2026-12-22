<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('whatsapp_templates', 'whatsapp_templates::app.menu.title') }}
    </x-slot>

    @pushOnce('styles')
        <style>
            .wa-tpl-builder {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 1rem;
            }

            @media (min-width: 768px) {
                .wa-tpl-builder {
                    grid-template-columns: minmax(0, 1fr) 300px;
                    align-items: start;
                }
            }

            .wa-tpl-scroll {
                max-height: 68vh;
                overflow-y: auto;
                padding-right: 0.4rem;
            }

            .wa-tpl-preview-sticky {
                position: sticky;
                top: 0;
            }

            .wa-ai-card {
                border: 1px solid #bfdbfe;
                border-radius: 10px;
                background: #ffffff;
                padding: 12px 14px;
                box-shadow: 0 1px 2px rgba(37, 99, 235, 0.04);
            }

            .wa-ai-banner {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 9px 12px;
                border-radius: 9px;
                border: 1px solid #bfdbfe;
                background: #f0f7ff;
            }

            .wa-ai-pill {
                display: inline-flex;
                align-items: center;
                padding: 1px 6px;
                border-radius: 5px;
                background: #dbeafe;
                color: #1d4ed8;
                font-size: 10.5px;
                font-weight: 600;
                letter-spacing: 0.01em;
                line-height: 1.4;
            }

            .wa-ai-field-tint {
                background-color: #f0f7ff !important;
                border-color: #bfdbfe !important;
            }

            .wa-ai-btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                height: 30px;
                padding: 0 11px;
                border-radius: 7px;
                border: 1px solid #93c5fd;
                background: #ffffff;
                color: #2563eb;
                font-size: 12px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.15s ease;
            }

            .wa-ai-btn:hover:not(:disabled) {
                background: #eff6ff;
                border-color: #60a5fa;
            }

            .wa-ai-btn:disabled {
                opacity: 0.55;
                cursor: not-allowed;
                color: #64748b;
                border-color: #cbd5e1;
            }

            .wa-ai-chip {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                height: 28px;
                padding: 0 9px;
                border-radius: 6px;
                border: 1px solid #e2e8f0;
                background: #ffffff;
                color: #334155;
                font-size: 11.5px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.15s ease;
            }

            .wa-ai-chip:hover:not(:disabled) {
                background: #f8fafc;
                border-color: #cbd5e1;
            }

            .wa-ai-chip:disabled {
                opacity: 0.48;
                cursor: not-allowed;
            }

            .wa-ai-skeleton-box {
                margin-top: 10px;
                padding: 12px;
                border-radius: 8px;
                border: 1px solid #dbeafe;
                background: #f8fbff;
            }

            .wa-ai-skeleton-line {
                height: 9px;
                border-radius: 999px;
                background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
                background-size: 200% 100%;
                animation: waShimmer 1.4s infinite linear;
            }

            @keyframes waShimmer {
                0% { background-position: 200% 0; }
                100% { background-position: -200% 0; }
            }

            .wa-section-divider {
                border-top: 1px solid #e5e7eb;
                padding-top: 14px;
            }

            .attio-btn-primary:disabled {
                opacity: 0.48;
                cursor: not-allowed;
            }

            .wa-phone-bg {
                background-color: #efeae2;
                background-image: radial-gradient(rgba(17, 27, 33, 0.06) 1px, transparent 1px);
                background-size: 16px 16px;
            }

            .dark .wa-phone-bg {
                background-color: #0b141a;
                background-image: radial-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            }

            .wa-ghost-wrap {
                position: relative;
                background-color: #ffffff;
                border-radius: 7px;
            }

            .dark .wa-ghost-wrap {
                background-color: #030712;
            }

            .wa-ghost-layer,
            .attio-modal-card .wa-ghost-wrap textarea.wa-ghost-textarea {
                font-family: inherit !important;
                font-size: 13px !important;
                line-height: 1.4 !important;
                letter-spacing: normal !important;
                padding: 8px 11px !important;
                border-width: 1px !important;
                border-style: solid !important;
                white-space: pre-wrap;
                word-wrap: break-word;
                overflow-wrap: break-word;
                box-sizing: border-box !important;
                width: 100%;
                height: 82px;
            }

            .wa-ghost-layer {
                position: absolute;
                inset: 0;
                z-index: 0;
                border-color: transparent !important;
                pointer-events: none;
                overflow: hidden;
                color: transparent;
            }

            .attio-modal-card .wa-ghost-wrap textarea.wa-ghost-textarea {
                position: relative;
                z-index: 1;
                background: transparent !important;
                background-color: transparent !important;
                display: block;
                resize: none;
                overflow-y: auto;
            }
        </style>
    @endPushOnce

    <v-whatsapp-templates
        :initial-templates='@json($templates)'
        ref="whatsappTemplates"
    ></v-whatsapp-templates>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-whatsapp-templates-template"
        >
            <div class="flex flex-col gap-3.5">
                <!-- Attio Page Header Bar -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h1 class="attio-page-title">
                            @lang('whatsapp_templates::app.index.title')
                        </h1>
                        <span class="attio-count-pill">
                            @{{ templates.length }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        @if (bouncer()->hasPermission('whatsapp_templates.sync'))
                            <button
                                type="button"
                                class="attio-btn-outline"
                                :disabled="isSyncing"
                                @click="syncTemplatesFromMeta"
                            >
                                <svg
                                    class="h-3.5 w-3.5 text-gray-600 dark:text-gray-300"
                                    :class="{ 'animate-spin': isSyncing }"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.85"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                    <path d="M3 3v5h5"></path>
                                    <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                                    <path d="M16 16h5v5"></path>
                                </svg>
                                <span>@lang('whatsapp_templates::app.index.sync-btn')</span>
                            </button>
                        @endif

                        @if (bouncer()->hasPermission('whatsapp_templates.create'))
                            <button
                                type="button"
                                class="attio-btn-primary"
                                @click="openCreateModal"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14"></path>
                                    <path d="M12 5v14"></path>
                                </svg>
                                <span>New Template</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Unified Attio Templates Card -->
                <div class="attio-grid-card">
                    <!-- Inline Filters Bar -->
                    <div class="attio-card-toolbar">
                        <div class="attio-input-wrap">
                            <svg class="attio-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.3-4.3"></path>
                            </svg>
                            <input
                                type="text"
                                v-model="searchQuery"
                                placeholder="@lang('whatsapp_templates::app.index.search-placeholder')"
                                class="attio-input has-icon"
                            />
                        </div>

                        <select
                            v-model="statusFilter"
                            class="attio-select"
                        >
                            <option value="">@lang('whatsapp_templates::app.index.all-statuses')</option>
                            <option value="APPROVED">Approved</option>
                            <option value="PENDING">Pending</option>
                            <option value="REJECTED">Rejected</option>
                        </select>

                        <select
                            v-model="categoryFilter"
                            class="attio-select"
                        >
                            <option value="">@lang('whatsapp_templates::app.index.all-categories')</option>
                            <option value="MARKETING">Marketing</option>
                            <option value="UTILITY">Utility</option>
                            <option value="AUTHENTICATION">Authentication</option>
                        </select>
                    </div>

                    <!-- Templates Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="attio-table-head">
                                <tr>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.name')</th>
                                    <th class="px-3 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.category')</th>
                                    <th class="px-3 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.language')</th>
                                    <th class="px-3 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.status')</th>
                                    <th class="px-3 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.reject-reason')</th>
                                    <th class="px-3 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.header')</th>
                                    <th class="px-3 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.synced-at')</th>
                                    <th class="px-4 py-2.5 font-medium">@lang('whatsapp_templates::app.index.columns.body')</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-if="! templates.length">
                                    <td colspan="8" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                        @lang('whatsapp_templates::app.index.empty')
                                    </td>
                                </tr>

                                <tr v-else-if="! filteredTemplates.length">
                                    <td colspan="8" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                        @lang('whatsapp_templates::app.index.no-matches')
                                    </td>
                                </tr>

                                <tr
                                    v-for="tpl in filteredTemplates"
                                    :key="tpl.id"
                                    class="attio-table-row group cursor-pointer"
                                    @click="openPreviewModal(tpl)"
                                >
                                    <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400">
                                        <div class="truncate" style="max-width: 190px;" :title="tpl.name">
                                            @{{ tpl.name }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                        @{{ titleCase(tpl.category) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                        @{{ tpl.language }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span
                                            class="attio-status-pill"
                                            :class="attioStatusClass(tpl.status)"
                                        >
                                            <span class="attio-status-dot"></span>
                                            <span>@{{ titleCase(tpl.status) }}</span>
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs">
                                        <div
                                            v-if="tpl.rejected_reason"
                                            class="truncate font-medium text-red-600 dark:text-red-400"
                                            style="max-width: 160px;"
                                            :title="formatRejectedReason(tpl.rejected_reason)"
                                        >
                                            @{{ formatRejectedReason(tpl.rejected_reason) }}
                                        </div>
                                        <span
                                            v-else-if="(tpl.status || '').toUpperCase() === 'REJECTED'"
                                            class="text-amber-600 dark:text-amber-400"
                                        >
                                            Sync to view
                                        </span>
                                        <span v-else class="text-gray-400">&mdash;</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                        @{{ titleCase(headerFormat(tpl)) }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-gray-600 dark:text-gray-300">
                                        @{{ formatCompactDate(tpl.synced_at || tpl.updated_at) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">
                                        <div class="truncate" style="max-width: 240px;" :title="tpl.body || ''">
                                            @{{ tpl.body || '—' }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Create & Submit Template Modal (Meta-Aligned 2-Column Builder) -->
                <form @submit.prevent="submitTemplateToMeta">
                    <x-admin::modal ref="createModal" size="large">
                        <x-slot:header>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="attio-modal-title">
                                    @lang('whatsapp_templates::app.index.modal.title')
                                </p>
                            </div>
                        </x-slot>

                        <x-slot:content>
                            <div class="wa-tpl-builder py-1">
                                <!-- Left Column: Scrollable Form -->
                                <div class="wa-tpl-scroll flex flex-col gap-4">
                                    <!-- State 4: Collapsed Applied Banner -->
                                    <div
                                        v-if="aiResult && ! showAiWriter && ! aiSuggestion && ! isGeneratingAi"
                                        class="wa-ai-banner"
                                    >
                                        <div class="flex min-w-0 items-center gap-2">
                                            <svg class="h-4 w-4 shrink-0" style="color: #2563eb;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"></path>
                                            </svg>
                                            <span class="truncate text-xs font-medium text-gray-800">
                                                Draft applied to template
                                            </span>
                                            <span class="truncate rounded bg-white px-1.5 py-0.5 font-mono text-[11px] font-medium text-gray-700" style="border: 1px solid #dbeafe;">
                                                @{{ form.name || aiResult.name }}
                                            </span>
                                        </div>

                                        <button
                                            type="button"
                                            class="shrink-0 rounded px-2 py-1 text-xs font-semibold text-gray-700 hover:bg-white"
                                            @click="showAiWriter = true"
                                        >
                                            Show ⌄
                                        </button>
                                    </div>

                                    <!-- States 1-3: AI Message Box -->
                                    <div v-else class="wa-ai-card">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md" style="background: #eff6ff; color: #2563eb;">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"></path>
                                                    </svg>
                                                </span>
                                                <p class="text-sm font-bold text-gray-900 dark:text-white">
                                                    Message
                                                </p>
                                                <span class="wa-ai-pill">AI</span>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <span
                                                    v-if="aiResult?.provider"
                                                    class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-900 dark:text-gray-300"
                                                >
                                                    @{{ aiResult.provider }}
                                                </span>

                                                <button
                                                    type="button"
                                                    :aria-pressed="inlineSuggestionsEnabled"
                                                    :title="inlineSuggestionsEnabled ? 'Inline AI suggestions ON (click to turn OFF)' : 'Inline AI suggestions OFF (click to turn ON)'"
                                                    class="flex items-center justify-center rounded-md border transition-all"
                                                    style="width: 28px; height: 28px;"
                                                    :style="inlineSuggestionsEnabled
                                                        ? 'background: linear-gradient(135deg, #bae6fd 0%, #dbeafe 100%); border-color: #93c5fd; color: #111827;'
                                                        : 'background: #ffffff; border-color: #e2e8f0; color: #64748b;'"
                                                    @mousedown.prevent="toggleInlineSuggestions"
                                                >
                                                    <svg
                                                        xmlns="http://www.w3.org/2000/svg"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="1.9"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        style="width: 15px; height: 15px;"
                                                    >
                                                        <path d="M6 3l.8 2.2L9 6l-2.2.8L6 9l-.8-2.2L3 6l2.2-.8L6 3z" fill="currentColor" stroke="none" />
                                                        <path d="M16.5 4.5l3 3L10 17l-4 1 1-4 9.5-9.5z" />
                                                        <path d="M14.5 6.5l3 3" />
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    class="rounded px-2 py-1 text-[11.5px] font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                                                    @click="showAiWriter = ! showAiWriter"
                                                >
                                                    @{{ showAiWriter ? 'Hide ⌃' : 'Show ⌄' }}
                                                </button>
                                            </div>
                                        </div>

                                        <div v-show="showAiWriter" class="mt-2.5 flex flex-col gap-2.5">
                                            <!-- User Message Box with Inline Ghost-Text Completion -->
                                            <div class="flex flex-col gap-1">
                                                <div class="wa-ghost-wrap">
                                                    <div
                                                        ref="promptGhostBackdrop"
                                                        class="wa-ghost-layer"
                                                        aria-hidden="true"
                                                    ><span style="color: transparent;">@{{ aiForm.prompt }}</span><span v-if="inlineGhostText" style="color: #9ca3af;">@{{ inlineGhostText }}</span></div>

                                                    <textarea
                                                        ref="promptTextarea"
                                                        v-model="aiForm.prompt"
                                                        placeholder="Describe your template idea (e.g. diwali wish, festive offer, appointment reminder)..."
                                                        class="wa-ghost-textarea rounded-lg border border-gray-200 text-gray-800 transition-all hover:border-gray-300 focus:border-blue-400 dark:border-gray-800 dark:text-gray-200"
                                                        @input="onPromptInput"
                                                        @scroll="syncPromptGhostScroll"
                                                        @click="checkPromptCursorPosition"
                                                        @keyup="checkPromptCursorPosition"
                                                        @blur="clearInlineGhost"
                                                        @keydown="handlePromptKeydown"
                                                    ></textarea>
                                                </div>

                                                <div
                                                    v-if="inlineGhostText || isFetchingAutocomplete"
                                                    class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400"
                                                >
                                                    <span v-if="inlineGhostText">
                                                        Press
                                                        <button
                                                            type="button"
                                                            class="rounded border border-gray-300 bg-white px-1.5 py-0.5 font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                                                            @mousedown.prevent="acceptInlineGhost"
                                                        >
                                                            Tab
                                                        </button>
                                                        to accept suggestion
                                                    </span>
                                                    <span v-else>Suggesting...</span>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-3 gap-2">
                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                                                        @lang('whatsapp_templates::app.index.modal.ai-goal-label')
                                                    </label>
                                                    <select
                                                        v-model="aiForm.goal"
                                                        class="custom-select w-full rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                    >
                                                        <option value="promotional offer or customer discount">Offer / Discount</option>
                                                        <option value="festive greeting or customer appreciation wishes">Customer Wishes</option>
                                                        <option value="product or service information, pricing, and follow-up">Product / Service Info</option>
                                                        <option value="appointment reminder or status update">Appointment / Update</option>
                                                    </select>
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                                                        @lang('whatsapp_templates::app.index.modal.ai-language-label')
                                                    </label>
                                                    <select
                                                        v-model="aiForm.language"
                                                        class="custom-select w-full rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                    >
                                                        <option value="en_US">English (en_US)</option>
                                                        <option value="en">English (en)</option>
                                                        <option value="ta">Tamil (ta)</option>
                                                        <option value="hi">Hindi (hi)</option>
                                                        <option value="ar">Arabic (ar)</option>
                                                        <option value="es">Spanish (es)</option>
                                                    </select>
                                                </div>

                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                                                        @lang('whatsapp_templates::app.index.modal.ai-tone-label')
                                                    </label>
                                                    <select
                                                        v-model="aiForm.tone"
                                                        class="custom-select w-full rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                    >
                                                        <option value="friendly">Friendly</option>
                                                        <option value="professional">Professional</option>
                                                        <option value="short and crisp">Short & Crisp</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <!-- Always-visible Rephrase Chips & Generate CTA (disabled until 5+ chars) -->
                                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        class="wa-ai-chip"
                                                        :disabled="! hasAiPrompt || isGeneratingAi"
                                                        @click="generateWithAi('Make the message shorter and crisper while keeping the placeholders.')"
                                                    >
                                                        Make Shorter
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="wa-ai-chip"
                                                        :disabled="! hasAiPrompt || isGeneratingAi"
                                                        @click="generateWithAi('Rewrite in a polite, professional tone.')"
                                                    >
                                                        More Professional
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="wa-ai-chip"
                                                        :disabled="! hasAiPrompt || isGeneratingAi"
                                                        @click="generateWithAi('Rewrite as a pure transactional UTILITY reminder with zero promotional or discount wording so Meta approves it under UTILITY.')"
                                                    >
                                                        Utility-Safe
                                                    </button>
                                                </div>

                                                <button
                                                    type="button"
                                                    class="wa-ai-btn"
                                                    :disabled="! hasAiPrompt || isGeneratingAi"
                                                    @click="generateWithAi()"
                                                >
                                                    <svg
                                                        v-if="isGeneratingAi"
                                                        class="h-3.5 w-3.5 animate-spin"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        aria-hidden="true"
                                                    >
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                    </svg>
                                                    <svg
                                                        v-else
                                                        class="h-3.5 w-3.5"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="1.9"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        aria-hidden="true"
                                                    >
                                                        <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"></path>
                                                    </svg>
                                                    <span>@{{ isGeneratingAi ? 'Generating...' : 'Generate with AI' }}</span>
                                                </button>
                                            </div>

                                            <p v-if="! hasAiPrompt" class="text-[11px] text-gray-500 dark:text-gray-400">
                                                Enter at least 5 characters above to enable AI drafting &amp; quick refinements.
                                            </p>

                                            <p v-if="aiError" class="text-xs font-medium text-red-600 dark:text-red-400">
                                                @{{ aiError }}
                                            </p>

                                            <!-- State 2: Generating Draft Skeleton -->
                                            <div v-if="isGeneratingAi" class="wa-ai-skeleton-box">
                                                <p class="mb-2.5 text-xs font-medium text-gray-600">
                                                    Generating your draft...
                                                </p>
                                                <div class="flex flex-col gap-2">
                                                    <div class="wa-ai-skeleton-line" style="width: 34%;"></div>
                                                    <div class="wa-ai-skeleton-line" style="width: 96%;"></div>
                                                    <div class="wa-ai-skeleton-line" style="width: 88%;"></div>
                                                    <div class="wa-ai-skeleton-line" style="width: 62%;"></div>
                                                </div>
                                            </div>

                                            <!-- State 3: Pending AI Suggestion Preview Card -->
                                            <div
                                                v-else-if="aiSuggestion"
                                                class="flex flex-col gap-2.5 rounded-lg p-3 text-xs"
                                                style="border: 1px solid #bfdbfe; background: #ffffff;"
                                            >
                                                <div class="flex flex-wrap items-start justify-between gap-2">
                                                    <div class="flex items-start gap-2">
                                                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" style="color: #2563eb;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"></path>
                                                        </svg>
                                                        <div>
                                                            <p class="font-bold text-gray-900 dark:text-white">
                                                                AI Suggestion Ready
                                                            </p>
                                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                                                Review this draft and choose whether to apply it to your template.
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <div class="flex flex-wrap items-center gap-1">
                                                        <span class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[10.5px] font-semibold text-gray-700">
                                                            @{{ aiSuggestion.name }}
                                                        </span>
                                                        <span class="rounded px-1.5 py-0.5 text-[10.5px] font-semibold" style="background: #eff6ff; color: #1d4ed8;">
                                                            @{{ titleCase(aiSuggestion.category) }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="rounded-md border border-gray-200 bg-gray-50 p-2.5 text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200">
                                                    <p v-if="aiSuggestion.header_text" class="mb-1 font-bold text-gray-900 dark:text-white">
                                                        @{{ aiSuggestion.header_text }}
                                                    </p>
                                                    <p class="whitespace-pre-wrap leading-relaxed">@{{ aiSuggestion.body }}</p>
                                                    <p v-if="aiSuggestion.footer_text" class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                                        @{{ aiSuggestion.footer_text }}
                                                    </p>
                                                    <div v-if="aiSuggestion.buttons && aiSuggestion.buttons.length" class="mt-2 flex flex-wrap gap-1">
                                                        <span
                                                            v-for="(btn, bIdx) in aiSuggestion.buttons"
                                                            :key="bIdx"
                                                            class="rounded border border-blue-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-blue-600"
                                                        >
                                                            @{{ buttonPreviewIcon(btn.type) }} @{{ btn.type === 'COPY_CODE' ? 'Copy offer code' : btn.text }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <p v-if="aiSuggestion.category_reason" class="text-[11px] text-gray-600 dark:text-gray-300">
                                                    <strong>Category tip:</strong> @{{ aiSuggestion.category_reason }}
                                                </p>

                                                <div
                                                    v-for="(warn, idx) in (aiSuggestion.warnings || [])"
                                                    :key="'s-warn-' + idx"
                                                    class="rounded bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                                >
                                                    @{{ warn }}
                                                </div>

                                                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                                    <span class="text-[11px] text-gray-500">
                                                        AI drafts can still be rejected by Meta.
                                                    </span>

                                                    <div class="flex items-center gap-2">
                                                        <button
                                                            type="button"
                                                            class="attio-btn-outline"
                                                            style="height: 30px; font-size: 12px;"
                                                            @click="dismissAiSuggestion"
                                                        >
                                                            Discard
                                                        </button>
                                                        <button
                                                            type="button"
                                                            class="attio-btn-primary"
                                                            style="height: 30px; font-size: 12px;"
                                                            @click="applyAiSuggestion"
                                                        >
                                                            ✓ Apply to Template
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Applied AI Tips/Warnings (when user re-opens AI panel) -->
                                            <div
                                                v-else-if="aiResult && (aiResult.category_reason || (aiResult.warnings && aiResult.warnings.length))"
                                                class="flex flex-col gap-1.5 rounded-md border border-blue-200 bg-white p-2.5 text-xs dark:border-gray-800 dark:bg-gray-950"
                                            >
                                                <p v-if="aiResult.category_reason" class="text-gray-700 dark:text-gray-300">
                                                    <strong>Category tip:</strong> @{{ aiResult.category_reason }}
                                                </p>

                                                <div
                                                    v-for="(warn, idx) in (aiResult.warnings || [])"
                                                    :key="idx"
                                                    class="rounded bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                                                >
                                                    @{{ warn }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Template Details (Unboxed with hairline divider) -->
                                    <div class="wa-section-divider flex flex-col gap-2">
                                        <p class="text-sm font-bold text-gray-900 dark:text-white">
                                            Template Details
                                        </p>

                                        <div class="grid grid-cols-3 gap-2.5">
                                            <div>
                                                <div class="mb-1 flex items-center justify-between gap-1">
                                                    <div class="flex items-center gap-1.5">
                                                        <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                            @lang('whatsapp_templates::app.index.modal.name-label')
                                                        </label>
                                                        <span v-if="aiFields.name" class="wa-ai-pill">AI</span>
                                                    </div>
                                                    <span class="text-[11px] text-gray-400">@{{ (form.name || '').length }}/512</span>
                                                </div>
                                                <input
                                                    type="text"
                                                    v-model="form.name"
                                                    maxlength="512"
                                                    required
                                                    placeholder="@lang('whatsapp_templates::app.index.modal.name-placeholder')"
                                                    @input="aiFields.name = false"
                                                    :class="['w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200', aiFields.name ? 'wa-ai-field-tint' : '']"
                                                />
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                    @lang('whatsapp_templates::app.index.modal.language-label')
                                                </label>
                                                <select
                                                    v-model="form.language"
                                                    class="custom-select w-full rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                >
                                                    <option
                                                        v-for="opt in templateLanguageOptions"
                                                        :key="opt.value"
                                                        :value="opt.value"
                                                    >
                                                        @{{ opt.label }}
                                                    </option>
                                                </select>
                                            </div>

                                            <div>
                                                <div class="mb-1 flex items-center gap-1.5">
                                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        @lang('whatsapp_templates::app.index.modal.category-label')
                                                    </label>
                                                    <span v-if="aiFields.category" class="wa-ai-pill">AI</span>
                                                </div>
                                                <select
                                                    v-model="form.category"
                                                    @change="aiFields.category = false"
                                                    :class="['custom-select w-full rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200', aiFields.category ? 'wa-ai-field-tint' : '']"
                                                >
                                                    <option value="MARKETING">Marketing</option>
                                                    <option value="UTILITY">Utility</option>
                                                    <option value="AUTHENTICATION">Authentication</option>
                                                </select>
                                            </div>
                                        </div>
                                        <p class="text-[11px] text-gray-500">
                                            @lang('whatsapp_templates::app.index.modal.name-help')
                                        </p>
                                    </div>

                                    <!-- Content Section (Unboxed with hairline divider) -->
                                    <div class="wa-section-divider flex flex-col gap-3">
                                        <p class="text-sm font-bold text-gray-900 dark:text-white">
                                            @lang('whatsapp_templates::app.index.modal.content-heading')
                                        </p>

                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                    @lang('whatsapp_templates::app.index.modal.variable-type-label')
                                                </label>
                                                <select
                                                    v-model="form.variable_type"
                                                    @change="onVariableTypeChange"
                                                    class="custom-select w-full rounded border border-gray-300 px-2.5 py-1.5 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                >
                                                    <option value="number">Number (&#123;&#123;1&#125;&#125;, &#123;&#123;2&#125;&#125;)</option>
                                                    <option value="name">Name (&#123;&#123;customer_name&#125;&#125;)</option>
                                                </select>
                                            </div>

                                            <div>
                                                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                    @lang('whatsapp_templates::app.index.modal.media-sample-label')
                                                </label>
                                                <select
                                                    v-model="form.header_type"
                                                    @change="onHeaderTypeChange"
                                                    class="custom-select w-full rounded border border-gray-300 px-2.5 py-1.5 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                >
                                                    <option value="NONE">None</option>
                                                    <option value="TEXT">Text</option>
                                                    <option value="IMAGE">Image</option>
                                                    <option value="VIDEO">Video</option>
                                                    <option value="DOCUMENT">Document</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Header: TEXT -->
                                        <div v-if="form.header_type === 'TEXT'" class="flex flex-col gap-2 rounded border border-gray-200 bg-gray-50/70 p-2.5 dark:border-gray-800 dark:bg-gray-950">
                                            <div class="flex items-center justify-between">
                                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                    @lang('whatsapp_templates::app.index.modal.header-label') <span class="font-normal text-gray-400">· Optional</span>
                                                </label>
                                                <span class="text-[11px] text-gray-400">@{{ (form.header_text || '').length }}/60</span>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <input
                                                    type="text"
                                                    v-model="form.header_text"
                                                    maxlength="60"
                                                    placeholder="@lang('whatsapp_templates::app.index.modal.header-placeholder')"
                                                    class="flex-1 rounded border border-gray-300 bg-white px-2.5 py-1.5 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                />
                                                <button
                                                    type="button"
                                                    class="rounded border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                                    :disabled="headerHasVariable"
                                                    @click="insertHeaderVariable"
                                                >
                                                    + Add variable
                                                </button>
                                            </div>

                                            <div v-if="headerHasVariable">
                                                <label class="mb-1 block text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                    @lang('whatsapp_templates::app.index.modal.header-sample-label')
                                                </label>
                                                <input
                                                    type="text"
                                                    v-model="form.header_sample"
                                                    placeholder="e.g. John"
                                                    class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                />
                                            </div>
                                        </div>

                                        <!-- Header: MEDIA (IMAGE / VIDEO / DOCUMENT) -->
                                        <div
                                            v-else-if="['IMAGE', 'VIDEO', 'DOCUMENT'].includes(form.header_type)"
                                            class="flex flex-col gap-2 rounded border border-gray-200 bg-gray-50/70 p-2.5 dark:border-gray-800 dark:bg-gray-950"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <div>
                                                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        Upload @{{ form.header_type.toLowerCase() }} sample for Meta review
                                                    </p>
                                                    <p class="text-[11px] text-gray-500">
                                                        @{{ mediaAcceptHint }}
                                                    </p>
                                                </div>

                                                <label class="cursor-pointer rounded border border-blue-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:bg-gray-900 dark:text-blue-300">
                                                    <span>@{{ isUploadingMedia ? 'Uploading...' : (form.header_media_handle ? 'Replace File' : 'Choose File') }}</span>
                                                    <input
                                                        type="file"
                                                        class="hidden"
                                                        :accept="mediaAcceptAttr"
                                                        :disabled="isUploadingMedia"
                                                        @change="uploadHeaderMediaFile"
                                                    />
                                                </label>
                                            </div>

                                            <div v-if="mediaFileName" class="flex items-center justify-between rounded bg-white px-2.5 py-1.5 text-xs dark:bg-gray-900">
                                                <span class="truncate font-medium text-emerald-700 dark:text-emerald-300">
                                                    ✓ @{{ mediaFileName }}
                                                </span>
                                                <button
                                                    type="button"
                                                    class="text-[11px] text-red-600 hover:underline"
                                                    @click="clearHeaderMedia"
                                                >
                                                    Remove
                                                </button>
                                            </div>

                                            <p v-if="mediaUploadError" class="text-[11px] font-medium text-red-600 dark:text-red-400">
                                                @{{ mediaUploadError }}
                                            </p>
                                        </div>

                                        <!-- Body + Formatting Toolbar -->
                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <div class="flex items-center gap-1.5">
                                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        @lang('whatsapp_templates::app.index.modal.body-label')
                                                    </label>
                                                    <span v-if="aiFields.body" class="wa-ai-pill">AI</span>
                                                </div>
                                                <span class="text-[11px] text-gray-400">@{{ (form.body || '').length }}/1024</span>
                                            </div>

                                            <textarea
                                                ref="bodyTextarea"
                                                v-model="form.body"
                                                required
                                                maxlength="1024"
                                                rows="4"
                                                placeholder="@lang('whatsapp_templates::app.index.modal.body-placeholder')"
                                                @input="aiFields.body = false"
                                                :class="['w-full rounded-t border border-gray-300 px-2.5 py-2 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200', aiFields.body ? 'wa-ai-field-tint' : '']"
                                            ></textarea>

                                            <div class="relative flex flex-wrap items-center justify-between gap-2 rounded-b border border-t-0 border-gray-300 bg-gray-50 px-2 py-1.5 dark:border-gray-800 dark:bg-gray-950">
                                                <div class="flex items-center gap-1">
                                                    <button
                                                        type="button"
                                                        class="inline-flex h-7 w-7 items-center justify-center rounded text-gray-600 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        title="Emoji"
                                                        @click="showEmojiPicker = ! showEmojiPicker"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <circle cx="12" cy="12" r="10"></circle>
                                                            <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                                                            <line x1="9" x2="9.01" y1="9" y2="9"></line>
                                                            <line x1="15" x2="15.01" y1="9" y2="9"></line>
                                                        </svg>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded px-2 py-0.5 text-xs font-bold text-gray-700 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        title="Bold"
                                                        @click="wrapBodySelection('*', '*')"
                                                    >
                                                        B
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded px-2 py-0.5 text-xs italic text-gray-700 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        title="Italic"
                                                        @click="wrapBodySelection('_', '_')"
                                                    >
                                                        I
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded px-2 py-0.5 text-xs line-through text-gray-700 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        title="Strikethrough"
                                                        @click="wrapBodySelection('~', '~')"
                                                    >
                                                        S
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded px-2 py-0.5 font-mono text-xs text-gray-700 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800"
                                                        title="Monospace"
                                                        @click="wrapBodySelection('```', '```')"
                                                    >
                                                        &lt;/&gt;
                                                    </button>
                                                </div>

                                                <button
                                                    type="button"
                                                    class="attio-btn-outline"
                                                    style="height: 26px; padding: 0 9px; font-size: 12px;"
                                                    @click="insertBodyVariable"
                                                >
                                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M5 12h14"></path>
                                                        <path d="M12 5v14"></path>
                                                    </svg>
                                                    <span>Add variable</span>
                                                </button>

                                                <div
                                                    v-if="showEmojiPicker"
                                                    class="absolute bottom-9 left-2 z-20 flex flex-wrap gap-1 rounded border border-gray-200 bg-white p-1.5 shadow-md dark:border-gray-700 dark:bg-gray-900"
                                                >
                                                    <button
                                                        v-for="emoji in quickEmojis"
                                                        :key="emoji"
                                                        type="button"
                                                        class="rounded px-1.5 py-0.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800"
                                                        @click="insertEmoji(emoji)"
                                                    >
                                                        @{{ emoji }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Variable Sample Values -->
                                        <div
                                            v-if="detectedPlaceholders.length"
                                            class="rounded-lg border border-blue-200 bg-blue-50/50 p-2.5 dark:border-blue-900/60 dark:bg-blue-950/20"
                                        >
                                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                                @lang('whatsapp_templates::app.index.modal.samples-label')
                                            </p>
                                            <p class="mb-2 mt-0.5 text-[11px] text-gray-600 dark:text-gray-400">
                                                @lang('whatsapp_templates::app.index.modal.samples-help')
                                            </p>

                                            <div class="grid grid-cols-2 gap-2">
                                                <div
                                                    v-for="item in detectedPlaceholders"
                                                    :key="item.key"
                                                >
                                                    <label class="mb-1 block text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                                                        @{{ item.placeholder }} (@{{ item.label }})
                                                    </label>
                                                    <input
                                                        type="text"
                                                        v-model="bodySamples[item.key]"
                                                        required
                                                        :placeholder="item.defaultSample"
                                                        class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 transition-all hover:border-gray-400 focus:border-blue-500 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200"
                                                    />
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Footer · Optional -->
                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <div class="flex items-center gap-1.5">
                                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        @lang('whatsapp_templates::app.index.modal.footer-label') <span class="font-normal text-gray-400">· Optional</span>
                                                    </label>
                                                    <span v-if="aiFields.footer_text" class="wa-ai-pill">AI</span>
                                                </div>
                                                <span class="text-[11px] text-gray-400">@{{ (form.footer_text || '').length }}/60</span>
                                            </div>
                                            <input
                                                type="text"
                                                v-model="form.footer_text"
                                                maxlength="60"
                                                placeholder="@lang('whatsapp_templates::app.index.modal.footer-placeholder')"
                                                @input="aiFields.footer_text = false"
                                                :class="['w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-sm text-gray-800 transition-all hover:border-gray-400 focus:border-gray-400 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200', aiFields.footer_text ? 'wa-ai-field-tint' : '']"
                                            />
                                        </div>
                                    </div>

                                    <!-- Buttons Section (Unboxed with hairline divider) -->
                                    <div class="wa-section-divider flex flex-col gap-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <div class="flex items-center gap-1.5">
                                                    <p class="text-sm font-bold text-gray-900 dark:text-white">
                                                        @lang('whatsapp_templates::app.index.modal.buttons-heading')
                                                    </p>
                                                    <span v-if="aiFields.buttons" class="wa-ai-pill">AI</span>
                                                </div>
                                                <p class="text-[11px] text-gray-500">
                                                    @lang('whatsapp_templates::app.index.modal.buttons-help')
                                                </p>
                                            </div>

                                            <select
                                                v-model="pendingButtonType"
                                                @change="addButtonFromSelect"
                                                :disabled="form.buttons.length >= 10"
                                                class="custom-select rounded border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
                                            >
                                                <option value="">@lang('whatsapp_templates::app.index.modal.add-button-label')</option>
                                                <option value="QUICK_REPLY">Quick Reply</option>
                                                <option value="URL" :disabled="buttonTypeCount('URL') >= 2">Visit Website (URL)</option>
                                                <option value="PHONE_NUMBER" :disabled="buttonTypeCount('PHONE_NUMBER') >= 1">Call Phone Number</option>
                                                <option value="COPY_CODE" :disabled="buttonTypeCount('COPY_CODE') >= 1">Copy Offer Code</option>
                                            </select>
                                        </div>

                                        <div v-if="form.buttons.length" class="flex flex-col gap-2">
                                            <div
                                                v-for="(btn, idx) in form.buttons"
                                                :key="idx"
                                                class="flex flex-col gap-2 rounded border border-gray-200 bg-gray-50/70 p-2.5 dark:border-gray-800 dark:bg-gray-950"
                                            >
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="rounded bg-white px-2 py-0.5 text-[11px] font-semibold text-gray-700 shadow-xs dark:bg-gray-900 dark:text-gray-300">
                                                        @{{ buttonTypeLabel(btn.type) }}
                                                    </span>

                                                    <button
                                                        type="button"
                                                        class="text-xs font-medium text-red-600 hover:underline"
                                                        @click="removeButton(idx)"
                                                    >
                                                        Remove
                                                    </button>
                                                </div>

                                                <div v-if="btn.type === 'COPY_CODE'" class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                            Button Label
                                                        </label>
                                                        <input
                                                            type="text"
                                                            value="Copy offer code"
                                                            disabled
                                                            class="w-full rounded border border-gray-200 bg-gray-100 px-2.5 py-1 text-xs text-gray-500 dark:border-gray-800 dark:bg-gray-900"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                            Offer Code Sample
                                                        </label>
                                                        <input
                                                            type="text"
                                                            v-model="btn.example"
                                                            maxlength="15"
                                                            required
                                                            placeholder="e.g. SAVE20"
                                                            class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                        />
                                                    </div>
                                                </div>

                                                <div v-else class="flex flex-col gap-2">
                                                    <div>
                                                        <div class="mb-1 flex items-center justify-between">
                                                            <label class="text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                                Button Text
                                                            </label>
                                                            <span class="text-[11px] text-gray-400">@{{ (btn.text || '').length }}/25</span>
                                                        </div>
                                                        <input
                                                            type="text"
                                                            v-model="btn.text"
                                                            maxlength="25"
                                                            required
                                                            placeholder="e.g. Book Now / Confirm"
                                                            class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                        />
                                                    </div>

                                                    <div v-if="btn.type === 'URL'" class="flex flex-col gap-1.5">
                                                        <div>
                                                            <label class="mb-1 block text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                                Website URL (use &#123;&#123;1&#125;&#125; at end for dynamic link)
                                                            </label>
                                                            <input
                                                                type="url"
                                                                v-model="btn.url"
                                                                required
                                                                placeholder="https://example.com/offer"
                                                                class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                            />
                                                        </div>
                                                        <div v-if="hasDynamicUrlVar(btn.url)">
                                                            <label class="mb-1 block text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                                Sample Full URL (Required by Meta)
                                                            </label>
                                                            <input
                                                                type="url"
                                                                v-model="btn.example"
                                                                required
                                                                placeholder="https://example.com/offer/sample123"
                                                                class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                            />
                                                        </div>
                                                    </div>

                                                    <div v-if="btn.type === 'PHONE_NUMBER'">
                                                        <label class="mb-1 block text-[11px] font-semibold text-gray-600 dark:text-gray-400">
                                                            Phone Number (with country code)
                                                        </label>
                                                        <input
                                                            type="text"
                                                            v-model="btn.phone_number"
                                                            required
                                                            placeholder="+919876543210"
                                                            class="w-full rounded border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200"
                                                        />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <p
                                        v-if="formError"
                                        class="text-xs font-medium text-red-600 dark:text-red-400"
                                    >
                                        @{{ formError }}
                                    </p>
                                </div>

                                <!-- Right Column: Sticky Live WhatsApp Preview -->
                                <div class="wa-tpl-preview-sticky rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-950">
                                    <p class="mb-2 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        WhatsApp Preview
                                    </p>

                                    <div class="wa-phone-bg rounded-lg p-3">
                                        <div class="overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-900">
                                            <!-- Media Header Preview -->
                                            <div
                                                v-if="['IMAGE', 'VIDEO', 'DOCUMENT'].includes(form.header_type)"
                                                class="flex items-center justify-center bg-gray-200 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                                style="height: 110px;"
                                            >
                                                <img
                                                    v-if="form.header_type === 'IMAGE' && mediaPreviewUrl"
                                                    :src="mediaPreviewUrl"
                                                    alt="Header preview"
                                                    class="h-full w-full object-cover"
                                                />
                                                <span v-else>
                                                    [@{{ form.header_type }}@{{ mediaFileName ? ': ' + mediaFileName : ' SAMPLE' }}]
                                                </span>
                                            </div>

                                            <!-- Text Content -->
                                            <div class="p-3 text-xs text-gray-800 dark:text-gray-200">
                                                <p
                                                    v-if="form.header_type === 'TEXT' && livePreviewHeader"
                                                    class="mb-1.5 text-sm font-bold text-gray-900 dark:text-white"
                                                >
                                                    @{{ livePreviewHeader }}
                                                </p>

                                                <div
                                                    class="whitespace-pre-wrap leading-relaxed"
                                                    v-html="livePreviewBodyHtml"
                                                ></div>

                                                <p
                                                    v-if="form.footer_text"
                                                    class="mt-2 text-[11px] text-gray-500 dark:text-gray-400"
                                                >
                                                    @{{ form.footer_text }}
                                                </p>

                                                <p class="mt-1.5 text-right text-[10px] text-gray-400">
                                                    12:00 PM
                                                </p>
                                            </div>

                                            <!-- Buttons Preview -->
                                            <div
                                                v-if="form.buttons.length"
                                                class="divide-y divide-gray-200 border-t border-gray-200 dark:divide-gray-800 dark:border-gray-800"
                                            >
                                                <div
                                                    v-for="(btn, idx) in form.buttons"
                                                    :key="idx"
                                                    class="px-3 py-2 text-center text-xs font-semibold text-blue-600 dark:text-blue-400"
                                                >
                                                    @{{ buttonPreviewIcon(btn.type) }} @{{ btn.type === 'COPY_CODE' ? 'Copy offer code' : (btn.text || buttonTypeLabel(btn.type)) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </x-slot>

                        <x-slot:footer>
                            <div class="flex w-full items-center justify-between gap-2">
                                <button
                                    type="button"
                                    class="attio-btn-outline"
                                    :style="hasCreateContent ? 'color: #dc2626;' : 'opacity: 0.45; cursor: not-allowed;'"
                                    :disabled="! hasCreateContent || isSubmitting || isGeneratingAi"
                                    @click="resetCreateForm"
                                >
                                    Clear
                                </button>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        class="attio-btn-outline"
                                        @click="closeCreateModal"
                                    >
                                        @lang('whatsapp_templates::app.index.modal.cancel-btn')
                                    </button>

                                    <button
                                        type="submit"
                                        class="attio-btn-primary"
                                        :disabled="isSubmitDisabled"
                                    >
                                        <svg
                                            v-if="isSubmitting"
                                            class="h-3.5 w-3.5 animate-spin"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        <span>@lang('whatsapp_templates::app.index.modal.submit-btn')</span>
                                    </button>
                                </div>
                            </div>
                        </x-slot>
                    </x-admin::modal>
                </form>

                <!-- Preview Template Modal -->
                <x-admin::modal ref="previewModal" size="medium">
                    <x-slot:header>
                        <p class="attio-modal-title">
                            @{{ previewTemplate?.name || "@lang('whatsapp_templates::app.index.preview-modal.title')" }}
                        </p>
                    </x-slot>

                    <x-slot:content>
                        <div
                            v-if="previewTemplate"
                            class="wa-tpl-scroll flex flex-col gap-3 py-1 text-sm"
                        >
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span
                                    class="attio-status-pill"
                                    :class="attioStatusClass(previewTemplate.status)"
                                >
                                    <span class="attio-status-dot"></span>
                                    <span>@{{ titleCase(previewTemplate.status) }}</span>
                                </span>
                                <span class="attio-count-pill">
                                    @{{ titleCase(previewTemplate.category) }}
                                </span>
                                <span class="attio-count-pill">
                                    @{{ previewTemplate.language }}
                                </span>
                                <span class="attio-count-pill">
                                    Header: @{{ titleCase(headerFormat(previewTemplate)) }}
                                </span>
                            </div>

                            <div
                                v-if="(previewTemplate.status || '').toUpperCase() === 'REJECTED'"
                                class="rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300"
                            >
                                <p class="font-semibold">
                                    @lang('whatsapp_templates::app.index.preview-modal.reject-reason-label'):
                                </p>
                                <p v-if="previewTemplate.rejected_reason" class="mt-0.5">
                                    @{{ formatRejectedReason(previewTemplate.rejected_reason) }}
                                </p>
                                <p v-else class="mt-0.5">
                                    @lang('whatsapp_templates::app.index.preview-modal.reject-reason-missing')
                                </p>
                            </div>

                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5 text-gray-800 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200">
                                <p
                                    v-if="previewHeaderComponent?.format === 'TEXT' && previewHeaderComponent?.text"
                                    class="mb-2 font-bold text-gray-900 dark:text-white"
                                >
                                    @{{ previewHeaderComponent.text }}
                                </p>
                                <p
                                    v-else-if="previewHeaderComponent?.format && previewHeaderComponent.format !== 'NONE'"
                                    class="mb-2 inline-block rounded bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                >
                                    [@{{ previewHeaderComponent.format }} HEADER]
                                </p>

                                <div class="whitespace-pre-wrap">
                                    @{{ previewTemplate.body || '-' }}
                                </div>

                                <p
                                    v-if="previewFooterComponent?.text"
                                    class="mt-2.5 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    @{{ previewFooterComponent.text }}
                                </p>

                                <div
                                    v-if="previewButtonsList.length"
                                    class="mt-3 flex flex-wrap gap-1.5 border-t border-gray-200 pt-2.5 dark:border-gray-800"
                                >
                                    <span
                                        v-for="(btn, idx) in previewButtonsList"
                                        :key="idx"
                                        class="rounded border border-blue-200 bg-white px-2.5 py-1 text-xs font-semibold text-blue-600 dark:border-blue-900 dark:bg-gray-900 dark:text-blue-400"
                                    >
                                        @{{ buttonPreviewIcon(btn.type) }} @{{ btn.type === 'COPY_CODE' ? 'Copy offer code' : btn.text }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </x-slot>

                    <x-slot:footer>
                        <button
                            type="button"
                            class="attio-btn-outline"
                            @click="$refs.previewModal.close()"
                        >
                            @lang('whatsapp_templates::app.index.preview-modal.close-btn')
                        </button>
                    </x-slot>
                </x-admin::modal>
            </div>
        </script>

        <script type="module">
            app.component('v-whatsapp-templates', {
                template: '#v-whatsapp-templates-template',

                props: {
                    initialTemplates: {
                        type: Array,
                        default: () => [],
                    },
                },

                data() {
                    const initialSearch = typeof window !== 'undefined'
                        ? (new URLSearchParams(window.location.search).get('search') || '')
                        : '';

                    return {
                        templates: this.initialTemplates,
                        searchQuery: initialSearch,
                        statusFilter: '',
                        categoryFilter: '',
                        showAiWriter: true,
                        showEmojiPicker: false,
                        inlineSuggestionsEnabled: false,
                        inlineGhostText: '',
                        isFetchingAutocomplete: false,
                        autocompleteTimer: null,
                        autocompleteReqId: 0,
                        lastPromptValue: '',
                        isSubmitting: false,
                        isSyncing: false,
                        isGeneratingAi: false,
                        isUploadingMedia: false,
                        formError: '',
                        aiError: '',
                        mediaUploadError: '',
                        mediaFileName: '',
                        mediaPreviewUrl: '',
                        pendingButtonType: '',
                        aiSuggestion: null,
                        aiResult: null,
                        aiFields: {
                            name: false,
                            category: false,
                            header_text: false,
                            body: false,
                            footer_text: false,
                            buttons: false,
                        },
                        previewTemplate: null,
                        quickEmojis: ['😊', '👋', '🎉', '✅', '📅', '✨', '📞', '🎁'],
                        aiForm: {
                            prompt: '',
                            goal: 'promotional offer or customer discount',
                            language: 'en_US',
                            tone: 'friendly',
                        },
                        form: {
                            name: '',
                            language: 'en_US',
                            category: 'MARKETING',
                            variable_type: 'number',
                            header_type: 'NONE',
                            header_text: '',
                            header_sample: '',
                            header_media_handle: '',
                            body: '',
                            footer_text: '',
                            buttons: [],
                        },
                        bodySamples: {},
                    };
                },

                watch: {
                    'form.body'() {
                        this.syncBodySamplesFromText();
                    },
                },

                computed: {
                    hasAiPrompt() {
                        return (this.aiForm.prompt || '').trim().length >= 5;
                    },

                    hasCreateContent() {
                        return Boolean(
                            (this.form.name || '').trim()
                            || (this.form.header_text || '').trim()
                            || (this.form.header_sample || '').trim()
                            || this.form.header_media_handle
                            || (this.form.body || '').trim()
                            || (this.form.footer_text || '').trim()
                            || this.form.buttons.length
                            || (this.aiForm.prompt || '').trim()
                            || this.aiSuggestion
                            || this.aiResult
                        );
                    },

                    templateLanguageOptions() {
                        const base = [
                            { value: 'en_US', label: 'en_US' },
                            { value: 'en', label: 'en' },
                            { value: 'en_GB', label: 'en_GB' },
                            { value: 'ta', label: 'ta (Tamil)' },
                            { value: 'hi', label: 'hi (Hindi)' },
                            { value: 'ar', label: 'ar (Arabic)' },
                            { value: 'es', label: 'es (Spanish)' },
                        ];

                        const current = (this.form.language || '').trim();
                        if (current && ! base.some(opt => opt.value === current)) {
                            base.unshift({ value: current, label: current });
                        }

                        return base;
                    },

                    isSubmitDisabled() {
                        if (this.isSubmitting || this.isUploadingMedia) {
                            return true;
                        }

                        if (! (this.form.name || '').trim() || ! (this.form.body || '').trim()) {
                            return true;
                        }

                        if (['IMAGE', 'VIDEO', 'DOCUMENT'].includes(this.form.header_type) && ! this.form.header_media_handle) {
                            return true;
                        }

                        return false;
                    },

                    filteredTemplates() {
                        const q = this.searchQuery.trim().toLowerCase();

                        return this.templates.filter(tpl => {
                            if (this.statusFilter && (tpl.status || '').toUpperCase() !== this.statusFilter) {
                                return false;
                            }

                            if (this.categoryFilter && (tpl.category || '').toUpperCase() !== this.categoryFilter) {
                                return false;
                            }

                            if (q) {
                                const name = (tpl.name || '').toLowerCase();
                                const body = (tpl.body || '').toLowerCase();

                                if (! name.includes(q) && ! body.includes(q)) {
                                    return false;
                                }
                            }

                            return true;
                        });
                    },

                    detectedPlaceholders() {
                        const text = this.form.body || '';
                        const vars = Array.isArray(this.aiResult?.variables) ? this.aiResult.variables : [];
                        const open = '{' + '{';
                        const close = '}' + '}';

                        if (this.form.variable_type === 'name') {
                            const matches = [...text.matchAll(/\{\{([a-z][a-z0-9_]*)\}\}/g)];
                            const names = [...new Set(matches.map(m => m[1]))];

                            return names.map((name, pos) => {
                                const placeholder = open + name + close;
                                const match = vars.find(v => (v?.placeholder || '').trim() === placeholder);

                                return {
                                    key: name,
                                    placeholder,
                                    label: match?.label || name.replace(/_/g, ' '),
                                    defaultSample: match?.sample || (pos === 0 ? 'John' : `Sample ${pos + 1}`),
                                };
                            });
                        }

                        const matches = [...text.matchAll(/\{\{(\d+)\}\}/g)];
                        const indices = [...new Set(matches.map(m => parseInt(m[1], 10)).filter(n => n > 0))]
                            .sort((a, b) => a - b);

                        return indices.map(index => {
                            const placeholder = open + index + close;
                            const match = vars.find(v => (v?.placeholder || '').trim() === placeholder);

                            return {
                                key: String(index),
                                placeholder,
                                label: match?.label || `Variable ${index}`,
                                defaultSample: match?.sample || (index === 1 ? 'John' : `Sample ${index}`),
                            };
                        });
                    },

                    headerHasVariable() {
                        const text = this.form.header_text || '';

                        return this.form.variable_type === 'name'
                            ? /\{\{[a-z][a-z0-9_]*\}\}/.test(text)
                            : /\{\{\d+\}\}/.test(text);
                    },

                    mediaAcceptAttr() {
                        return {
                            IMAGE: 'image/jpeg,image/png',
                            VIDEO: 'video/mp4,video/3gpp',
                            DOCUMENT: 'application/pdf',
                        }[this.form.header_type] || '';
                    },

                    mediaAcceptHint() {
                        return {
                            IMAGE: 'JPEG or PNG image (max 5 MB recommended)',
                            VIDEO: 'MP4 or 3GP video (max 16 MB recommended)',
                            DOCUMENT: 'PDF document',
                        }[this.form.header_type] || '';
                    },

                    livePreviewHeader() {
                        let text = (this.form.header_text || '').trim();
                        if (! text) {
                            return '';
                        }

                        const sample = (this.form.header_sample || '').trim() || 'John';

                        return text.replace(/\{\{[a-z0-9_]+\}\}/gi, sample);
                    },

                    livePreviewBodyHtml() {
                        let text = (this.form.body || '').trim();
                        if (! text) {
                            return '<span class="text-gray-400">Your message body preview appears here...</span>';
                        }

                        this.detectedPlaceholders.forEach(item => {
                            const sample = (this.bodySamples[item.key] ?? item.defaultSample ?? '').toString().trim();
                            if (sample) {
                                text = text.split(item.placeholder).join(sample);
                            }
                        });

                        const escaped = text
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;');

                        return escaped
                            .replace(/```([^`]+)```/g, '<code class="rounded bg-gray-100 px-1 font-mono text-[11px]">$1</code>')
                            .replace(/\*([^*]+)\*/g, '<strong>$1</strong>')
                            .replace(/_([^_]+)_/g, '<em>$1</em>')
                            .replace(/~([^~]+)~/g, '<s>$1</s>');
                    },

                    previewHeaderComponent() {
                        const comps = Array.isArray(this.previewTemplate?.components) ? this.previewTemplate.components : [];

                        return comps.find(c => (c?.type || '').toUpperCase() === 'HEADER') || null;
                    },

                    previewFooterComponent() {
                        const comps = Array.isArray(this.previewTemplate?.components) ? this.previewTemplate.components : [];

                        return comps.find(c => (c?.type || '').toUpperCase() === 'FOOTER') || null;
                    },

                    previewButtonsList() {
                        const comps = Array.isArray(this.previewTemplate?.components) ? this.previewTemplate.components : [];
                        const btnComp = comps.find(c => (c?.type || '').toUpperCase() === 'BUTTONS');

                        return Array.isArray(btnComp?.buttons) ? btnComp.buttons : [];
                    },
                },

                methods: {
                    statusClass(status) {
                        const upper = (status || '').toUpperCase();

                        if (upper === 'APPROVED') {
                            return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300';
                        }

                        if (upper === 'REJECTED') {
                            return 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300';
                        }

                        return 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300';
                    },

                    attioStatusClass(status) {
                        const upper = (status || '').toUpperCase();

                        if (upper === 'APPROVED') {
                            return 'is-approved';
                        }

                        if (upper === 'REJECTED') {
                            return 'is-rejected';
                        }

                        return 'is-pending';
                    },

                    titleCase(value) {
                        const str = String(value || '').trim();
                        if (! str) {
                            return '—';
                        }

                        return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
                    },

                    formatCompactDate(value) {
                        if (! value) {
                            return '—';
                        }

                        const parsed = new Date(value);
                        if (Number.isNaN(parsed.getTime())) {
                            return value;
                        }

                        const pad = (n) => String(n).padStart(2, '0');

                        return `${parsed.getFullYear()}-${pad(parsed.getMonth() + 1)}-${pad(parsed.getDate())} ${pad(parsed.getHours())}:${pad(parsed.getMinutes())}`;
                    },

                    headerFormat(tpl) {
                        const comps = Array.isArray(tpl?.components) ? tpl.components : [];
                        const header = comps.find(c => (c.type || '').toUpperCase() === 'HEADER');

                        return header?.format ? header.format.toUpperCase() : 'NONE';
                    },

                    formatDate(value) {
                        if (! value) {
                            return '-';
                        }

                        const parsed = new Date(value);

                        if (Number.isNaN(parsed.getTime())) {
                            return value;
                        }

                        return parsed.toLocaleString();
                    },

                    formatRejectedReason(reason) {
                        const raw = (reason || '').toString().trim();

                        if (! raw || raw.toUpperCase() === 'NONE') {
                            return '-';
                        }

                        const map = {
                            ABUSIVE_CONTENT: 'Abusive Content',
                            INCORRECT_CATEGORY: 'Incorrect Category',
                            INVALID_FORMAT: 'Invalid Format / Missing Variable Sample',
                            PROMOTIONAL: 'Promotional Content in Non-Marketing Template',
                            SCAM: 'Scam or Misleading Content',
                            TAG_CONTENT_MISMATCH: 'Category & Content Mismatch',
                        };

                        const upper = raw.toUpperCase();

                        if (map[upper]) {
                            return `${map[upper]} (${upper})`;
                        }

                        if (/^[A-Z0-9_]+$/.test(raw)) {
                            const readable = raw
                                .toLowerCase()
                                .split('_')
                                .map(w => w.charAt(0).toUpperCase() + w.slice(1))
                                .join(' ');

                            return `${readable} (${raw})`;
                        }

                        return raw;
                    },

                    buttonTypeLabel(type) {
                        return {
                            QUICK_REPLY: 'Quick Reply',
                            URL: 'Visit Website',
                            PHONE_NUMBER: 'Call Phone',
                            COPY_CODE: 'Copy Offer Code',
                        }[type] || type;
                    },

                    buttonPreviewIcon(type) {
                        return {
                            QUICK_REPLY: '↩',
                            URL: '↗',
                            PHONE_NUMBER: '📞',
                            COPY_CODE: '📋',
                        }[(type || '').toUpperCase()] || '•';
                    },

                    buttonTypeCount(type) {
                        return this.form.buttons.filter(b => b.type === type).length;
                    },

                    hasDynamicUrlVar(url) {
                        return /\{\{[^}]+\}\}/.test((url || '').toString());
                    },

                    addButtonFromSelect() {
                        const type = this.pendingButtonType;
                        this.pendingButtonType = '';

                        if (! type || this.form.buttons.length >= 10) {
                            return;
                        }

                        const entry = {
                            type,
                            text: type === 'COPY_CODE' ? 'Copy offer code' : '',
                            url: '',
                            phone_number: '',
                            example: type === 'COPY_CODE' ? 'SAVE10' : '',
                        };

                        this.form.buttons.push(entry);
                        this.aiFields.buttons = false;
                    },

                    removeButton(index) {
                        this.form.buttons.splice(index, 1);
                        this.aiFields.buttons = false;
                    },

                    onVariableTypeChange() {
                        this.bodySamples = {};
                        this.syncBodySamplesFromText();
                    },

                    onHeaderTypeChange() {
                        if (this.form.header_type !== 'TEXT') {
                            this.form.header_text = '';
                            this.form.header_sample = '';
                        }

                        if (! ['IMAGE', 'VIDEO', 'DOCUMENT'].includes(this.form.header_type)) {
                            this.clearHeaderMedia();
                        }
                    },

                    insertHeaderVariable() {
                        if (this.headerHasVariable) {
                            return;
                        }

                        const open = '{' + '{';
                        const close = '}' + '}';
                        const token = this.form.variable_type === 'name'
                            ? open + 'customer_name' + close
                            : open + '1' + close;

                        const current = (this.form.header_text || '').trim();
                        const next = current ? `${current} ${token}` : token;

                        if (next.length <= 60) {
                            this.form.header_text = next;
                            if (! this.form.header_sample) {
                                this.form.header_sample = 'John';
                            }
                        }
                    },

                    insertBodyVariable() {
                        const open = '{' + '{';
                        const close = '}' + '}';
                        let token = '';

                        if (this.form.variable_type === 'name') {
                            const existing = this.detectedPlaceholders.map(p => p.key);
                            let name = existing.includes('customer_name') ? `detail_${existing.length + 1}` : 'customer_name';
                            token = open + name + close;
                        } else {
                            const maxIdx = this.detectedPlaceholders.reduce((max, item) => Math.max(max, parseInt(item.key, 10) || 0), 0);
                            token = open + (maxIdx + 1) + close;
                        }

                        this.insertAtBodyCursor(token);
                    },

                    insertEmoji(emoji) {
                        this.showEmojiPicker = false;
                        this.insertAtBodyCursor(emoji);
                    },

                    insertAtBodyCursor(snippet) {
                        this.aiFields.body = false;
                        const el = this.$refs.bodyTextarea;
                        const text = this.form.body || '';

                        if (! el || typeof el.selectionStart !== 'number') {
                            this.form.body = text + snippet;

                            return;
                        }

                        const start = el.selectionStart;
                        const end = el.selectionEnd;
                        this.form.body = text.slice(0, start) + snippet + text.slice(end);

                        this.$nextTick(() => {
                            el.focus();
                            el.setSelectionRange(start + snippet.length, start + snippet.length);
                        });
                    },

                    wrapBodySelection(prefix, suffix) {
                        this.aiFields.body = false;
                        const el = this.$refs.bodyTextarea;
                        const text = this.form.body || '';

                        if (! el || typeof el.selectionStart !== 'number') {
                            return;
                        }

                        const start = el.selectionStart;
                        const end = el.selectionEnd;
                        const selected = text.slice(start, end) || 'text';
                        const replacement = `${prefix}${selected}${suffix}`;

                        this.form.body = text.slice(0, start) + replacement + text.slice(end);

                        this.$nextTick(() => {
                            el.focus();
                            el.setSelectionRange(start + prefix.length, start + prefix.length + selected.length);
                        });
                    },

                    uploadHeaderMediaFile(event) {
                        const file = event?.target?.files?.[0];
                        if (! file) {
                            return;
                        }

                        this.isUploadingMedia = true;
                        this.mediaUploadError = '';

                        if (this.mediaPreviewUrl) {
                            URL.revokeObjectURL(this.mediaPreviewUrl);
                            this.mediaPreviewUrl = '';
                        }

                        if (this.form.header_type === 'IMAGE') {
                            this.mediaPreviewUrl = URL.createObjectURL(file);
                        }

                        const payload = new FormData();
                        payload.append('media_type', this.form.header_type);
                        payload.append('file', file);

                        this.$axios.post("{{ route('admin.whatsapp_templates.upload_header_media') }}", payload, {
                            headers: { 'Content-Type': 'multipart/form-data' },
                        }).then(response => {
                            this.isUploadingMedia = false;
                            this.form.header_media_handle = response.data?.handle || '';
                            this.mediaFileName = response.data?.filename || file.name;
                        }).catch(error => {
                            this.isUploadingMedia = false;
                            this.form.header_media_handle = '';
                            this.mediaFileName = '';
                            this.mediaUploadError = error?.response?.data?.message || 'Failed to upload sample media.';

                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: this.mediaUploadError,
                            });
                        }).finally(() => {
                            if (event?.target) {
                                event.target.value = '';
                            }
                        });
                    },

                    clearHeaderMedia() {
                        if (this.mediaPreviewUrl) {
                            URL.revokeObjectURL(this.mediaPreviewUrl);
                        }
                        this.form.header_media_handle = '';
                        this.mediaFileName = '';
                        this.mediaPreviewUrl = '';
                        this.mediaUploadError = '';
                    },

                    syncBodySamplesFromText() {
                        const next = { ...this.bodySamples };

                        this.detectedPlaceholders.forEach(item => {
                            if (! (next[item.key] || '').toString().trim()) {
                                next[item.key] = item.defaultSample;
                            }
                        });

                        this.bodySamples = next;
                    },

                    syncPromptGhostScroll() {
                        const el = this.$refs.promptTextarea;
                        const backdrop = this.$refs.promptGhostBackdrop;
                        if (el && backdrop) {
                            backdrop.scrollTop = el.scrollTop;
                        }
                    },

                    isPromptCursorAtEnd() {
                        const el = this.$refs.promptTextarea;
                        if (! el) {
                            return true;
                        }

                        return el.selectionStart === el.value.length && el.selectionEnd === el.value.length;
                    },

                    checkPromptCursorPosition() {
                        if (! this.isPromptCursorAtEnd()) {
                            this.inlineGhostText = '';
                        }
                    },

                    clearInlineGhost() {
                        if (this.autocompleteTimer) {
                            clearTimeout(this.autocompleteTimer);
                            this.autocompleteTimer = null;
                        }
                        this.autocompleteReqId++;
                        this.isFetchingAutocomplete = false;
                        this.inlineGhostText = '';
                    },

                    findLocalInlineContinuation(rawText) {
                        const raw = (rawText || '').toString();
                        const trimmed = raw.trimStart();

                        if (trimmed.length < 5) {
                            return '';
                        }

                        const placeholderPattern = new RegExp('[{][{][^}]+[}][}]', 'g');
                        const basePhrases = [
                            'I would like to share a special limited-time promotional offer and discount with our valued customers this week.',
                            'I would like to share exclusive seasonal offers, savings, and priority booking options with you.',
                            'I would like to share complete product and service details, pricing, and availability for your enquiry.',
                            'I would like to wish you a very happy festive season and thank you for choosing us.',
                            'I need to announce a limited-time offer with special customer benefits and quick support.',
                            'I need to update customers about our newly launched offerings, features, and booking availability.',
                            'Thank you for your recent enquiry. Please let us know a convenient time for a call or demo.',
                            'Wishing you and your family a very happy and prosperous festive season!',
                            'Your request has been confirmed and our team will reach out to you shortly with the next steps.',
                            'This is a friendly follow-up reminder regarding your upcoming appointment with our team.',
                        ];

                        const templateBodies = (this.templates || [])
                            .map(t => (t?.body || '').replace(placeholderPattern, 'customer').replace(/\s+/g, ' ').trim())
                            .filter(Boolean);

                        const corpusList = [...basePhrases, ...templateBodies];

                        // Match longest trailing window (from 4 words down to 2 words)
                        const endsWithSpace = /\s$/.test(raw);
                        const words = raw.trim().split(/\s+/);
                        const candidates = [];

                        for (let count = Math.min(4, words.length); count >= 1; count--) {
                            const phrase = words.slice(-count).join(' ') + (endsWithSpace ? ' ' : '');
                            const minLen = count === 1 ? 4 : 5;
                            if (phrase.trim().length >= minLen) {
                                candidates.push(phrase.toLowerCase());
                            }
                        }

                        for (const needle of candidates) {
                            for (const corpus of corpusList) {
                                const lowerCorpus = corpus.toLowerCase();
                                const idx = lowerCorpus.indexOf(needle);

                                if (idx === -1) {
                                    continue;
                                }

                                if (idx > 0 && ! /\s/.test(lowerCorpus[idx - 1])) {
                                    continue;
                                }

                                const rest = corpus.slice(idx + needle.length);
                                if (! rest.trim()) {
                                    continue;
                                }

                                // If user didn't end with space and next char is a letter completing the word, keep it;
                                // if next char is already a space, return directly; otherwise prepend space if word boundary
                                let snippet = rest.split(/(?<=[.!?])\s+/)[0] || rest;
                                const snippetWords = snippet.trimStart().split(/\s+/).slice(0, 8);
                                const joined = snippetWords.join(' ');

                                if (! joined) {
                                    continue;
                                }

                                if (endsWithSpace || /^[a-zA-Z0-9]/.test(rest) && ! /\s$/.test(raw) && ! /^[.,!?;:]/.test(rest)) {
                                    return endsWithSpace ? joined : (rest.startsWith(' ') ? ' ' + joined : joined);
                                }

                                return rest.startsWith(' ') ? ' ' + joined : joined;
                            }
                        }

                        return '';
                    },

                    toggleInlineSuggestions() {
                        this.inlineSuggestionsEnabled = ! this.inlineSuggestionsEnabled;

                        if (! this.inlineSuggestionsEnabled) {
                            this.clearInlineGhost();

                            return;
                        }

                        const current = this.aiForm.prompt || '';
                        if (current.trim().length < 5) {
                            return;
                        }

                        this.$nextTick(() => {
                            const el = this.$refs.promptTextarea;
                            if (el) {
                                el.focus();
                                el.setSelectionRange(current.length, current.length);
                            }

                            const localMatch = this.findLocalInlineContinuation(current);
                            if (localMatch) {
                                this.isFetchingAutocomplete = false;
                                this.inlineGhostText = localMatch;
                                this.$nextTick(() => this.syncPromptGhostScroll());

                                return;
                            }

                            const reqId = ++this.autocompleteReqId;
                            this.fetchInlineAutocomplete(current, reqId);
                        });
                    },

                    onPromptInput() {
                        const current = this.aiForm.prompt || '';
                        const prev = this.lastPromptValue || '';
                        this.lastPromptValue = current;

                        if (this.autocompleteTimer) {
                            clearTimeout(this.autocompleteTimer);
                            this.autocompleteTimer = null;
                        }

                        if (! this.inlineSuggestionsEnabled || ! current.trim() || current.trim().length < 5 || ! this.isPromptCursorAtEnd()) {
                            this.inlineGhostText = '';
                            this.isFetchingAutocomplete = false;

                            return;
                        }

                        // 1. Keep matching existing ghost text if user typed into it
                        if (prev && current.startsWith(prev) && this.inlineGhostText) {
                            const typedDelta = current.slice(prev.length);
                            if (typedDelta && this.inlineGhostText.toLowerCase().startsWith(typedDelta.toLowerCase())) {
                                this.inlineGhostText = this.inlineGhostText.slice(typedDelta.length);
                                if (this.inlineGhostText) {
                                    this.$nextTick(() => this.syncPromptGhostScroll());

                                    return;
                                }
                            } else {
                                this.inlineGhostText = '';
                            }
                        } else {
                            this.inlineGhostText = '';
                        }

                        // 2. Instant 0 ms local phrase / template prediction
                        const localMatch = this.findLocalInlineContinuation(current);
                        if (localMatch) {
                            this.isFetchingAutocomplete = false;
                            this.inlineGhostText = localMatch;
                            this.$nextTick(() => this.syncPromptGhostScroll());

                            return;
                        }

                        // 3. Fast Groq-first AI completion after brief 250ms pause
                        const reqId = ++this.autocompleteReqId;
                        this.autocompleteTimer = setTimeout(() => {
                            this.fetchInlineAutocomplete(current, reqId);
                        }, 250);
                    },

                    fetchInlineAutocomplete(text, reqId) {
                        if (! this.inlineSuggestionsEnabled || (this.aiForm.prompt || '') !== text || ! this.isPromptCursorAtEnd()) {
                            return;
                        }

                        this.isFetchingAutocomplete = true;

                        this.$axios.post("{{ route('admin.whatsapp_templates.ai_autocomplete') }}", {
                            text,
                            goal: this.aiForm.goal,
                            language: this.aiForm.language,
                            tone: this.aiForm.tone,
                        }).then(response => {
                            if (reqId !== this.autocompleteReqId || (this.aiForm.prompt || '') !== text || ! this.isPromptCursorAtEnd()) {
                                return;
                            }

                            this.isFetchingAutocomplete = false;
                            this.inlineGhostText = (response.data?.continuation || '').toString();
                            this.$nextTick(() => this.syncPromptGhostScroll());
                        }).catch(() => {
                            if (reqId === this.autocompleteReqId) {
                                this.isFetchingAutocomplete = false;
                                this.inlineGhostText = '';
                            }
                        });
                    },

                    handlePromptKeydown(event) {
                        if (event.key === 'Tab' && this.inlineGhostText) {
                            event.preventDefault();
                            this.acceptInlineGhost();
                        } else if (event.key === 'Escape' && this.inlineGhostText) {
                            event.preventDefault();
                            this.inlineGhostText = '';
                        }
                    },

                    acceptInlineGhost() {
                        if (! this.inlineGhostText) {
                            return;
                        }

                        const nextValue = (this.aiForm.prompt || '') + this.inlineGhostText;
                        this.aiForm.prompt = nextValue;
                        this.lastPromptValue = nextValue;
                        this.inlineGhostText = '';

                        this.$nextTick(() => {
                            const el = this.$refs.promptTextarea;
                            if (el) {
                                el.focus();
                                el.setSelectionRange(nextValue.length, nextValue.length);
                                this.syncPromptGhostScroll();
                            }
                        });
                    },

                    openCreateModal() {
                        this.resetCreateForm();
                        this.$refs.createModal.open();
                    },

                    closeCreateModal() {
                        this.resetCreateForm();
                        this.$refs.createModal.close();
                    },

                    generateWithAi(refineInstruction = '') {
                        const prompt = (this.aiForm.prompt || '').trim();

                        if (prompt.length < 5) {
                            this.aiError = 'Please enter at least 5 characters describing your message before using AI.';

                            return;
                        }

                        this.isGeneratingAi = true;
                        this.aiError = '';
                        this.clearInlineGhost();

                        const existingForRefine = refineInstruction
                            ? (this.aiSuggestion?.body || prompt)
                            : '';

                        this.$axios.post("{{ route('admin.whatsapp_templates.ai_generate') }}", {
                            prompt,
                            goal: this.aiForm.goal,
                            language: this.aiForm.language,
                            tone: this.aiForm.tone,
                            variable_type: this.form.variable_type,
                            existing_body: existingForRefine,
                            refine_instruction: refineInstruction,
                        }).then(response => {
                            this.isGeneratingAi = false;
                            const draft = response.data?.data;

                            if (! draft) {
                                return;
                            }

                            this.aiSuggestion = draft;
                        }).catch(error => {
                            this.isGeneratingAi = false;

                            const errors = error?.response?.data?.errors;
                            const firstFieldError = errors ? Object.values(errors).flat()[0] : null;
                            this.aiError = firstFieldError || error?.response?.data?.message || 'Failed to generate template with AI.';

                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: this.aiError,
                            });
                        });
                    },

                    applyAiSuggestion() {
                        const draft = this.aiSuggestion;
                        if (! draft) {
                            return;
                        }

                        this.aiResult = draft;

                        if (draft.name) {
                            this.form.name = draft.name;
                            this.aiFields.name = true;
                        }
                        if (draft.language) {
                            this.form.language = draft.language;
                        }
                        if (draft.category) {
                            this.form.category = draft.category;
                            this.aiFields.category = true;
                        }
                        if (draft.body) {
                            this.form.body = draft.body;
                            this.aiFields.body = true;
                        }

                        if (draft.header_text) {
                            this.form.header_type = 'TEXT';
                            this.form.header_text = draft.header_text;
                            this.aiFields.header_text = true;
                        }

                        if (typeof draft.footer_text === 'string' && draft.footer_text !== '') {
                            this.form.footer_text = draft.footer_text;
                            this.aiFields.footer_text = true;
                        }

                        if (Array.isArray(draft.buttons) && draft.buttons.length) {
                            this.form.buttons = draft.buttons.map(b => ({
                                type: b.type || 'QUICK_REPLY',
                                text: b.text || '',
                                url: b.url || '',
                                phone_number: b.phone_number || '',
                                example: b.example || '',
                            }));
                            this.aiFields.buttons = true;
                        }

                        const nextSamples = {};
                        (Array.isArray(draft.variables) ? draft.variables : []).forEach(v => {
                            const ph = (v?.placeholder || '').trim();
                            const numMatch = ph.match(/\{\{(\d+)\}\}/);
                            const namedMatch = ph.match(/\{\{([a-z][a-z0-9_]*)\}\}/);

                            if (this.form.variable_type === 'name' && namedMatch) {
                                nextSamples[namedMatch[1]] = (v?.sample || '').trim() || 'John';
                            } else if (numMatch) {
                                const idx = parseInt(numMatch[1], 10);
                                nextSamples[String(idx)] = (v?.sample || '').trim() || (idx === 1 ? 'John' : `Sample ${idx}`);
                            }
                        });
                        this.bodySamples = nextSamples;
                        this.syncBodySamplesFromText();
                        this.aiSuggestion = null;
                        this.showAiWriter = false;

                        this.$emitter.emit('add-flash', {
                            type: 'success',
                            message: 'AI suggestion applied to your template.',
                        });
                    },

                    dismissAiSuggestion() {
                        this.aiSuggestion = null;
                    },

                    openPreviewModal(tpl) {
                        this.previewTemplate = tpl;
                        this.$refs.previewModal.open();
                    },

                    submitTemplateToMeta() {
                        this.isSubmitting = true;
                        this.formError = '';

                        let bodyExamples = [];
                        if (this.form.variable_type === 'name') {
                            bodyExamples = {};
                            this.detectedPlaceholders.forEach(item => {
                                const val = (this.bodySamples[item.key] ?? '').toString().trim();
                                bodyExamples[item.key] = val || item.defaultSample;
                            });
                        } else {
                            bodyExamples = this.detectedPlaceholders.map(item => {
                                const val = (this.bodySamples[item.key] ?? '').toString().trim();

                                return val || item.defaultSample;
                            });
                        }

                        this.$axios.post("{{ route('admin.whatsapp_templates.submit') }}", {
                            ...this.form,
                            body_examples: bodyExamples,
                        })
                            .then(response => {
                                this.isSubmitting = false;
                                this.templates = response.data.templates || this.templates;
                                this.resetCreateForm();
                                this.$refs.createModal.close();

                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message,
                                });
                            })
                            .catch(error => {
                                this.isSubmitting = false;

                                const errors = error?.response?.data?.errors;
                                const firstFieldError = errors ? Object.values(errors).flat()[0] : null;
                                this.formError = firstFieldError || error?.response?.data?.message || 'Failed to submit template to Meta.';

                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: this.formError,
                                });
                            });
                    },

                    resetCreateForm() {
                        this.form.name = '';
                        this.form.language = 'en_US';
                        this.form.category = 'MARKETING';
                        this.form.variable_type = 'number';
                        this.form.header_type = 'NONE';
                        this.form.header_text = '';
                        this.form.header_sample = '';
                        this.form.body = '';
                        this.form.footer_text = '';
                        this.form.buttons = [];
                        this.bodySamples = {};
                        this.pendingButtonType = '';
                        this.aiForm.prompt = '';
                        this.aiForm.goal = 'promotional offer or customer discount';
                        this.aiForm.language = 'en_US';
                        this.aiForm.tone = 'friendly';
                        this.lastPromptValue = '';
                        this.inlineSuggestionsEnabled = false;
                        this.aiSuggestion = null;
                        this.aiResult = null;
                        this.showAiWriter = true;
                        this.formError = '';
                        this.aiError = '';
                        this.showEmojiPicker = false;
                        this.aiFields = {
                            name: false,
                            category: false,
                            header_text: false,
                            body: false,
                            footer_text: false,
                            buttons: false,
                        };
                        this.clearInlineGhost();
                        this.clearHeaderMedia();
                    },

                    syncTemplatesFromMeta() {
                        this.isSyncing = true;

                        this.$axios.post("{{ route('admin.whatsapp_templates.sync') }}")
                            .then(response => {
                                this.isSyncing = false;
                                this.templates = response.data.data || [];

                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message,
                                });
                            })
                            .catch(error => {
                                this.isSyncing = false;

                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: error?.response?.data?.message || 'Failed to sync templates from Meta.',
                                });
                            });
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
