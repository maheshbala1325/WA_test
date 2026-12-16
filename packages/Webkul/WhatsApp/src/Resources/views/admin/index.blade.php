<x-admin::layouts>
    <x-slot:title>
        @lang('whatsapp::app.chat.title')
    </x-slot>

    <div class="flex flex-col gap-3">
        <!-- Top Header Bar -->
        <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white px-5 py-3 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-2xl text-white shadow-sm">
                    <span class="icon-mail"></span>
                </div>

                <div>
                    <div class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span>WhatsApp Business Messenger</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ config('whatsapp.phone_number_id') && config('whatsapp.access_token') ? 'Meta credentials configured' : 'Meta credentials required' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Two-way customer conversations & auto-lead capture
                    </p>
                </div>
            </div>

            <!-- Start New Chat & Settings Buttons -->
            <div class="flex items-center gap-2">
                @if (bouncer()->hasPermission('whatsapp.settings'))
                    <a
                        href="{{ route('admin.whatsapp.settings.edit') }}"
                        class="secondary-button flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold"
                    >
                        <span>Settings</span>
                    </a>
                @endif

                <button
                    type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-new-whatsapp-modal'))"
                    class="primary-button !bg-emerald-600 hover:!bg-emerald-700 flex items-center gap-1.5 text-xs px-4 py-2 font-semibold shadow-sm"
                >
                    <span class="icon-plus"></span>
                    <span>Start New Chat</span>
                </button>
            </div>
        </div>

        <!-- Main Messenger App Container -->
        <v-whatsapp-messenger>
            <div class="flex h-[calc(100vh-190px)] items-center justify-center rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-col items-center gap-2 text-gray-400">
                    <span class="icon-mail text-3xl"></span>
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
            <div style="height: calc(100vh - 180px); display: flex; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);" class="dark:border-gray-800 dark:bg-gray-900">
                
                <!-- Left Sidebar: Contact List -->
                <div style="width: 360px; min-width: 300px; max-width: 380px; border-right: 1px solid #e5e7eb; display: flex; flex-direction: column; background: #f9fafb;" class="dark:border-gray-800 dark:bg-gray-900/80">
                    <!-- Search Box -->
                    <div style="padding: 12px; border-bottom: 1px solid #e5e7eb; background: #ffffff;" class="dark:border-gray-800 dark:bg-gray-900">
                        <input
                            type="text"
                            v-model="searchTerm"
                            placeholder="Search contacts or numbers..."
                            style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #f3f4f6;"
                            class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </div>

                    <!-- Contact Items -->
                    <div style="flex: 1; overflow-y: auto;">
                        <template v-if="isLoadingConversations">
                            <div style="padding: 16px; display: flex; flex-direction: column; gap: 12px;">
                                <div v-for="n in 3" style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #e5e7eb;"></div>
                                    <div style="flex: 1;">
                                        <div style="height: 14px; width: 60%; background: #e5e7eb; border-radius: 4px; margin-bottom: 6px;"></div>
                                        <div style="height: 10px; width: 40%; background: #e5e7eb; border-radius: 4px;"></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="filteredConversations.length === 0">
                            <div style="padding: 32px 16px; text-align: center; color: #9ca3af;">
                                <span class="icon-mail text-3xl mb-2" style="display: inline-block;"></span>
                                <p style="font-size: 13px; font-weight: 500;">No conversations yet</p>
                                <p style="font-size: 11px; margin-top: 4px;">Click "Start New Chat" above.</p>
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
                                    gap: '12px',
                                    padding: '12px 14px',
                                    cursor: 'pointer',
                                    borderBottom: '1px solid #f3f4f6',
                                    backgroundColor: activeConversation && activeConversation.phone_number === conv.phone_number ? '#ffffff' : 'transparent',
                                    borderLeft: activeConversation && activeConversation.phone_number === conv.phone_number ? '4px solid #10b981' : '4px solid transparent'
                                }"
                                class="hover:bg-gray-100/70 dark:hover:bg-gray-800"
                            >
                                <div style="width: 44px; height: 44px; border-radius: 50%; background: #d1fae5; color: #065f46; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; flex-shrink: 0;">
                                    @{{ getInitials(conv.contact_name || conv.phone_number) }}
                                </div>

                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 13px; font-weight: 600; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" class="dark:text-white">
                                            @{{ conv.contact_name }}
                                        </span>
                                        <span style="font-size: 10px; color: #9ca3af; flex-shrink: 0;">
                                            @{{ conv.last_time }}
                                        </span>
                                    </div>

                                    <p style="font-size: 12px; color: #6b7280; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;" class="dark:text-gray-400">
                                        <span v-if="conv.direction === 'outbound'" style="color: #9ca3af;">You: </span>
                                        @{{ conv.last_message || '[Media]' }}
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Right Side: Active Chat Stream -->
                <div style="flex: 1; display: flex; flex-direction: column; background: #ffffff; min-width: 0;" class="dark:bg-gray-900">
                    <template v-if="activeConversation">
                        <!-- Chat Header -->
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 20px; border-bottom: 1px solid #e5e7eb; background: #f9fafb;" class="dark:border-gray-800 dark:bg-gray-900">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 40px; height: 40px; border-radius: 50%; background: #10b981; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                                    @{{ getInitials(activeConversation.contact_name || activeConversation.phone_number) }}
                                </div>

                                <div>
                                    <div style="font-size: 14px; font-weight: 700; color: #111827; display: flex; align-items: center; gap: 6px;" class="dark:text-white">
                                        <span>@{{ activeConversation.contact_name }}</span>
                                        @if (bouncer()->hasPermission('whatsapp.chat'))
                                            <a v-if="activeConversation.lead_id" class="text-brandColor underline"
                                                :href="'{{ route('admin.leads.view', ':id') }}'.replace(':id', activeConversation.lead_id)">
                                                Open lead
                                            </a>
                                        @endif
                                        <span v-if="activeConversation.phone_number && activeConversation.contact_name !== activeConversation.phone_number" style="font-size: 12px; font-weight: 400; color: #6b7280;">
                                            (@{{ formatDisplayPhone(activeConversation.phone_number) }})
                                        </span>
                                    </div>
                                    <div style="font-size: 11px; color: #10b981; font-weight: 600; display: flex; align-items: center; gap: 4px;">
                                        <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span>
                                        WhatsApp Business Active
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; align-items: center; gap: 8px;">
                                <button
                                    type="button"
                                    @click="openSendTemplateModal"
                                    :disabled="isSending"
                                    class="secondary-button text-xs py-1.5 px-3 flex items-center gap-1 border border-emerald-300 text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-300"
                                    title="Send approved WhatsApp template"
                                >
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
                        <div v-else style="padding: 10px 16px; border-top: 1px solid #e5e7eb; background: #f9fafb;" class="dark:border-gray-800 dark:bg-gray-900">
                            <form @submit.prevent="sendMessage" style="display: flex; align-items: center; gap: 8px;">
                                <!-- Attachment Button -->
                                <label
                                    style="display: flex; height: 36px; width: 36px; cursor: pointer; align-items: center; justify-content: center; border-radius: 50%; color: #6b7280; background: #f3f4f6; transition: all 0.15s ease;"
                                    title="Attach File, Image, PDF, Document, Audio, Video"
                                >
                                    <span style="font-size: 18px;">📎</span>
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
                                    style="flex: 1; padding: 10px 16px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 20px; outline: none; background: #ffffff;"
                                    class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />

                                <!-- Voice Record Button -->
                                <button
                                    type="button"
                                    @click="startRecording"
                                    :disabled="isSending"
                                    style="display: flex; height: 36px; width: 36px; cursor: pointer; align-items: center; justify-content: center; border-radius: 50%; color: #374151; background: #f3f4f6; border: none; transition: all 0.15s ease;"
                                    title="Record Voice Note"
                                >
                                    <span style="font-size: 18px;">🎙️</span>
                                </button>

                                <!-- Send Button -->
                                <button
                                    type="submit"
                                    :disabled="(!newMessage.trim() && !selectedFile) || isSending"
                                    class="primary-button !bg-emerald-600 hover:!bg-emerald-700 disabled:opacity-50"
                                    style="padding: 9px 18px; font-size: 13px; font-weight: 600; border-radius: 20px;"
                                >
                                    <span v-if="isSending">⏳</span>
                                    <span v-else>Send 🚀</span>
                                </button>
                            </form>
                        </div>
                    </template>

                    <template v-else>
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 32px; text-align: center; color: #9ca3af;">
                            <div style="width: 64px; height: 64px; border-radius: 16px; background: #ecfdf5; color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 12px;">
                                <span class="icon-mail"></span>
                            </div>
                            <h3 style="font-size: 16px; font-weight: 700; color: #374151; margin-bottom: 4px;">WhatsApp Web Chat</h3>
                            <p style="font-size: 12px; color: #9ca3af; max-width: 320px;">Select a conversation from the left to view message history and send messages.</p>
                        </div>
                    </template>
                </div>

                <!-- Clean Centered Modal for Starting a New Chat -->
                <div
                    v-if="showNewChatModal"
                    style="position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.5); display: flex; align-items: center; justify-content: center; padding: 16px;"
                    @click.self="showNewChatModal = false"
                >
                    <div style="width: 100%; max-width: 460px; background: #ffffff; border-radius: 12px; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #e5e7eb;" class="dark:bg-gray-900 dark:border-gray-800">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; background: #ecfdf5; color: #10b981; font-size: 14px;">💬</span>
                                <h3 style="font-size: 16px; font-weight: 700; color: #111827;" class="dark:text-white">Start New WhatsApp Chat</h3>
                            </div>
                            <button @click="showNewChatModal = false" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #9ca3af; line-height: 1;">&times;</button>
                        </div>

                        <!-- Policy Info Banner -->
                        <div style="margin-bottom: 16px; padding: 10px 12px; border-radius: 8px; background: #f0fdf4; border: 1px solid #bbf7d0; font-size: 12px; color: #166534; line-height: 1.4;" class="dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300">
                            <strong>💡 Meta Cloud API:</strong> New chats must start with an approved Template. Once the customer replies, 24h two-way conversation is unlocked.
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;" class="dark:text-gray-300">Customer Mobile Number:</label>
                                <div style="display: flex; gap: 8px;">
                                    <select
                                        v-model="newChatCountryCode"
                                        @change="onCountryCodeChange"
                                        style="width: 155px; padding: 9px 8px; font-size: 12px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #ffffff; cursor: pointer; flex-shrink: 0;"
                                        class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                    >
                                        <option value="91">🇮🇳 India (+91)</option>
                                        <option value="971">🇦🇪 UAE (+971)</option>
                                        <option value="1">🇺🇸 USA / Canada (+1)</option>
                                        <option value="44">🇬🇧 UK (+44)</option>
                                        <option value="65">🇸🇬 Singapore (+65)</option>
                                        <option value="60">🇲🇾 Malaysia (+60)</option>
                                        <option value="61">🇦🇺 Australia (+61)</option>
                                        <option value="966">🇸🇦 Saudi (+966)</option>
                                        <option value="974">🇶🇦 Qatar (+974)</option>
                                        <option value="965">🇰🇼 Kuwait (+965)</option>
                                        <option value="968">🇴🇲 Oman (+968)</option>
                                        <option value="973">🇧🇭 Bahrain (+973)</option>
                                        <option value="49">🇩🇪 Germany (+49)</option>
                                        <option value="33">🇫🇷 France (+33)</option>
                                        <option value="custom">🌐 Other (+...)</option>
                                    </select>
                                    <input
                                        type="text"
                                        v-model="newChatNumber"
                                        :placeholder="newChatCountryCode === '91' ? 'e.g. 9876543210 (10 digits)' : 'e.g. 501234567'"
                                        :maxlength="newChatCountryCode === '91' ? 10 : 15"
                                        @input="filterNewChatNumber"
                                        style="flex: 1; min-width: 0; padding: 9px 12px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #ffffff;"
                                        class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                                <p v-if="newChatCountryCode === '91'" style="margin: 4px 0 0; font-size: 11px;">
                                    <span v-if="newChatNumber.length === 10" style="color: #059669; font-weight: 600;">✓ Valid 10-digit Indian number</span>
                                    <span v-else-if="newChatNumber.length > 0" style="color: #d97706;">@{{ 10 - newChatNumber.length }} more digit@{{ 10 - newChatNumber.length === 1 ? '' : 's' }} required</span>
                                    <span v-else style="color: #6b7280;">Requires exactly 10 digits</span>
                                </p>
                                <div v-if="newChatCountryCode === 'custom'" style="margin-top: 6px;">
                                    <input
                                        type="text"
                                        v-model="newChatCustomCode"
                                        placeholder="Enter country code digits (e.g. 81 for Japan)"
                                        maxlength="5"
                                        style="width: 100%; padding: 7px 10px; font-size: 12px; border: 1px solid #d1d5db; border-radius: 6px; outline: none; background: #ffffff;"
                                        class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;" class="dark:text-gray-300">Template Name:</label>
                                <input
                                    type="text"
                                    v-model="newChatTemplate"
                                    placeholder="welcome_lead"
                                    style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #ffffff;"
                                    class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                                <div style="display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; align-items: center;">
                                    <span style="font-size: 11px; color: #6b7280;">Quick picks:</span>
                                    <button
                                        type="button"
                                        @click="newChatTemplate = 'welcome_lead'"
                                        style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; padding: 1px 6px; border-radius: 4px; cursor: pointer;"
                                        >welcome_lead</button>
                                    <button
                                        type="button"
                                        @click="newChatTemplate = 'crm_connect'"
                                        style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 11px; padding: 1px 6px; border-radius: 4px; cursor: pointer;"
                                        >crm_connect</button>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 22px; display: flex; justify-content: flex-end; gap: 8px;">
                            <button
                                type="button"
                                @click="showNewChatModal = false"
                                class="secondary-button text-xs py-2 px-4"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="startNewChat"
                                :disabled="isNewChatSendDisabled"
                                class="primary-button !bg-emerald-600 hover:!bg-emerald-700 text-xs py-2 px-4 font-semibold disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="isSending">Sending...</span>
                                <span v-else>Send Template & Start Chat</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Send Template to Active Conversation Modal -->
                <div
                    v-if="showSendTemplateModal"
                    style="position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.5); padding: 16px;"
                    @click.self="showSendTemplateModal = false"
                >
                    <div style="width: 100%; max-width: 440px; background: #ffffff; border-radius: 16px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);" class="dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 20px;">📑</span>
                                <h3 style="font-size: 16px; font-weight: 700; color: #111827;" class="dark:text-white">Send WhatsApp Template</h3>
                            </div>
                            <button @click="showSendTemplateModal = false" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #9ca3af; line-height: 1;">&times;</button>
                        </div>

                        <div style="margin-bottom: 16px; padding: 10px 12px; border-radius: 8px; background: #f0fdf4; border: 1px solid #bbf7d0; font-size: 12px; color: #166534; line-height: 1.4;" class="dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300">
                            <strong>💡 Note:</strong> If 24 hours have passed since the customer's last message, sending an approved Meta Template is required to re-open the conversation.
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;" class="dark:text-gray-300">Recipient Phone:</label>
                                <input
                                    type="text"
                                    :value="activeConversation?.phone_number"
                                    disabled
                                    style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb; color: #6b7280;"
                                    class="dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                                />
                            </div>

                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;" class="dark:text-gray-300">Template Name:</label>
                                <input
                                    type="text"
                                    v-model="templateToSend"
                                    placeholder="e.g. welcome_lead or crm_connect"
                                    style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #ffffff;"
                                    class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                                <div style="display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; align-items: center;">
                                    <span style="font-size: 11px; color: #6b7280;">Quick picks:</span>
                                    <button
                                        type="button"
                                        @click="templateToSend = 'welcome_lead'"
                                        style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; padding: 1px 6px; border-radius: 4px; cursor: pointer;"
                                    >welcome_lead</button>
                                    <button
                                        type="button"
                                        @click="templateToSend = 'crm_connect'"
                                        style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 11px; padding: 1px 6px; border-radius: 4px; cursor: pointer;"
                                    >crm_connect</button>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 22px; display: flex; justify-content: flex-end; gap: 8px;">
                            <button
                                type="button"
                                @click="showSendTemplateModal = false"
                                class="secondary-button text-xs py-2 px-4"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="confirmSendTemplate"
                                :disabled="isSending || !templateToSend.trim()"
                                class="primary-button !bg-emerald-600 hover:!bg-emerald-700 text-xs py-2 px-4 font-semibold"
                            >
                                <span v-if="isSending">Sending...</span>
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
                        showNewChatModal: false,
                        newChatCountryCode: '91',
                        newChatCustomCode: '',
                        newChatNumber: '',
                        newChatTemplate: 'welcome_lead',
                        showSendTemplateModal: false,
                        templateToSend: 'welcome_lead',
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

                    isNewChatSendDisabled() {
                        if (this.isSending) return true;
                        const digits = (this.newChatNumber || '').replace(/\D/g, '');
                        if (this.newChatCountryCode === '91') {
                            return digits.length !== 10;
                        }
                        if (this.newChatCountryCode === 'custom') {
                            const customCode = (this.newChatCustomCode || '').replace(/\D/g, '');
                            return !customCode || digits.length < 5 || digits.length > 15;
                        }
                        return digits.length < 5 || digits.length > 15;
                    }
                },

                    mounted() {
                        this.fetchConversations();
                        this.pollInterval = setInterval(() => {
                            this.refreshActiveThread();
                        }, 4000);

                        window.addEventListener('open-new-whatsapp-modal', () => {
                            this.showNewChatModal = true;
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

                    openSendTemplateModal() {
                        if (!this.activeConversation) return;
                        this.templateToSend = 'welcome_lead';
                        this.showSendTemplateModal = true;
                    },

                    confirmSendTemplate() {
                        if (!this.activeConversation || !this.templateToSend.trim()) return;

                        this.isSending = true;
                        const payload = {
                            lead_id: this.activeConversation.lead_id,
                            to: this.activeConversation.phone_number,
                            type: 'template',
                            template_name: this.templateToSend.trim(),
                        };

                        this.$axios.post("{{ route('admin.whatsapp.send') }}", payload)
                            .then(response => {
                                this.isSending = false;
                                this.showSendTemplateModal = false;
                                if (response.data.message) {
                                    this.messages.push(response.data.message);
                                }
                                this.$emitter.emit('add-flash', { type: 'success', message: 'Template sent successfully!' });
                                this.scrollToBottom();
                                this.fetchConversationsSilent();
                            })
                            .catch(error => {
                                this.isSending = false;
                                const msg = error.response && error.response.data && error.response.data.message
                                    ? error.response.data.message
                                    : "Failed to send template.";
                                this.$emitter.emit('add-flash', { type: 'error', message: msg });
                            });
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

                    startNewChat() {
                        if (!this.newChatNumber.trim()) return;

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
                            template_name: (this.newChatTemplate || 'hello_world').trim(),
                        };

                        this.$axios.post("{{ route('admin.whatsapp.send') }}", payload)
                            .then(response => {
                                this.isSending = false;
                                this.showNewChatModal = false;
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
                                const msg = error.response && error.response.data && error.response.data.message
                                    ? error.response.data.message
                                    : "Failed to send template.";
                                this.$emitter.emit('add-flash', { type: 'error', message: msg });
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
