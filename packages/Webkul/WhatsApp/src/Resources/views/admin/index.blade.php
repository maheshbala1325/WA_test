<x-admin::layouts>
    <x-slot:title>
        @lang('whatsapp::app.chat.title')
    </x-slot>

    <div class="flex flex-col gap-3.5">
        <!-- Open Attio Page Header Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <h1 class="attio-page-title">
                    WhatsApp Business Messenger
                </h1>
            </div>

            <!-- Start New Chat Button -->
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-new-whatsapp-modal'))"
                    class="attio-btn-primary"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"></path>
                        <path d="M12 5v14"></path>
                    </svg>
                    <span>Start New Chat</span>
                </button>
            </div>
        </div>

        <!-- Main Messenger App Container -->
        <v-whatsapp-messenger>
            <div class="attio-grid-card flex h-[calc(100vh-160px)] items-center justify-center">
                <div class="flex flex-col items-center gap-2 text-gray-400">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
                    </svg>
                    <span class="text-xs">Loading WhatsApp Messenger...</span>
                </div>
            </div>
        </v-whatsapp-messenger>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-whatsapp-messenger-template"
        >
            <div style="height: calc(100vh - 150px); display: flex;" class="attio-grid-card">

                <!-- Left Sidebar: Contact List -->
                <div style="width: 340px; min-width: 280px; max-width: 360px; border-right: 1px solid var(--attio-border); display: flex; flex-direction: column; background: var(--attio-surface);" class="dark:border-gray-800">
                    <!-- Search Box -->
                    <div class="attio-card-toolbar">
                        <div class="attio-input-wrap w-full">
                            <svg class="attio-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.3-4.3"></path>
                            </svg>
                            <input
                                type="text"
                                v-model="searchTerm"
                                placeholder="Search contacts or numbers..."
                                class="attio-input has-icon"
                            />
                        </div>
                    </div>

                    <!-- Contact Items -->
                    <div style="flex: 1; overflow-y: auto;">
                        <template v-if="isLoadingConversations">
                            <div style="padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                                <div v-for="n in 3" style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--attio-surface-muted);"></div>
                                    <div style="flex: 1;">
                                        <div style="height: 12px; width: 60%; background: var(--attio-surface-muted); border-radius: 4px; margin-bottom: 6px;"></div>
                                        <div style="height: 10px; width: 40%; background: var(--attio-surface-muted); border-radius: 4px;"></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="filteredConversations.length === 0">
                            <div style="padding: 36px 16px; text-align: center; color: var(--attio-text-muted);">
                                <svg class="mx-auto mb-2 h-7 w-7 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
                                </svg>
                                <p style="font-size: 13px; font-weight: 500;">No conversations yet</p>
                                <p style="font-size: 12px; margin-top: 4px;">Click "Start New Chat" above.</p>
                            </div>
                        </template>

                        <template v-else>
                            <div
                                v-for="(conv, index) in filteredConversations"
                                :key="index"
                                @click="selectConversation(conv)"
                                :style="{
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '10px',
                                    padding: '11px 14px',
                                    cursor: 'pointer',
                                    borderBottom: '1px solid var(--attio-border-subtle)',
                                    backgroundColor: activeConversation && activeConversation.phone_number === conv.phone_number ? 'var(--attio-active-bg)' : 'transparent',
                                    borderLeft: activeConversation && activeConversation.phone_number === conv.phone_number ? '3px solid var(--attio-primary)' : '3px solid transparent'
                                }"
                                class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60"
                            >
                                <div class="attio-avatar-mono" style="width: 36px; height: 36px; font-size: 12px;">
                                    @{{ getInitials(conv.contact_name || conv.phone_number) }}
                                </div>

                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                        <span style="font-size: 13px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" class="text-gray-900 dark:text-white">
                                            @{{ conv.contact_name }}
                                        </span>
                                        <span style="font-size: 11px; color: var(--attio-text-muted); flex-shrink: 0;">
                                            @{{ conv.last_time }}
                                        </span>
                                    </div>

                                    <p style="font-size: 12px; color: var(--attio-text-secondary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;" class="dark:text-gray-400">
                                        <span v-if="conv.direction === 'outbound'" style="color: var(--attio-text-muted);">You: </span>
                                        @{{ conv.last_message || '[Media]' }}
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Right Side: Active Chat Stream -->
                <div style="flex: 1; display: flex; flex-direction: column; background: var(--attio-surface); min-width: 0;">
                    <template v-if="activeConversation">
                        <!-- Chat Header -->
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 11px 18px; border-bottom: 1px solid var(--attio-border); background: var(--attio-surface);">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div class="attio-avatar-mono" style="width: 36px; height: 36px; font-size: 12px; background: #ecfdf5; border-color: #bbf7d0; color: #047857;">
                                    @{{ getInitials(activeConversation.contact_name || activeConversation.phone_number) }}
                                </div>

                                <div>
                                    <div style="font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px;" class="text-gray-900 dark:text-white">
                                        <span>@{{ activeConversation.contact_name }}</span>
                                        @if (bouncer()->hasPermission('whatsapp.chat'))
                                            <a v-if="activeConversation.lead_id" class="inline-flex items-center gap-0.5 text-xs font-medium text-blue-600 hover:underline dark:text-blue-400"
                                                :href="'{{ route('admin.leads.view', ':id') }}'.replace(':id', activeConversation.lead_id)">
                                                <span>Open lead</span>
                                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M7 17 17 7"></path>
                                                    <path d="M7 7h10v10"></path>
                                                </svg>
                                            </a>
                                        @endif
                                        <span v-if="activeConversation.phone_number && activeConversation.contact_name !== activeConversation.phone_number" style="font-size: 12px; font-weight: 400; color: var(--attio-text-muted);">
                                            (@{{ formatDisplayPhone(activeConversation.phone_number) }})
                                        </span>
                                    </div>
                                    <div style="font-size: 11px; color: #16a34a; font-weight: 500; display: flex; align-items: center; gap: 5px; margin-top: 1px;">
                                        <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>
                                        WhatsApp Business Active
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; align-items: center; gap: 8px;">
                                <button
                                    type="button"
                                    @click="openSendTemplateModal"
                                    :disabled="isSending"
                                    class="attio-btn-outline"
                                    title="Send approved WhatsApp template"
                                >
                                    <svg class="h-3.5 w-3.5 text-gray-600 dark:text-gray-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                                        <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                                        <path d="M10 9H8"></path>
                                        <path d="M16 13H8"></path>
                                        <path d="M16 17H8"></path>
                                    </svg>
                                    <span>Send Template</span>
                                </button>
                            </div>
                        </div>

                        <!-- Messages Stream (WhatsApp Wallpaper Background) -->
                        <div
                            ref="messagesContainer"
                            style="flex: 1; overflow-y: auto; padding: 20px; background-color: #efeae2; background-image: radial-gradient(rgba(17, 27, 33, 0.08) 1.5px, transparent 1.5px), radial-gradient(rgba(0, 168, 132, 0.06) 1.5px, #efeae2 1.5px); background-size: 24px 24px; background-position: 0 0, 12px 12px;"
                            class="dark:!bg-gray-950 dark:!bg-none"
                        >
                            <template v-if="isLoadingMessages">
                                <div style="display: flex; justify-content: center; padding: 32px; font-size: 12px; color: #9ca3af;">
                                    Loading messages...
                                </div>
                            </template>

                            <template v-else-if="messages.length === 0">
                                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; text-align: center; color: #9ca3af; padding: 32px;">
                                    <span style="font-size: 13px;">No messages yet. Type below to send your first message!</span>
                                </div>
                            </template>

                            <template v-else>
                                <template v-for="(group, dateKey) in groupedMessages" :key="dateKey">
                                    <!-- Date Separator Pill -->
                                    <div class="flex justify-center my-2.5">
                                        <span style="background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(4px); box-shadow: 0 1px 2px rgba(11, 20, 26, 0.1); border-radius: 8px; padding: 3px 12px; font-size: 11px; font-weight: 700; color: #54656f; text-transform: uppercase; letter-spacing: 0.3px;">
                                            @{{ formatDateHeader(dateKey) }}
                                        </span>
                                    </div>

                                    <div
                                        v-for="msg in group"
                                        :key="msg.id"
                                        style="display: flex; flex-direction: column; width: 100%; margin: 2px 0;"
                                        :style="{ alignItems: msg.direction === 'outbound' ? 'flex-end' : 'flex-start' }"
                                    >
                                        <div
                                            :style="{
                                                display: 'inline-flex',
                                                flexDirection: 'column',
                                                width: 'fit-content',
                                                maxWidth: msg.type === 'image' ? '280px' : '65%',
                                                minWidth: '75px',
                                                borderRadius: msg.direction === 'outbound' ? '12px 2px 12px 12px' : '2px 12px 12px 12px',
                                                padding: '7px 11px 4px 11px',
                                                fontSize: '13.5px',
                                                lineHeight: '1.4',
                                                boxShadow: '0 1px 1px rgba(11,20,26,0.12), 0 0.5px 0.5px rgba(0,0,0,0.06)',
                                                marginLeft: msg.direction === 'outbound' ? 'auto' : '0',
                                                marginRight: msg.direction === 'outbound' ? '0' : 'auto',
                                                background: msg.direction === 'outbound' ? 'linear-gradient(135deg, #d9fdd3 0%, #cbfbcf 100%)' : '#ffffff',
                                                color: '#111b21',
                                                border: msg.direction === 'outbound' ? '1px solid rgba(0,168,132,0.14)' : '1px solid rgba(11,20,26,0.08)',
                                                position: 'relative',
                                                wordBreak: 'break-word',
                                            }"
                                        >
                                        <!-- Media Attachment -->
                                        <div v-if="msg.media_stream_url || msg.media_url" style="margin-bottom: 8px;">
                                            <template v-if="msg.type === 'image'">
                                                <div style="border-radius: 10px; overflow: hidden; background: rgba(0,0,0,0.05); max-width: 240px; max-height: 180px; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                                    <img
                                                        v-if="!imageErrors[msg.id]"
                                                        :src="msg.media_stream_url || msg.media_url"
                                                        alt="Image"
                                                        style="border-radius: 10px; max-height: 160px; width: 240px; height: 160px; object-fit: cover; cursor: pointer;"
                                                        @click="openLightbox(msg.media_stream_url || msg.media_url, msg.body)"
                                                        v-on:error="handleImageError(msg.id)"
                                                        loading="lazy"
                                                    />
                                                    <div v-else style="padding: 12px; text-align: center; width: 200px;">
                                                        <span style="font-size: 20px; display: block; margin-bottom: 4px;">🖼️</span>
                                                        <span style="font-size: 11px; color: #4b5563; font-weight: 600; display: block;">@{{ msg.body || 'Image Attachment' }}</span>
                                                        <button type="button" @click="retryImage(msg.id)" style="margin-top: 4px; font-size: 11px; color: #00a884; font-weight: 700; background: none; border: none; cursor: pointer;">🔄 Retry</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <template v-else-if="msg.type === 'audio' || (msg.type === 'video' && ((msg.body && msg.body.includes('voice_')) || (msg.media_url && msg.media_url.includes('voice_'))))">
                                                <div style="display: flex; align-items: center; gap: 10px; min-width: 250px; max-width: 320px; padding: 4px 2px;">
                                                    <div style="width: 38px; height: 38px; border-radius: 50%; background-color: #00a884; display: flex; align-items: center; justify-content: center; color: #ffffff; font-size: 18px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.15);" title="Voice Note">
                                                        🎙️
                                                    </div>
                                                    <div style="flex: 1; min-width: 0;">
                                                        <audio controls :src="msg.media_stream_url || msg.media_url" style="width: 100%; height: 32px; outline: none; border-radius: 20px;"></audio>
                                                    </div>
                                                </div>
                                            </template>
                                            <template v-else-if="msg.type === 'video'">
                                                <video controls :src="msg.media_stream_url || msg.media_url" style="border-radius: 8px; max-height: 240px; width: 100%;"></video>
                                            </template>
                                            <template v-else-if="msg.type === 'document'">
                                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border-radius: 10px; background: rgba(255,255,255,0.9); border: 1px solid rgba(0,0,0,0.08); min-width: 240px; max-width: 320px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                                    <div style="display: flex; align-items: center; gap: 8px; min-width: 0;">
                                                        <div style="width: 36px; height: 36px; border-radius: 8px; background: #00a884; color: white; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; text-transform: uppercase; shrink: 0;">
                                                            DOC
                                                        </div>
                                                        <div style="min-width: 0;">
                                                            <div style="font-size: 12px; font-weight: 700; color: #111827; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">@{{ msg.body || 'Document' }}</div>
                                                            <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; font-weight: 600;">Document</div>
                                                        </div>
                                                    </div>
                                                    <a
                                                        :href="msg.media_stream_url || msg.media_url"
                                                        target="_blank"
                                                        download
                                                        style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; color: white; background: #00a884; padding: 6px 12px; border-radius: 6px; text-decoration: none; shrink: 0;"
                                                    >
                                                        ⬇ Download
                                                    </a>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- Message Body -->
                                        <p v-if="msg.body" style="white-space: pre-wrap; word-break: break-word; line-height: 1.4; font-size: 13px; font-weight: 500; margin: 0; color: #1f2937;">
                                            @{{ msg.body }}
                                        </p>

                                        <!-- Time & Status Checkmark -->
                                        <div style="margin-top: 4px; display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 10px; color: #667781;">
                                            <span :title="formatFullDateTime(msg.sent_at || msg.created_at)" style="cursor: help;">@{{ formatTime(msg.sent_at || msg.created_at) }}</span>
                                            <span v-if="msg.direction === 'outbound'" style="display: inline-flex; align-items: center; margin-left: 2px;">
                                                <!-- Double Blue Tick (Read) -->
                                                <span v-if="msg.status === 'read'" style="color: #53bdeb; font-weight: 900; font-size: 11px; letter-spacing: -2px; display: inline-block;" title="Read">✓✓</span>
                                                <!-- Double Grey Tick (Delivered) -->
                                                <span v-else-if="msg.status === 'delivered'" style="color: #8696a0; font-weight: 900; font-size: 11px; letter-spacing: -2px; display: inline-block;" title="Delivered">✓✓</span>
                                                <!-- Single Grey Tick (Sent) -->
                                                <span v-else-if="msg.status === 'sent'" style="color: #8696a0; font-weight: 700; font-size: 11px; display: inline-block;" title="Sent">✓</span>
                                                <!-- Failed -->
                                                <span v-else-if="msg.status === 'failed'" style="color: #ef4444; font-weight: 900; font-size: 11px;" title="Failed">!</span>
                                                <!-- Pending Clock -->
                                                <span v-else style="color: #8696a0; font-size: 10px;" title="Sending...">⏳</span>
                                            </span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </template>
                        </div>

                        <!-- Selected File Preview Tray -->
                        <div v-if="selectedFile" style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #a7f3d0; background: #ecfdf5; padding: 6px 14px; font-size: 12px; color: #065f46;">
                            <div style="display: flex; align-items: center; gap: 8px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <span style="font-size: 14px;">📎</span>
                                <span style="font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">@{{ selectedFile.name }}</span>
                                <span style="color: #6b7280; font-size: 11px;">(@{{ formatFileSize(selectedFile.size) }})</span>
                            </div>
                            <button
                                type="button"
                                @click="removeSelectedFile"
                                style="border: none; background: #a7f3d0; color: #065f46; border-radius: 9999px; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-weight: bold; font-size: 11px;"
                            >
                                ✕
                            </button>
                        </div>

                        <!-- Voice Recording Live Bar -->
                        <div v-if="isRecording" style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-top: 1px solid #fecaca; background: #fff1f2;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #ef4444;"></span>
                                <span style="font-size: 13px; font-weight: 700; color: #b91c1c;">Recording Audio Note...</span>
                                <span style="font-size: 12px; font-weight: 800; color: #7f1d1d; background: #fee2e2; padding: 2px 8px; border-radius: 6px;">@{{ formatRecordTime(recordSeconds) }}</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <button
                                    type="button"
                                    @click="cancelRecording"
                                    style="border: 1px solid #fca5a5; background: #ffffff; color: #dc2626; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;"
                                >
                                    ✕ Discard
                                </button>
                                <button
                                    type="button"
                                    @click="stopAndSendVoiceNote"
                                    style="border: none; background: #10b981; color: #ffffff; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px;"
                                >
                                    <span>✓</span> Send Voice Note
                                </button>
                            </div>
                        </div>

                        <!-- Compose Message Footer Bar -->
                        <div v-else style="padding: 10px 16px; border-top: 1px solid var(--attio-border); background: var(--attio-surface);">
                            <form @submit.prevent="sendMessage" style="display: flex; align-items: center; gap: 8px;">
                                <!-- Attachment Button -->
                                <label
                                    class="attio-icon-btn"
                                    title="Attach File, Image, PDF, Document, Audio, Video"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                    <input
                                        type="file"
                                        ref="fileInput"
                                        style="display: none;"
                                        accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,audio/*,video/*"
                                        @change="onFileSelected"
                                    />
                                </label>

                                <!-- Text Input -->
                                <input
                                    type="text"
                                    v-model="newMessage"
                                    placeholder="Type a WhatsApp message... (or attach files / voice note)"
                                    :disabled="isSending"
                                    class="attio-input flex-1"
                                />

                                <!-- Voice Record Button -->
                                <button
                                    type="button"
                                    @click="startRecording"
                                    :disabled="isSending"
                                    class="attio-icon-btn"
                                    title="Record Voice Note"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
                                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                                        <line x1="12" x2="12" y1="19" y2="22"></line>
                                    </svg>
                                </button>

                                <!-- Send Button -->
                                <button
                                    type="submit"
                                    :disabled="(!newMessage.trim() && !selectedFile) || isSending"
                                    class="attio-btn-primary"
                                >
                                    <svg
                                        v-if="isSending"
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
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path d="m22 2-7 20-4-9-9-4Z"></path>
                                        <path d="M22 2 11 13"></path>
                                    </svg>
                                    <span>@{{ isSending ? 'Sending...' : 'Send' }}</span>
                                </button>
                            </form>
                        </div>
                    </template>

                    <template v-else>
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 32px; text-align: center;">
                            <div class="attio-brand-mark mb-3" style="width: 48px; height: 48px; border-radius: 12px;">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
                                </svg>
                            </div>
                            <h3 style="font-size: 15px; font-weight: 600; margin-bottom: 4px;" class="text-gray-900 dark:text-white">WhatsApp Web Chat</h3>
                            <p style="font-size: 12.5px; color: var(--attio-text-muted); max-width: 320px;">Select a conversation from the left to view message history and send messages.</p>
                        </div>
                    </template>
                </div>

                <!-- Unified Modal for Starting a New Chat or Sending an Approved Template -->
                <div
                    v-if="templateModalMode"
                    class="attio-modal-overlay fixed inset-0 z-[10002] flex items-center justify-center p-4"
                    @click.self="closeTemplateModal"
                >
                    <div class="attio-modal-card flex max-h-[90vh] w-full flex-col overflow-hidden" style="max-width: 500px;">
                        <div class="attio-modal-header shrink-0">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="attio-brand-mark" style="width: 28px; height: 28px; border-radius: 7px;">
                                    <svg v-if="templateModalMode === 'new'" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path>
                                    </svg>
                                    <svg v-else class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                                        <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                                    </svg>
                                </span>
                                <h3 class="attio-modal-title">
                                    @{{ templateModalMode === 'new' ? 'Start New WhatsApp Chat' : 'Send WhatsApp Template' }}
                                </h3>
                            </div>
                            <button type="button" class="attio-icon-btn" @click="closeTemplateModal" aria-label="Close">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 6 6 18"></path>
                                    <path d="m6 6 12 12"></path>
                                </svg>
                            </button>
                        </div>

                        <div class="attio-modal-body overflow-y-auto">
                            <!-- Policy Info Banner -->
                            <div style="margin-bottom: 14px; padding: 10px 12px; border-radius: 8px; background: #f0f9ff; border: 1px solid #bae6fd; font-size: 12px; color: #0369a1; line-height: 1.45;" class="dark:bg-blue-950/40 dark:border-blue-900 dark:text-blue-300">
                                <template v-if="templateModalMode === 'new'">
                                    <strong>Meta Cloud API:</strong> New chats must start with an approved Template. Once the customer replies, 24h two-way conversation is unlocked.
                                </template>
                                <template v-else>
                                    <strong>Note:</strong> If 24 hours have passed since the customer's last message, sending an approved Meta Template is required to re-open the conversation.
                                </template>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 14px;">
                                <!-- Recipient / Mobile Number -->
                                <div v-if="templateModalMode === 'new'">
                                    <label class="block">Customer Mobile Number</label>
                                    <div style="display: flex; gap: 8px; align-items: center;">
                                        <select
                                            v-model="newChatCountryCode"
                                            @change="onCountryCodeChange"
                                            style="width: 155px; flex-shrink: 0;"
                                        >
                                            <option value="91">India (+91)</option>
                                            <option value="971">UAE (+971)</option>
                                            <option value="1">USA / Canada (+1)</option>
                                            <option value="44">UK (+44)</option>
                                            <option value="65">Singapore (+65)</option>
                                            <option value="60">Malaysia (+60)</option>
                                            <option value="61">Australia (+61)</option>
                                            <option value="966">Saudi (+966)</option>
                                            <option value="974">Qatar (+974)</option>
                                            <option value="965">Kuwait (+965)</option>
                                            <option value="968">Oman (+968)</option>
                                            <option value="973">Bahrain (+973)</option>
                                            <option value="49">Germany (+49)</option>
                                            <option value="33">France (+33)</option>
                                            <option value="custom">Other (+...)</option>
                                        </select>
                                        <input
                                            type="text"
                                            v-model="newChatNumber"
                                            :placeholder="newChatCountryCode === '91' ? 'e.g. 9876543210 (10 digits)' : 'e.g. 501234567'"
                                            :maxlength="newChatCountryCode === '91' ? 10 : 15"
                                            @input="filterNewChatNumber"
                                            style="flex: 1; min-width: 0;"
                                        />
                                    </div>
                                    <p v-if="newChatCountryCode === '91'" style="margin: 4px 0 0; font-size: 11px;">
                                        <span v-if="newChatNumber.length === 10" style="color: #059669; font-weight: 500;">Valid 10-digit Indian number</span>
                                        <span v-else-if="newChatNumber.length > 0" style="color: #d97706;">@{{ 10 - newChatNumber.length }} more digit@{{ 10 - newChatNumber.length === 1 ? '' : 's' }} required</span>
                                        <span v-else style="color: var(--attio-text-muted);">Requires exactly 10 digits</span>
                                    </p>
                                    <div v-if="newChatCountryCode === 'custom'" style="margin-top: 6px;">
                                        <input
                                            type="text"
                                            v-model="newChatCustomCode"
                                            placeholder="Enter country code digits (e.g. 81 for Japan)"
                                            maxlength="5"
                                            class="w-full"
                                        />
                                    </div>
                                </div>

                                <div v-else>
                                    <label class="block">Recipient Phone</label>
                                    <input
                                        type="text"
                                        :value="activeConversation?.phone_number"
                                        disabled
                                        class="w-full"
                                        style="background-color: var(--attio-surface-subtle) !important; color: var(--attio-text-muted) !important;"
                                    />
                                </div>

                                <!-- Approved Template Selector -->
                                <div>
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;">
                                        <label class="block" style="margin-bottom: 0 !important;">Approved Template</label>
                                        <a
                                            href="{{ route('admin.whatsapp_templates.index') }}"
                                            style="font-size: 11.5px; color: var(--attio-accent); text-decoration: none; font-weight: 500;"
                                        >
                                            Manage Templates
                                        </a>
                                    </div>

                                    <template v-if="approvedTemplates.length">
                                        <select
                                            v-model="selectedTemplateId"
                                            @change="syncChatTemplateParams"
                                            class="w-full"
                                        >
                                            <option
                                                v-for="tpl in approvedTemplates"
                                                :key="tpl.id"
                                                :value="tpl.id"
                                            >
                                                @{{ tpl.name }} (@{{ tpl.language }})
                                            </option>
                                        </select>
                                    </template>

                                    <template v-else>
                                        <div style="margin-bottom: 8px; padding: 9px 11px; border-radius: 7px; border: 1px solid #fde68a; background: #fffbeb; font-size: 12px; color: #92400e;">
                                            No approved templates synced yet. Create or sync templates in
                                            <a href="{{ route('admin.whatsapp_templates.index') }}" style="font-weight: 600; text-decoration: underline; color: #92400e;">Templates</a>,
                                            or enter a template name manually below.
                                        </div>
                                        <div style="display: flex; gap: 8px; align-items: center;">
                                            <input
                                                type="text"
                                                v-model="manualTemplateName"
                                                placeholder="e.g. hello_world"
                                                style="flex: 1; min-width: 0;"
                                            />
                                            <input
                                                type="text"
                                                v-model="manualTemplateLanguage"
                                                placeholder="en_US"
                                                style="width: 100px; flex-shrink: 0;"
                                            />
                                        </div>
                                    </template>
                                </div>

                                <!-- Dynamic Template Parameters (when selected template needs header/body/button values) -->
                                <div
                                    v-if="hasChatTemplateParameters"
                                    style="display: flex; flex-direction: column; gap: 10px; padding: 12px; border-radius: 8px; border: 1px solid #fde68a; background: #fffbeb;"
                                >
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                        <span style="font-size: 12px; font-weight: 600; color: #92400e;">Template Parameters Required by Meta</span>
                                        <span style="font-size: 11px; color: #b45309;">@{{ selectedApprovedTemplate?.language }}</span>
                                    </div>

                                    <!-- Media Header -->
                                    <div v-if="chatTemplateRequirements.headerMedia" style="display: flex; flex-direction: column; gap: 6px;">
                                        <label class="block" style="margin-bottom: 0 !important;">
                                            Header @{{ chatTemplateRequirements.headerMedia.format }} (URL or Upload) *
                                        </label>

                                        <div v-if="chatTemplateParams.header.media_id" style="display: flex; align-items: center; justify-content: space-between; padding: 6px 10px; border-radius: 6px; border: 1px solid #a7f3d0; background: #ecfdf5; font-size: 12px; color: #065f46;">
                                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                Uploaded: <strong>@{{ chatTemplateParams.header.filename || chatTemplateParams.header.media_id }}</strong>
                                            </span>
                                            <button
                                                type="button"
                                                style="margin-left: 8px; font-size: 11.5px; font-weight: 600; color: #dc2626; cursor: pointer;"
                                                @click="clearChatHeaderMedia"
                                            >
                                                Remove
                                            </button>
                                        </div>

                                        <div v-else style="display: flex; gap: 8px; align-items: center;">
                                            <input
                                                type="url"
                                                v-model="chatTemplateParams.header.link"
                                                :placeholder="`https://example.com/sample.${chatTemplateRequirements.headerMedia.format === 'IMAGE' ? 'jpg' : (chatTemplateRequirements.headerMedia.format === 'VIDEO' ? 'mp4' : 'pdf')}`"
                                                style="flex: 1; min-width: 0;"
                                            />
                                            <label class="attio-btn-outline shrink-0 cursor-pointer" style="margin-bottom: 0 !important; display: inline-flex; align-items: center;">
                                                @{{ isUploadingChatHeaderMedia ? 'Uploading...' : 'Upload' }}
                                                <input
                                                    type="file"
                                                    class="hidden"
                                                    :disabled="isUploadingChatHeaderMedia"
                                                    :accept="chatTemplateRequirements.headerMedia.accept"
                                                    @change="uploadChatHeaderMedia"
                                                />
                                            </label>
                                        </div>

                                        <p v-if="chatHeaderMediaError" style="margin: 0; font-size: 11.5px; color: #dc2626;">
                                            @{{ chatHeaderMediaError }}
                                        </p>
                                    </div>

                                    <!-- Header Text Variables -->
                                    <div v-for="item in chatTemplateRequirements.headerVars" :key="`chat-hdr-${item.key}`">
                                        <label class="block">
                                            Header Variable @{{ formatChatPlaceholder(item.key) }} *
                                        </label>
                                        <input
                                            type="text"
                                            v-model="chatTemplateParams.header.variables[item.key]"
                                            :placeholder="item.example ? `e.g. ${item.example}` : `Enter ${formatChatPlaceholder(item.key)}`"
                                            class="w-full"
                                        />
                                    </div>

                                    <!-- Body Variables -->
                                    <div v-for="item in chatTemplateRequirements.bodyVars" :key="`chat-body-${item.key}`">
                                        <label class="block">
                                            Body Variable @{{ formatChatPlaceholder(item.key) }} *
                                        </label>
                                        <input
                                            type="text"
                                            v-model="chatTemplateParams.body[item.key]"
                                            :placeholder="item.example ? `e.g. ${item.example}` : `Enter ${formatChatPlaceholder(item.key)}`"
                                            class="w-full"
                                        />
                                    </div>

                                    <!-- Button Variables -->
                                    <div v-for="btn in chatTemplateRequirements.buttons" :key="`chat-btn-${btn.index}`">
                                        <label class="block">
                                            @{{ btn.label }} *
                                        </label>
                                        <input
                                            type="text"
                                            v-model="chatTemplateParams.buttons[btn.index]"
                                            :placeholder="btn.placeholder"
                                            class="w-full"
                                        />
                                    </div>
                                </div>

                                <!-- Live Message Preview -->
                                <div v-if="selectedApprovedTemplate" style="padding: 10px 12px; border-radius: 8px; border: 1px solid var(--attio-border); background: #efeae2;">
                                    <div style="font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--attio-text-muted); margin-bottom: 6px;">
                                        Message Preview
                                    </div>
                                    <div style="padding: 9px 11px; border-radius: 8px; background: #ffffff; border: 1px solid rgba(15, 23, 42, 0.06); font-size: 12.5px; line-height: 1.45; color: var(--attio-text); white-space: pre-wrap;">
                                        <div v-if="chatTemplatePreviewHeader" style="font-weight: 600; margin-bottom: 4px; color: #0f172a;">
                                            @{{ chatTemplatePreviewHeader }}
                                        </div>
                                        <div>@{{ chatTemplatePreviewBody || 'No body text.' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="attio-modal-footer shrink-0">
                            <button
                                type="button"
                                @click="closeTemplateModal"
                                class="attio-btn-outline"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="submitTemplateModal"
                                :disabled="isTemplateModalSubmitDisabled"
                                class="attio-btn-primary"
                            >
                                <span v-if="isSending">Sending...</span>
                                <span v-else-if="templateModalMode === 'new'">Send Template &amp; Start Chat</span>
                                <span v-else>Send Template</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-whatsapp-messenger', {
                template: '#v-whatsapp-messenger-template',

                data() {
                    return {
                        conversations: [],
                        activeConversation: null,
                        messages: [],
                        newMessage: '',
                        searchTerm: '',
                        isLoadingConversations: false,
                        isLoadingMessages: false,
                        isSending: false,
                        pollInterval: null,
                        templateModalMode: null,
                        approvedTemplates: @json($approvedTemplates ?? []),
                        selectedTemplateId: null,
                        manualTemplateName: '',
                        manualTemplateLanguage: 'en_US',
                        chatTemplateParams: {
                            header: { link: '', media_id: '', filename: '', variables: {} },
                            body: {},
                            buttons: {},
                        },
                        isUploadingChatHeaderMedia: false,
                        chatHeaderMediaError: '',
                        newChatCountryCode: '91',
                        newChatCustomCode: '',
                        newChatNumber: '',
                        imageErrors: {},
                        soundEnabled: true,
                        lastTopMsgTimestamp: null,
                        selectedFile: null,
                        isRecording: false,
                        recordSeconds: 0,
                        mediaRecorder: null,
                        audioChunks: [],
                        recordTimer: null,
                    };
                },

                computed: {
                    filteredConversations() {
                        if (!this.searchTerm.trim()) {
                            return this.conversations;
                        }

                        const query = this.searchTerm.toLowerCase();
                        return this.conversations.filter(c =>
                            (c.contact_name && String(c.contact_name).toLowerCase().includes(query)) ||
                            (c.phone_number && String(c.phone_number).toLowerCase().includes(query)) ||
                            (c.last_message && String(c.last_message).toLowerCase().includes(query))
                        );
                    },

                    groupedMessages() {
                        const groups = {};
                        (this.messages || []).forEach(msg => {
                            const dateStr = msg.sent_at || msg.created_at || new Date().toISOString();
                            const key = dateStr.substring(0, 10);
                            if (!groups[key]) {
                                groups[key] = [];
                            }
                            groups[key].push(msg);
                        });
                        return groups;
                    },

                    selectedApprovedTemplate() {
                        if (! this.approvedTemplates.length) {
                            return null;
                        }

                        return this.approvedTemplates.find(t => t.id === this.selectedTemplateId)
                            || this.approvedTemplates[0]
                            || null;
                    },

                    chatTemplateRequirements() {
                        const reqs = {
                            headerMedia: null,
                            headerVars: [],
                            bodyVars: [],
                            buttons: [],
                        };

                        const components = this.selectedApprovedTemplate?.components;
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
                                    const keys = this.extractChatPlaceholderKeys(comp?.text || '');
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
                                const keys = this.extractChatPlaceholderKeys(comp?.text || '');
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
                                            label: `Offer / Coupon Code (Button #${index + 1})`,
                                            placeholder: rawExample ? `e.g. ${rawExample}` : 'Enter offer code',
                                            defaultValue: String(rawExample || ''),
                                        });
                                    } else if (btnType === 'URL' && this.extractChatPlaceholderKeys(btn?.url || '').length) {
                                        reqs.buttons.push({
                                            index: indexKey,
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

                    hasChatTemplateParameters() {
                        const r = this.chatTemplateRequirements;
                        return Boolean(
                            r.headerMedia
                            || r.headerVars.length
                            || r.bodyVars.length
                            || r.buttons.length
                        );
                    },

                    chatTemplatePreviewHeader() {
                        const tpl = this.selectedApprovedTemplate;
                        if (! tpl || ! Array.isArray(tpl.components)) {
                            return '';
                        }

                        const hdr = tpl.components.find(c => String(c?.type || '').toUpperCase() === 'HEADER');
                        if (! hdr) return '';

                        const format = String(hdr?.format || '').toUpperCase();
                        if (['IMAGE', 'VIDEO', 'DOCUMENT'].includes(format)) {
                            const filename = this.chatTemplateParams.header.filename || this.chatTemplateParams.header.link;
                            return filename ? `[${format}: ${filename}]` : `[${format} Header]`;
                        }

                        if (format === 'TEXT') {
                            return this.substituteChatPreview(hdr?.text || '', this.chatTemplateParams.header.variables || {});
                        }

                        return '';
                    },

                    chatTemplatePreviewBody() {
                        const body = this.selectedApprovedTemplate?.body || '';
                        return this.substituteChatPreview(body, this.chatTemplateParams.body || {});
                    },

                    isNewChatPhoneInvalid() {
                        if (this.templateModalMode !== 'new') return false;
                        const digits = (this.newChatNumber || '').replace(/\D/g, '');
                        if (this.newChatCountryCode === '91') {
                            return digits.length !== 10;
                        }
                        if (this.newChatCountryCode === 'custom') {
                            const customCode = (this.newChatCustomCode || '').replace(/\D/g, '');
                            return ! customCode || digits.length < 5 || digits.length > 15;
                        }
                        return digits.length < 5 || digits.length > 15;
                    },

                    isTemplateModalSubmitDisabled() {
                        if (this.isSending || this.isUploadingChatHeaderMedia) return true;
                        if (this.isNewChatPhoneInvalid) return true;

                        const tpl = this.selectedApprovedTemplate;
                        if (tpl) {
                            const reqs = this.chatTemplateRequirements;
                            if (reqs.headerMedia && ! this.chatTemplateParams.header.media_id && ! (this.chatTemplateParams.header.link || '').trim()) {
                                return true;
                            }
                            if (reqs.headerVars.some(item => ! (this.chatTemplateParams.header.variables?.[item.key] || '').trim())) {
                                return true;
                            }
                            if (reqs.bodyVars.some(item => ! (this.chatTemplateParams.body?.[item.key] || '').trim())) {
                                return true;
                            }
                            if (reqs.buttons.some(btn => ! (this.chatTemplateParams.buttons?.[btn.index] || '').trim())) {
                                return true;
                            }
                            return false;
                        }

                        return ! (this.manualTemplateName || '').trim();
                    }
                },

                    mounted() {
                        this.fetchConversations();
                        this.pollInterval = setInterval(() => {
                            this.refreshActiveThread();
                        }, 4000);

                        window.addEventListener('open-new-whatsapp-modal', () => {
                            this.openTemplateModal('new');
                        });

                        if ('Notification' in window && Notification.permission === 'default') {
                            Notification.requestPermission();
                        }
                    },

                    unmounted() {
                        if (this.pollInterval) {
                            clearInterval(this.pollInterval);
                        }
                    },

                    methods: {
                        playNotificationSound() {
                            if (!this.soundEnabled) return;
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
                                osc.frequency.setValueAtTime(880.00, ctx.currentTime + 0.08); // A5

                                gain.gain.setValueAtTime(0.25, ctx.currentTime);
                                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);

                                osc.connect(gain);
                                gain.connect(ctx.destination);

                                osc.start();
                                osc.stop(ctx.currentTime + 0.35);
                            } catch (e) {}
                        },

                        triggerDesktopNotification(title, body) {
                            if ('Notification' in window && Notification.permission === 'granted') {
                                try {
                                    new Notification(title, {
                                        body: body,
                                        icon: '/favicon.ico',
                                        tag: 'wa-inbound-msg'
                                    });
                                } catch (e) {}
                            }
                        },

                        fetchConversations() {
                            this.isLoadingConversations = true;
                            this.$axios.get("{{ route('admin.whatsapp.index') }}")
                                .then(response => {
                                    this.conversations = response.data.data || [];
                                    this.isLoadingConversations = false;
                                    if (this.conversations.length > 0) {
                                        this.lastTopMsgTimestamp = this.conversations[0]?.last_message_at || null;
                                        const urlPhone = new URLSearchParams(window.location.search).get('phone');
                                        if (urlPhone && ! this.activeConversation) {
                                            const cleanTarget = urlPhone.replace(/\D/g, '').slice(-10);
                                            const matched = this.conversations.find((c) => {
                                                const c10 = String(c.phone_10 || c.phone_number || '').replace(/\D/g, '').slice(-10);
                                                return cleanTarget && c10 === cleanTarget;
                                            });
                                            if (matched) {
                                                this.selectConversation(matched);
                                                return;
                                            }
                                        }
                                        if (!this.activeConversation) {
                                            this.selectConversation(this.conversations[0]);
                                        }
                                    }
                                })
                                .catch(() => {
                                    this.isLoadingConversations = false;
                                });
                        },

                        selectConversation(conv) {
                            this.activeConversation = conv;
                            this.fetchMessages(conv);
                        },

                        fetchMessages(conv) {
                            this.isLoadingMessages = true;
                            const url = conv.lead_id
                                ? "{{ route('admin.whatsapp.thread', ':id') }}".replace(':id', conv.lead_id)
                                : "{{ route('admin.whatsapp.messages') }}?phone=" + encodeURIComponent(conv.phone_number);

                            this.$axios.get(url)
                                .then(response => {
                                    this.messages = response.data.data || [];
                                    this.isLoadingMessages = false;
                                    this.scrollToBottom();
                                })
                                .catch(() => {
                                    this.isLoadingMessages = false;
                                });
                        },

                        refreshActiveThread() {
                            if (!this.activeConversation) return;

                            const url = this.activeConversation.lead_id
                                ? "{{ route('admin.whatsapp.thread', ':id') }}".replace(':id', this.activeConversation.lead_id)
                                : "{{ route('admin.whatsapp.messages') }}?phone=" + encodeURIComponent(this.activeConversation.phone_number);

                            this.$axios.get(url).then(response => {
                                const newMsgs = response.data.data || [];
                                const countChanged = newMsgs.length !== this.messages.length;
                                const statusChanged = newMsgs.some((m, idx) => {
                                    const cur = this.messages[idx];
                                    return !cur || cur.status !== m.status || cur.id !== m.id;
                                });

                                if (newMsgs.length > this.messages.length) {
                                    const latest = newMsgs[newMsgs.length - 1];
                                    if (latest && latest.direction === 'inbound') {
                                        this.playNotificationSound();
                                        this.triggerDesktopNotification(
                                            '💬 WhatsApp from ' + (this.activeConversation.contact_name || this.activeConversation.phone_number),
                                            latest.body || 'New message'
                                        );
                                    }
                                    this.messages = newMsgs;
                                    this.scrollToBottom();
                                    this.fetchConversationsSilent();
                                } else if (countChanged || statusChanged) {
                                    this.messages = newMsgs;
                                    if (countChanged) {
                                        this.scrollToBottom();
                                    }
                                }
                            }).catch(() => {});
                        },

                        fetchConversationsSilent() {
                            this.$axios.get("{{ route('admin.whatsapp.index') }}")
                                .then(response => {
                                    const newConvs = response.data.data || [];
                                    if (newConvs.length > 0) {
                                        const topConv = newConvs[0];
                                        if (this.lastTopMsgTimestamp && topConv.last_message_at && topConv.last_message_at > this.lastTopMsgTimestamp) {
                                            if (topConv.last_message_direction === 'inbound' || !this.activeConversation || this.activeConversation.phone_number !== topConv.phone_number) {
                                                this.playNotificationSound();
                                                this.triggerDesktopNotification(
                                                    '💬 WhatsApp from ' + (topConv.contact_name || topConv.phone_number),
                                                    topConv.last_message || 'New incoming message'
                                                );
                                            }
                                        }
                                        this.lastTopMsgTimestamp = topConv.last_message_at;
                                    }
                                    this.conversations = newConvs;
                                }).catch(() => {});
                        },

                        onFileSelected(e) {
                            const file = e.target.files[0];
                            if (file) {
                                this.selectedFile = file;
                            }
                        },

                        removeSelectedFile() {
                            this.selectedFile = null;
                            if (this.$refs.fileInput) {
                                this.$refs.fileInput.value = '';
                            }
                        },

                        formatFileSize(bytes) {
                            if (!bytes) return '0 B';
                            const k = 1024;
                            const sizes = ['B', 'KB', 'MB', 'GB'];
                            const i = Math.floor(Math.log(bytes) / Math.log(k));
                            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
                        },

                        formatRecordTime(sec) {
                            const m = Math.floor(sec / 60);
                            const s = sec % 60;
                            return `${m}:${s < 10 ? '0' : ''}${s}`;
                        },

                        startRecording() {
                            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                                this.$emitter.emit('add-flash', { type: 'error', message: 'Microphone access is not supported by your browser.' });
                                return;
                            }

                            navigator.mediaDevices.getUserMedia({ audio: true })
                                .then(stream => {
                                    this.isRecording = true;
                                    this.recordSeconds = 0;
                                    this.audioChunks = [];

                                    let options = {};
                                    if (typeof MediaRecorder !== 'undefined') {
                                        if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                                            options = { mimeType: 'audio/webm;codecs=opus' };
                                        } else if (MediaRecorder.isTypeSupported('audio/ogg;codecs=opus')) {
                                            options = { mimeType: 'audio/ogg;codecs=opus' };
                                        }
                                    }

                                    this.mediaRecorder = new MediaRecorder(stream, options);

                                    this.mediaRecorder.ondataavailable = e => {
                                        if (e.data.size > 0) {
                                            this.audioChunks.push(e.data);
                                        }
                                    };

                                    this.mediaRecorder.onstop = () => {
                                        stream.getTracks().forEach(track => track.stop());
                                        if (this.recordTimer) {
                                            clearInterval(this.recordTimer);
                                            this.recordTimer = null;
                                        }
                                    };

                                    this.mediaRecorder.start();
                                    this.recordTimer = setInterval(() => {
                                        this.recordSeconds++;
                                    }, 1000);
                                })
                                .catch(err => {
                                    this.$emitter.emit('add-flash', { type: 'error', message: 'Could not access microphone: ' + err.message });
                                });
                        },

                        cancelRecording() {
                            if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                                this.mediaRecorder.stop();
                            }
                            this.isRecording = false;
                            this.audioChunks = [];
                            this.recordSeconds = 0;
                            if (this.recordTimer) {
                                clearInterval(this.recordTimer);
                                this.recordTimer = null;
                            }
                        },

                        stopAndSendVoiceNote() {
                            if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') return;

                            this.mediaRecorder.onstop = () => {
                                const mimeType = this.mediaRecorder.mimeType || 'audio/webm';
                                const audioBlob = new Blob(this.audioChunks, { type: mimeType });
                                const ext = mimeType.includes('ogg') ? 'ogg' : (mimeType.includes('mp4') ? 'm4a' : 'webm');
                                const voiceFile = new File([audioBlob], `voice_${Date.now()}.${ext}`, { type: mimeType });

                                this.selectedFile = voiceFile;
                                this.isRecording = false;
                                this.audioChunks = [];
                                this.recordSeconds = 0;
                                if (this.recordTimer) {
                                    clearInterval(this.recordTimer);
                                    this.recordTimer = null;
                                }

                                this.sendMessage();
                            };

                            this.mediaRecorder.stop();
                        },

                        sendMessage() {
                            if ((!this.newMessage.trim() && !this.selectedFile) || !this.activeConversation) return;

                            this.isSending = true;
                            const formData = new FormData();
                            if (this.activeConversation.lead_id) {
                                formData.append('lead_id', this.activeConversation.lead_id);
                            }
                            formData.append('to', this.activeConversation.phone_number);
                            formData.append('body', this.newMessage.trim());

                            if (this.selectedFile) {
                                formData.append('file', this.selectedFile);
                                if (this.selectedFile.name && this.selectedFile.name.startsWith('voice_')) {
                                    formData.append('type', 'audio');
                                }
                            }

                            this.$axios.post("{{ route('admin.whatsapp.send') }}", formData, {
                                headers: { 'Content-Type': 'multipart/form-data' }
                            })
                            .then(response => {
                                this.isSending = false;
                                if (response.data.message) {
                                    const sentMsg = response.data.message;
                                    if (sentMsg.media_url || ['image', 'document', 'audio', 'video'].includes(sentMsg.type)) {
                                        sentMsg.media_stream_url = "{{ url('admin/whatsapp/media') }}/" + sentMsg.id;
                                    }
                                    this.messages.push(sentMsg);
                                }
                                this.newMessage = '';
                                this.removeSelectedFile();
                                this.scrollToBottom();
                                this.fetchConversationsSilent();
                            })
                            .catch(error => {
                                this.isSending = false;
                                const msg = error.response && error.response.data && error.response.data.message
                                    ? error.response.data.message
                                    : "Failed to send message.";
                                this.$emitter.emit('add-flash', { type: 'error', message: msg });
                            });
                        },

                    emptyChatTemplateParams() {
                        return {
                            header: { link: '', media_id: '', filename: '', variables: {} },
                            body: {},
                            buttons: {},
                        };
                    },

                    extractChatPlaceholderKeys(text) {
                        const pattern = new RegExp('[{][{]\\s*([a-zA-Z0-9_]+)\\s*[}][}]', 'g');
                        const matches = [...String(text || '').matchAll(pattern)].map(m => m[1]);
                        const unique = [...new Set(matches)];
                        if (unique.length && unique.every(k => /^\d+$/.test(k))) {
                            unique.sort((a, b) => Number(a) - Number(b));
                        }
                        return unique;
                    },

                    formatChatPlaceholder(key) {
                        return '{' + '{' + key + '}' + '}';
                    },

                    substituteChatPreview(text, values) {
                        return String(text || '').replace(new RegExp('[{][{]\\s*([a-zA-Z0-9_]+)\\s*[}][}]', 'g'), (full, key) => {
                            const val = (values?.[key] || '').trim();
                            return val !== '' ? val : full;
                        });
                    },

                    syncChatTemplateParams() {
                        const reqs = this.chatTemplateRequirements;
                        const params = this.emptyChatTemplateParams();

                        for (const item of reqs.headerVars) {
                            params.header.variables[item.key] = item.example || '';
                        }
                        for (const item of reqs.bodyVars) {
                            params.body[item.key] = item.example || '';
                        }
                        for (const btn of reqs.buttons) {
                            params.buttons[btn.index] = btn.defaultValue || '';
                        }

                        this.chatHeaderMediaError = '';
                        this.chatTemplateParams = params;
                    },

                    clearChatHeaderMedia() {
                        this.chatTemplateParams.header.media_id = '';
                        this.chatTemplateParams.header.filename = '';
                        this.chatHeaderMediaError = '';
                    },

                    uploadChatHeaderMedia(event) {
                        const file = event?.target?.files?.[0];
                        if (! file) return;

                        this.isUploadingChatHeaderMedia = true;
                        this.chatHeaderMediaError = '';

                        const formData = new FormData();
                        formData.append('file', file);

                        this.$axios.post("{{ route('admin.whatsapp_broadcast.templates.upload_media') }}", formData, {
                            headers: { 'Content-Type': 'multipart/form-data' },
                        })
                            .then(response => {
                                this.isUploadingChatHeaderMedia = false;
                                this.chatTemplateParams.header.media_id = response.data.media_id || '';
                                this.chatTemplateParams.header.filename = response.data.filename || file.name;
                                this.chatTemplateParams.header.link = '';
                            })
                            .catch(error => {
                                this.isUploadingChatHeaderMedia = false;
                                this.chatHeaderMediaError = this.extractAxiosError(error, 'Failed to upload header media.');
                            })
                            .finally(() => {
                                if (event?.target) event.target.value = '';
                            });
                    },

                    openTemplateModal(mode) {
                        this.templateModalMode = mode;
                        if (this.approvedTemplates.length && ! this.approvedTemplates.some(t => t.id === this.selectedTemplateId)) {
                            this.selectedTemplateId = this.approvedTemplates[0].id;
                        }
                        this.syncChatTemplateParams();
                    },

                    closeTemplateModal() {
                        this.templateModalMode = null;
                        this.chatHeaderMediaError = '';
                    },

                    openSendTemplateModal() {
                        if (! this.activeConversation) return;
                        this.openTemplateModal('existing');
                    },

                    extractAxiosError(error, fallback) {
                        const data = error?.response?.data;
                        if (data?.error && typeof data.error === 'string') {
                            return data.error;
                        }
                        if (data?.errors && typeof data.errors === 'object') {
                            const firstGroup = Object.values(data.errors)[0];
                            if (Array.isArray(firstGroup) && firstGroup[0]) {
                                return firstGroup[0];
                            }
                        }
                        if (typeof data?.message === 'string' && data.message.trim() !== '') {
                            return data.message;
                        }
                        return fallback;
                    },

                    onCountryCodeChange() {
                        if (this.newChatCountryCode === '91') {
                            this.newChatNumber = this.newChatNumber.replace(/\D/g, '').slice(0, 10);
                        }
                    },

                    filterNewChatNumber() {
                        if (this.newChatCountryCode === '91') {
                            this.newChatNumber = this.newChatNumber.replace(/\D/g, '').slice(0, 10);
                        } else {
                            if (this.newChatNumber.startsWith('+')) {
                                this.newChatNumber = '+' + this.newChatNumber.slice(1).replace(/\D/g, '').slice(0, 15);
                            } else {
                                this.newChatNumber = this.newChatNumber.replace(/\D/g, '').slice(0, 15);
                            }
                        }
                    },

                    submitTemplateModal() {
                        const tpl = this.selectedApprovedTemplate;
                        const templateName = tpl ? tpl.name : (this.manualTemplateName || '').trim();
                        const languageCode = tpl ? tpl.language : ((this.manualTemplateLanguage || '').trim() || 'en_US');

                        if (! templateName) {
                            this.$emitter.emit('add-flash', { type: 'error', message: 'Please select an approved template.' });
                            return;
                        }

                        if (this.templateModalMode === 'existing') {
                            if (! this.activeConversation) return;

                            this.isSending = true;
                            const payload = {
                                lead_id: this.activeConversation.lead_id,
                                to: this.activeConversation.phone_number,
                                type: 'template',
                                template_name: templateName,
                                language_code: languageCode,
                                template_params: this.chatTemplateParams,
                            };

                            this.$axios.post("{{ route('admin.whatsapp.send') }}", payload)
                                .then(response => {
                                    this.isSending = false;
                                    this.closeTemplateModal();
                                    if (response.data.message) {
                                        this.messages.push(response.data.message);
                                    }
                                    this.$emitter.emit('add-flash', { type: 'success', message: 'Template sent successfully!' });
                                    this.scrollToBottom();
                                    this.fetchConversationsSilent();
                                })
                                .catch(error => {
                                    this.isSending = false;
                                    this.$emitter.emit('add-flash', {
                                        type: 'error',
                                        message: this.extractAxiosError(error, 'Failed to send template.'),
                                    });
                                });

                            return;
                        }

                        if (! this.newChatNumber.trim()) return;

                        let raw = this.newChatNumber.trim();
                        let countryCode = this.newChatCountryCode === 'custom'
                            ? (this.newChatCustomCode || '').replace(/\D/g, '')
                            : this.newChatCountryCode;

                        let finalTo = raw;
                        if (raw.startsWith('+')) {
                            finalTo = raw.replace(/\D/g, '');
                        } else {
                            const digits = raw.replace(/\D/g, '');
                            if (countryCode && digits.startsWith(countryCode) && digits.length > countryCode.length + 6) {
                                finalTo = digits;
                            } else if (countryCode) {
                                finalTo = countryCode + digits;
                            } else {
                                finalTo = digits;
                            }
                        }

                        if (finalTo.length < 7 || finalTo.length > 15) {
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: 'Please enter a valid mobile number (between 7 and 15 digits including country code).'
                            });
                            return;
                        }

                        this.isSending = true;
                        const payload = {
                            to: finalTo,
                            country_code: countryCode,
                            type: 'template',
                            template_name: templateName,
                            language_code: languageCode,
                            template_params: this.chatTemplateParams,
                        };

                        this.$axios.post("{{ route('admin.whatsapp.send') }}", payload)
                            .then(response => {
                                this.isSending = false;
                                this.closeTemplateModal();
                                this.newChatNumber = '';
                                this.fetchConversations();
                                if (response.data.message) {
                                    this.selectConversation({
                                        phone_number: finalTo,
                                        contact_name: '+' + finalTo,
                                    });
                                }
                                this.$emitter.emit('add-flash', { type: 'success', message: 'Template sent & chat started!' });
                            })
                            .catch(error => {
                                this.isSending = false;
                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: this.extractAxiosError(error, 'Failed to send template.'),
                                });
                            });
                    },

                    scrollToBottom() {
                        this.$nextTick(() => {
                            const container = this.$refs.messagesContainer;
                            if (container) {
                                container.scrollTop = container.scrollHeight;
                            }
                        });
                    },

                    formatDisplayPhone(val) {
                        if (! val) return '';
                        const raw = val.toString().replace(/\D/g, '');
                        const match = raw.match(/^(?:91)*([6-9]\d{9})$/);
                        if (match) {
                            const p10 = match[1];
                            return '+91 ' + p10.slice(0, 5) + ' ' + p10.slice(5);
                        }
                        if (raw.length === 10 && /^[6-9]/.test(raw)) {
                            return '+91 ' + raw.slice(0, 5) + ' ' + raw.slice(5);
                        }
                        return val.toString().startsWith('+') ? val : '+' + raw;
                    },

                    getInitials(name) {
                        if (!name) return 'WA';
                        const str = String(name).trim();
                        if (/^\d+$/.test(str)) {
                            return str.slice(-2);
                        }
                        const parts = str.split(' ');
                        return parts.map(p => p[0]).join('').substring(0, 2).toUpperCase();
                    },

                    formatTime(dateStr) {
                        if (!dateStr) return '';
                        const date = new Date(dateStr);
                        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    },

                    formatDateHeader(dateStr) {
                        if (!dateStr) return 'TODAY';
                        const today = new Date().toISOString().substring(0, 10);
                        const yesterday = new Date(Date.now() - 86400000).toISOString().substring(0, 10);
                        if (dateStr === today) return 'TODAY';
                        if (dateStr === yesterday) return 'YESTERDAY';
                        const d = new Date(dateStr);
                        return d.toLocaleDateString([], { day: 'numeric', month: 'short', year: 'numeric' });
                    },

                    formatFullDateTime(dateStr) {
                        if (!dateStr) return '';
                        const d = new Date(dateStr);
                        return d.toLocaleDateString([], { day: 'numeric', month: 'short', year: 'numeric' }) + ', ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    },

                    openMedia(url) {
                        window.open(url, '_blank');
                    },

                    openLightbox(url, caption) {
                        window.open(url, '_blank');
                    },

                    handleImageError(id) {
                        this.imageErrors[id] = true;
                    },

                    retryImage(id) {
                        delete this.imageErrors[id];
                        this.$forceUpdate();
                    }
                }
            });
        </script>
    @endPushOnce
</x-admin::layouts>
