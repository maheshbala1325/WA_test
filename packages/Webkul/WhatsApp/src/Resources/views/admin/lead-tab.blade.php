@php
    $contactNumber = '';
    if (! empty($lead->person?->contact_numbers) && is_iterable($lead->person->contact_numbers)) {
        foreach ($lead->person->contact_numbers as $c) {
            $val = ! empty($c['value']) ? $c['value'] : (is_string($c) ? $c : '');
            if (! empty($val)) {
                $clean = ltrim(preg_replace('/\D/', '', (string) $val), '0');
                if (preg_match('/^(?:91)*([6-9]\d{9})$/', $clean, $m)) {
                    $contactNumber = $m[1];
                } elseif (strlen($clean) === 10) {
                    $contactNumber = $clean;
                } else {
                    $contactNumber = $val;
                }
                break;
            }
        }
    }
@endphp

<v-lead-whatsapp-chat
    :lead-id="{{ $lead->id }}"
    :initial-phone='@json($contactNumber)'
    :contact-name='@json($lead->person?->name ?? $lead->title)'
></v-lead-whatsapp-chat>

@pushOnce('scripts')
    <script type="text/x-template" id="v-lead-whatsapp-chat-template">
        <div 
            class="relative overflow-hidden rounded-b-md" 
            style="display: flex; flex-direction: column; height: 100%; min-height: calc(100vh - 190px); background-color: #efeae2;"
        >
            
            <!-- WhatsApp Chat Header -->
            <div class="flex items-center justify-between border-b border-gray-200 bg-[#f0f2f5] px-4 py-2.5 dark:border-gray-800 dark:bg-[#202c33] shrink-0" style="flex-shrink: 0;">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-[#00a884] font-bold text-white shadow-sm text-xs">
                        @{{ getInitials(contactName || phoneNumber) }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-xs text-gray-900 dark:text-white">@{{ contactName || 'Lead Contact' }}</h4>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[10px] font-semibold text-emerald-800 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#00a884] animate-pulse"></span>
                                WhatsApp Cloud
                            </span>
                        </div>
                        <div class="flex items-center gap-1 text-[11px] text-gray-600 dark:text-gray-400">
                            <span>Phone:</span>
                            <input
                                v-if="isEditingPhone || !phoneNumber"
                                type="text"
                                v-model="phoneNumber"
                                placeholder="e.g. 9876543210 or +971..."
                                maxlength="16"
                                class="rounded border border-gray-300 bg-white px-1.5 py-0.5 text-[11px] text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                @blur="isEditingPhone = false"
                                @keyup.enter="isEditingPhone = false"
                            />
                            <span v-else class="font-medium text-gray-800 dark:text-gray-200">@{{ formatHeaderPhone(phoneNumber) }}</span>
                            <button
                                type="button"
                                @click="isEditingPhone = !isEditingPhone"
                                class="text-[#00a884] text-[10px] hover:underline font-semibold"
                                title="Edit Phone Number"
                            >
                                @{{ isEditingPhone ? 'Done' : '✏️' }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="sendTemplateModal = true"
                        class="inline-flex items-center gap-1 rounded-lg border border-[#00a884] bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#00a884] hover:bg-emerald-100 dark:bg-emerald-950/40 dark:border-emerald-700 dark:text-emerald-300 transition"
                        title="Send Approved Template Message"
                    >
                        <span>📑 Send Template</span>
                    </button>
                    <button
                        type="button"
                        @click="fetchMessages"
                        :disabled="isLoading"
                        class="rounded-full p-1.5 text-gray-600 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800 transition"
                        title="Refresh Conversation"
                    >
                        <span class="icon-refresh text-base" :class="{'animate-spin': isLoading}"></span>
                    </button>
                </div>
            </div>

            <!-- Messages Stream Container -->
            <div
                ref="messagesContainer"
                @scroll="handleScroll"
                style="display: flex; flex-direction: column; flex: 1 1 0%; min-height: 0; overflow-y: auto; background-color: #efeae2; background-image: radial-gradient(rgba(17, 27, 33, 0.08) 1.5px, transparent 1.5px), radial-gradient(rgba(0, 168, 132, 0.06) 1.5px, #efeae2 1.5px); background-size: 24px 24px; background-position: 0 0, 12px 12px; padding: 18px 24px;"
            >
                <div v-if="isLoading && !messages.length" class="flex items-center justify-center h-48 text-gray-500 text-xs">
                    <span class="animate-spin text-xl mr-2">⏳</span> Loading conversation history...
                </div>

                <div v-else-if="!messages.length" class="flex flex-col items-center justify-center h-48 text-center text-gray-500 p-4">
                    <div class="h-10 w-10 rounded-full bg-emerald-100 dark:bg-emerald-950 text-[#00a884] flex items-center justify-center text-xl mb-2">
                        💬
                    </div>
                    <p class="font-bold text-xs text-gray-800 dark:text-gray-200">No WhatsApp messages yet</p>
                    <p class="text-[11px] text-gray-500 max-w-xs mt-1">Start chatting with this lead or send an initial template.</p>
                </div>

                <!-- Grouped Messages with Date Dividers -->
                <template v-for="(group, dateKey) in groupedMessages" :key="dateKey">
                    <!-- Date Separator Pill -->
                    <div class="flex justify-center my-2">
                        <span style="background: rgba(255, 255, 255, 0.94); backdrop-filter: blur(4px); box-shadow: 0 1px 2px rgba(11, 20, 26, 0.1); border-radius: 8px; padding: 3px 12px; font-size: 11px; font-weight: 700; color: #54656f; text-transform: uppercase; letter-spacing: 0.3px;">
                            @{{ formatDateHeader(dateKey) }}
                        </span>
                    </div>

                    <!-- Chat Bubble Items -->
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
                            <!-- Compact Image Thumbnail -->
                            <div v-if="msg.type === 'image'" class="mb-1 overflow-hidden rounded-xl bg-black/5 cursor-pointer shadow-sm" style="max-width: 240px; max-height: 180px;">
                                <template v-if="!imageErrors[msg.id]">
                                    <img
                                        :src="msg.media_stream_url || msg.media_url"
                                        alt="Image"
                                        style="width: 240px; height: 160px; object-fit: cover; border-radius: 10px;"
                                        class="hover:opacity-95 transition"
                                        @click="openLightbox(msg.media_stream_url || msg.media_url, msg.body)"
                                        v-on:error="handleImageError(msg.id)"
                                        loading="lazy"
                                    />
                                </template>
                                <div v-else class="p-3 text-center" style="width: 220px;">
                                    <span class="text-xl block mb-1">🖼️</span>
                                    <p class="text-[11px] text-gray-700 dark:text-gray-300 font-semibold truncate">@{{ msg.body || 'Image Attachment' }}</p>
                                    <button
                                        type="button"
                                        @click="retryImage(msg.id)"
                                        class="mt-1 text-[11px] text-[#00a884] font-bold hover:underline"
                                    >
                                        🔄 Retry
                                    </button>
                                </div>
                            </div>

                            <!-- Document / File Attachment Preview -->
                            <div v-else-if="msg.type === 'document'" class="mb-1 p-2 rounded-xl bg-white/90 dark:bg-black/20 flex items-center justify-between gap-3 min-w-[220px] max-w-[280px] border border-black/10 dark:border-white/10 shadow-sm">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#00a884] text-white font-bold text-[11px] uppercase shrink-0 shadow-sm">
                                        @{{ getFileExt(msg.body || msg.media_url) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-xs text-gray-900 dark:text-white" :title="msg.body || 'Document'">@{{ msg.body || 'Document' }}</p>
                                        <span class="text-[9px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Document</span>
                                    </div>
                                </div>
                                <a
                                    :href="msg.media_stream_url || msg.media_url"
                                    target="_blank"
                                    download
                                    class="shrink-0 inline-flex items-center gap-1 rounded-lg bg-[#00a884] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#008f6f] shadow-sm transition"
                                >
                                    <span>⬇</span> Download
                                </a>
                            </div>

                            <!-- WhatsApp Voice Note Audio Bubble with Green Mic Symbol -->
                            <div v-else-if="msg.type === 'audio' || (msg.type === 'video' && ((msg.body && msg.body.includes('voice_')) || (msg.media_url && msg.media_url.includes('voice_'))))" style="display: flex; align-items: center; gap: 10px; min-width: 260px; max-width: 320px; padding: 4px 2px; margin-bottom: 4px;">
                                <!-- Voice Note Microphone Badge -->
                                <div style="width: 38px; height: 38px; border-radius: 50%; background-color: #00a884; display: flex; align-items: center; justify-content: center; color: #ffffff; font-size: 18px; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.15);" title="Voice Note">
                                    🎙️
                                </div>

                                <!-- Audio Player -->
                                <div style="flex: 1; min-width: 0;">
                                    <audio controls style="width: 100%; height: 32px; outline: none; border-radius: 20px; background: transparent;">
                                        <source :src="msg.media_stream_url || msg.media_url" />
                                        Your browser does not support audio.
                                    </audio>
                                </div>
                            </div>

                            <!-- Video Attachment Preview -->
                            <div v-else-if="msg.type === 'video'" class="mb-1 overflow-hidden rounded-xl bg-black min-w-[220px] max-w-[260px]">
                                <video controls class="max-h-48 w-full rounded-xl">
                                    <source :src="msg.media_stream_url || msg.media_url" />
                                    Your browser does not support video.
                                </video>
                            </div>

                            <!-- Text Message Body -->
                            <p
                                v-if="msg.body && (msg.type === 'text' || msg.type === 'template' || (msg.type === 'image' && msg.body !== msg.media_url && !msg.body.startsWith('http')))"
                                style="white-space: pre-wrap; word-break: break-word; line-height: 1.45; font-size: 13px; font-weight: 500; margin: 0; color: #111b21;"
                            >
                                @{{ msg.body }}
                            </p>

                            <!-- Timestamp & Status Checkmarks -->
                            <div style="margin-top: 3px; display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 10px; color: #667781;">
                                <span :title="formatFullDateTime(msg.sent_at || msg.created_at)" style="cursor: help;">@{{ formatTime(msg.sent_at || msg.created_at) }}</span>
                                <span v-if="msg.direction === 'outbound'" style="display: inline-flex; align-items: center; margin-left: 2px;">
                                    <!-- Double Blue Tick (Read) -->
                                    <span 
                                        v-if="msg.status === 'read'" 
                                        style="color: #53bdeb; font-weight: 900; font-size: 11px; letter-spacing: -2px; display: inline-block;" 
                                        title="Read"
                                    >
                                        ✓✓
                                    </span>

                                    <!-- Double Grey Tick (Delivered) -->
                                    <span 
                                        v-else-if="msg.status === 'delivered'" 
                                        style="color: #8696a0; font-weight: 900; font-size: 11px; letter-spacing: -2px; display: inline-block;" 
                                        title="Delivered"
                                    >
                                        ✓✓
                                    </span>

                                    <!-- Single Grey Tick (Sent) -->
                                    <span 
                                        v-else-if="msg.status === 'sent'" 
                                        style="color: #8696a0; font-weight: 700; font-size: 11px; display: inline-block;" 
                                        title="Sent"
                                    >
                                        ✓
                                    </span>

                                    <!-- Failed -->
                                    <span 
                                        v-else-if="msg.status === 'failed'" 
                                        style="color: #ef4444; font-weight: 900; font-size: 11px;" 
                                        title="Failed"
                                    >
                                        !
                                    </span>

                                    <!-- Pending Clock -->
                                    <span v-else style="color: #8696a0; font-size: 10px;" title="Sending...">⏳</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Floating "New Message" Indicator -->
            <button
                v-if="showScrollToBottom"
                type="button"
                @click="scrollToBottomSmooth"
                class="absolute bottom-16 right-4 z-20 flex items-center gap-1 rounded-full bg-[#00a884] px-3 py-1 text-xs font-bold text-white shadow-lg hover:bg-[#008f6f] transition"
            >
                <span>↓</span>
                <span>New messages</span>
            </button>

            <!-- Selected Attachment Preview Tray -->
            <div v-if="selectedFile" class="flex items-center justify-between border-t border-emerald-200 bg-emerald-50 px-3 py-1.5 dark:border-emerald-800 dark:bg-emerald-950/60 text-xs text-emerald-900 dark:text-emerald-200 shrink-0">
                <div class="flex items-center gap-2 truncate">
                    <span class="text-sm">📎</span>
                    <span class="font-bold truncate">@{{ selectedFile.name }}</span>
                    <span class="text-gray-500 dark:text-gray-400 text-[11px]">(@{{ formatFileSize(selectedFile.size) }})</span>
                </div>
                <button
                    type="button"
                    @click="removeSelectedFile"
                    class="rounded-full bg-emerald-200 hover:bg-emerald-300 dark:bg-emerald-800 p-0.5 text-xs text-emerald-900 dark:text-emerald-100 font-bold"
                >
                    ✕
                </button>
            </div>

            <!-- Voice Recording Live Bar -->
            <div v-if="isRecording" style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-top: 1px solid #fecaca; background: #fff1f2; flex-shrink: 0; z-index: 10;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #ef4444;"></span>
                    <span style="font-size: 12px; font-weight: 700; color: #b91c1c;">Recording Voice Note...</span>
                    <span style="font-size: 11px; font-weight: 800; color: #7f1d1d; background: #fee2e2; padding: 2px 6px; border-radius: 4px;">@{{ formatRecordTime(recordSeconds) }}</span>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <button
                        type="button"
                        @click="cancelRecording"
                        style="border: 1px solid #fca5a5; background: #ffffff; color: #dc2626; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer;"
                    >
                        ✕ Discard
                    </button>
                    <button
                        type="button"
                        @click="stopAndSendVoiceNote"
                        style="border: none; background: #00a884; color: #ffffff; padding: 4px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px;"
                    >
                        <span>✓</span> Send Voice Note
                    </button>
                </div>
            </div>

            <!-- Compact WhatsApp Message Composer (Flush at Bottom) -->
            <div 
                v-else
                class="border-t border-gray-200 bg-[#f0f2f5] dark:border-gray-800 dark:bg-[#202c33]" 
                style="flex-shrink: 0; background-color: #f0f2f5; border-top: 1px solid #e2e8f0; padding: 8px 12px; z-index: 10;"
            >
                <form @submit.prevent="sendMessage" class="flex items-center gap-2 m-0 p-0">
                    <!-- File Attachment Button -->
                    <label
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-gray-500 hover:bg-gray-200 hover:text-[#00a884] dark:text-gray-400 dark:hover:bg-gray-800 transition shrink-0"
                        title="Attach Document, PDF, Image, Video, Audio"
                    >
                        <span class="text-lg">📎</span>
                        <input
                            type="file"
                            ref="fileInput"
                            class="hidden"
                            accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,audio/*,video/*"
                            @change="onFileSelected"
                        />
                    </label>

                    <!-- Textarea Message Input -->
                    <textarea
                        v-model="newMessage"
                        rows="1"
                        placeholder="Type a message... (Press Enter to Send, Shift+Enter for new line)"
                        class="flex-1 rounded-full border-none bg-white px-4 py-2 text-xs leading-tight outline-none focus:ring-1 focus:ring-[#00a884] dark:bg-[#2a3942] dark:text-white resize-none shadow-sm"
                        style="min-height: 36px; max-height: 80px;"
                        @keydown.enter.exact.prevent="sendMessage"
                    ></textarea>

                    <!-- Voice Record Button -->
                    <button
                        type="button"
                        @click="startRecording"
                        :disabled="isSending || !phoneNumber.trim()"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-gray-600 hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800 transition shrink-0"
                        title="Record Voice Note"
                    >
                        <span class="text-base">🎙️</span>
                    </button>

                    <!-- Send Button -->
                    <button
                        type="submit"
                        :disabled="(!newMessage.trim() && !selectedFile) || isSending || !phoneNumber.trim()"
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-[#00a884] text-white hover:bg-[#008f6f] disabled:opacity-40 shadow-sm transition shrink-0"
                        title="Send Message"
                    >
                        <span v-if="isSending" class="animate-spin text-xs">⏳</span>
                        <span v-else class="text-sm">🚀</span>
                    </button>
                </form>
            </div>

            <!-- Full-Screen Image Lightbox Modal -->
            <Teleport to="body">
                <div
                    v-if="lightbox.isOpen"
                    style="position: fixed; inset: 0; z-index: 99999; display: flex; flex-direction: column; align-items: center; justify-content: center; background-color: rgba(0, 0, 0, 0.85); padding: 16px; backdrop-filter: blur(4px);"
                    @click.self="closeLightbox"
                >
                    <div class="relative max-w-4xl max-h-[85vh] flex flex-col items-center">
                        <!-- Top Bar -->
                        <div class="flex w-full items-center justify-between py-2 text-white">
                            <span class="text-xs font-semibold truncate max-w-md">@{{ lightbox.caption || 'Image Preview' }}</span>
                            <div class="flex items-center gap-3">
                                <a
                                    :href="lightbox.url"
                                    target="_blank"
                                    download
                                    class="rounded-lg bg-white/20 px-3 py-1 text-xs font-bold hover:bg-white/30 text-white"
                                >
                                    ⬇ Download
                                </a>
                                <button
                                    type="button"
                                    @click="closeLightbox"
                                    class="rounded-full bg-white/20 p-1.5 text-white hover:bg-white/40 font-bold text-sm"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>

                        <!-- Image Display -->
                        <div class="overflow-hidden rounded-xl shadow-2xl flex items-center justify-center max-h-[75vh]">
                            <img
                                :src="lightbox.url"
                                alt="Full Preview"
                                class="max-h-[75vh] max-w-full object-contain rounded-xl transition duration-200"
                                :style="{ transform: `scale(${lightbox.scale}) rotate(${lightbox.rotate}deg)` }"
                            />
                        </div>

                        <!-- Controls -->
                        <div class="flex items-center gap-2 mt-3 bg-black/60 rounded-full px-4 py-1.5 text-white text-xs">
                            <button type="button" @click="lightbox.scale = Math.max(0.5, lightbox.scale - 0.2)" class="px-2 font-bold hover:text-emerald-400">🔍 -</button>
                            <span>@{{ Math.round(lightbox.scale * 100) }}%</span>
                            <button type="button" @click="lightbox.scale = Math.min(3, lightbox.scale + 0.2)" class="px-2 font-bold hover:text-emerald-400">🔍 +</button>
                            <span class="text-gray-400">|</span>
                            <button type="button" @click="lightbox.rotate = (lightbox.rotate + 90) % 360" class="px-2 hover:text-emerald-400">🔄 Rotate</button>
                        </div>
                    </div>
                </div>
            </Teleport>

            <!-- Send Template Modal -->
            <Teleport to="body">
                <div
                    v-if="sendTemplateModal"
                    style="position: fixed; inset: 0; z-index: 99999; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.5); padding: 16px;"
                    @click.self="sendTemplateModal = false"
                >
                    <div style="width: 100%; max-width: 440px; background: #ffffff; border-radius: 16px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);" class="dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 20px;">📑</span>
                                <h3 style="font-size: 16px; font-weight: 700; color: #111827;" class="dark:text-white">Send WhatsApp Template</h3>
                            </div>
                            <button @click="sendTemplateModal = false" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #9ca3af; line-height: 1;">&times;</button>
                        </div>
                        
                        <div style="margin-bottom: 16px; padding: 10px 12px; border-radius: 8px; background: #f0fdf4; border: 1px solid #bbf7d0; font-size: 12px; color: #166534; line-height: 1.4;" class="dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300">
                            💡 <strong>Note:</strong> If 24 hours have passed since the customer's last message, sending an approved Meta Template is required to re-open the conversation.
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;" class="dark:text-gray-300">Recipient Phone:</label>
                                <input
                                    type="text"
                                    v-model="phoneNumber"
                                    placeholder="e.g. 919003462320"
                                    style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #ffffff;"
                                    class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                            <div>
                                <label style="display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px;" class="dark:text-gray-300">Template Name:</label>
                                <input
                                    type="text"
                                    v-model="templateName"
                                    placeholder="welcome_lead"
                                    style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid #d1d5db; border-radius: 8px; outline: none; background: #ffffff;"
                                    class="dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                                <div style="display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; align-items: center;">
                                    <span style="font-size: 11px; color: #6b7280;">Quick picks:</span>
                                    <button
                                        type="button"
                                        @click="templateName = 'welcome_lead'"
                                        style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; padding: 1px 6px; border-radius: 4px; cursor: pointer;"
                                    >welcome_lead</button>
                                    <button
                                        type="button"
                                        @click="templateName = 'crm_connect'"
                                        style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 11px; padding: 1px 6px; border-radius: 4px; cursor: pointer;"
                                    >crm_connect</button>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 22px; display: flex; justify-content: flex-end; gap: 8px;">
                            <button
                                type="button"
                                @click="sendTemplateModal = false"
                                class="secondary-button text-xs py-2 px-4"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                @click="sendTemplate"
                                :disabled="isSending || !phoneNumber.trim()"
                                class="primary-button !bg-[#0284c7] hover:!bg-[#0369a1] text-xs py-2 px-4 font-semibold"
                            >
                                @{{ isSending ? 'Sending...' : 'Send Template' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Teleport>

        </div>
    </script>

    <script type="module">
        app.component('v-lead-whatsapp-chat', {
            template: '#v-lead-whatsapp-chat-template',

            props: {
                leadId: {
                    type: Number,
                    required: true,
                },
                initialPhone: {
                    type: String,
                    default: '',
                },
                contactName: {
                    type: String,
                    default: '',
                }
            },

            data() {
                return {
                    phoneNumber: this.initialPhone || '',
                    isEditingPhone: false,
                    messages: [],
                    newMessage: '',
                    selectedFile: null,
                    isLoading: false,
                    isSending: false,
                    sendTemplateModal: false,
                    templateName: 'welcome_lead',
                    pollTimer: null,
                    showScrollToBottom: false,
                    imageErrors: {},
                    isRecording: false,
                    recordSeconds: 0,
                    mediaRecorder: null,
                    audioChunks: [],
                    recordTimer: null,
                    lightbox: {
                        isOpen: false,
                        url: '',
                        caption: '',
                        scale: 1,
                        rotate: 0,
                    }
                };
            },

            computed: {
                groupedMessages() {
                    const groups = {};
                    this.messages.forEach(msg => {
                        const dateStr = msg.sent_at || msg.created_at || new Date().toISOString();
                        const key = dateStr.substring(0, 10);
                        if (!groups[key]) {
                            groups[key] = [];
                        }
                        groups[key].push(msg);
                    });
                    return groups;
                }
            },

            mounted() {
                this.fetchMessages();
                this.startPolling();
            },

            beforeUnmount() {
                this.stopPolling();
            },

            methods: {
                fetchMessages() {
                    this.isLoading = true;
                    this.$axios.get("{{ route('admin.whatsapp.messages') }}", {
                        params: {
                            lead_id: this.leadId,
                            phone: this.phoneNumber,
                        }
                    })
                    .then(response => {
                        this.isLoading = false;
                        this.messages = response.data.data || [];
                        this.scrollToBottom();
                    })
                    .catch(() => {
                        this.isLoading = false;
                    });
                },

                fetchMessagesSilent() {
                    this.$axios.get("{{ route('admin.whatsapp.messages') }}", {
                        params: {
                            lead_id: this.leadId,
                            phone: this.phoneNumber,
                        }
                    })
                    .then(response => {
                        const newMsgs = response.data.data || [];
                        const countChanged = newMsgs.length !== this.messages.length;
                        const statusChanged = newMsgs.some((m, idx) => {
                            const cur = this.messages[idx];
                            return !cur || cur.status !== m.status || cur.id !== m.id;
                        });

                        if (countChanged || statusChanged) {
                            const wasNearBottom = this.isNearBottom();
                            this.messages = newMsgs;
                            if (countChanged) {
                                if (wasNearBottom) {
                                    this.scrollToBottom();
                                } else {
                                    this.showScrollToBottom = true;
                                }
                            }
                        }
                    })
                    .catch(() => {});
                },

                startPolling() {
                    this.stopPolling();
                    // Poll every 3 seconds for instant real-time tick updates (single, double, blue)
                    this.pollTimer = setInterval(() => {
                        this.fetchMessagesSilent();
                    }, 3000);
                },

                stopPolling() {
                    if (this.pollTimer) {
                        clearInterval(this.pollTimer);
                        this.pollTimer = null;
                    }
                },

                handleScroll() {
                    this.showScrollToBottom = !this.isNearBottom();
                },

                isNearBottom() {
                    const el = this.$refs.messagesContainer;
                    if (!el) return true;
                    return el.scrollHeight - el.scrollTop - el.clientHeight < 120;
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        const el = this.$refs.messagesContainer;
                        if (el) {
                            el.scrollTop = el.scrollHeight;
                            this.showScrollToBottom = false;
                        }
                    });
                },

                scrollToBottomSmooth() {
                    const el = this.$refs.messagesContainer;
                    if (el) {
                        el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' });
                        this.showScrollToBottom = false;
                    }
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
                    if ((!this.newMessage.trim() && !this.selectedFile) || !this.phoneNumber.trim()) {
                        return;
                    }

                    this.isSending = true;

                    const formData = new FormData();
                    formData.append('lead_id', this.leadId);
                    formData.append('to', this.phoneNumber.trim());
                    formData.append('body', this.newMessage.trim());

                    if (this.selectedFile) {
                        formData.append('file', this.selectedFile);
                        if (this.selectedFile.name && this.selectedFile.name.startsWith('voice_')) {
                            formData.append('type', 'audio');
                        }
                    }

                    this.$axios.post("{{ route('admin.whatsapp.send') }}", formData, {
                        headers: {
                            'Content-Type': 'multipart/form-data'
                        }
                    })
                    .then(response => {
                        this.isSending = false;
                        this.newMessage = '';
                        this.removeSelectedFile();
                        if (response.data.message) {
                            const sentMsg = response.data.message;
                            if (sentMsg.media_url || ['image', 'document', 'audio', 'video'].includes(sentMsg.type)) {
                                sentMsg.media_stream_url = "{{ url('admin/whatsapp/media') }}/" + sentMsg.id;
                            }
                            this.messages.push(sentMsg);
                        }

                        if (response.data.updated_contact_number) {
                            this.phoneNumber = response.data.updated_contact_number;
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: `Phone number ${response.data.updated_contact_number} saved to contact!`
                            });
                            this.updateContactCardPhone(response.data.updated_contact_number);
                        }

                        this.scrollToBottom();
                    })
                    .catch(error => {
                        this.isSending = false;
                        const msg = error.response && error.response.data && error.response.data.message
                            ? error.response.data.message
                            : "Failed to send WhatsApp message.";
                        this.$emitter.emit('add-flash', { type: 'error', message: msg });
                    });
                },

                sendTemplate() {
                    if (!this.phoneNumber.trim()) return;

                    this.isSending = true;
                    const payload = {
                        lead_id: this.leadId,
                        to: this.phoneNumber.trim(),
                        type: 'template',
                        template_name: this.templateName.trim() || 'hello_world',
                    };

                    this.$axios.post("{{ route('admin.whatsapp.send') }}", payload)
                    .then(response => {
                        this.isSending = false;
                        this.sendTemplateModal = false;
                        if (response.data.message) {
                            this.messages.push(response.data.message);
                        }
                        this.$emitter.emit('add-flash', { type: 'success', message: 'Template sent successfully!' });

                        if (response.data.updated_contact_number) {
                            this.phoneNumber = response.data.updated_contact_number;
                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: `Phone number ${response.data.updated_contact_number} saved to contact!`
                            });
                            this.updateContactCardPhone(response.data.updated_contact_number);
                        }

                        this.scrollToBottom();
                    })
                    .catch(error => {
                        this.isSending = false;
                        const msg = error.response && error.response.data && error.response.data.message
                            ? error.response.data.message
                            : "Failed to send template.";
                        this.$emitter.emit('add-flash', { type: 'error', message: msg });
                    });
                },

                updateContactCardPhone(phone) {
                    const wrapper = document.getElementById('lead-person-phone-wrapper');
                    if (wrapper) {
                        const raw = String(phone).replace(/\D/g, '');
                        const match = raw.match(/^(?:91)*([6-9]\d{9})$/);
                        const p10 = match ? match[1] : (raw.length >= 10 ? raw.slice(-10) : raw);
                        const display = p10.length === 10 ? '+91 ' + p10.slice(0, 5) + ' ' + p10.slice(5) : (String(phone).startsWith('+') ? phone : '+91 ' + phone);
                        const tel = '+91' + p10;
                        wrapper.innerHTML = `
                            <a id="lead-person-phone-val" href="tel:${tel}" class="text-gray-900 dark:text-white font-mono font-bold hover:text-blue-600">
                                ${display}
                            </a>
                            <a href="tel:${tel}" class="inline-flex items-center gap-1 rounded bg-cyan-100 hover:bg-cyan-200 dark:bg-cyan-950 dark:text-cyan-300 px-2 py-0.5 text-[10px] font-bold text-cyan-900 shadow-2xs" title="1-Click Phone Call">
                                <span>📞 Call</span>
                            </a>
                        `;
                    }
                },

                formatHeaderPhone(val) {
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

                handleImageError(id) {
                    this.imageErrors[id] = true;
                },

                retryImage(id) {
                    delete this.imageErrors[id];
                    this.$forceUpdate();
                },

                openLightbox(url, caption) {
                    this.lightbox = {
                        isOpen: true,
                        url: url,
                        caption: caption || '',
                        scale: 1,
                        rotate: 0,
                    };
                },

                closeLightbox() {
                    this.lightbox.isOpen = false;
                },

                getInitials(name) {
                    if (!name) return 'WA';
                    const str = String(name).trim();
                    if (/^\d+$/.test(str)) return str.slice(-2);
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

                getFileExt(filename) {
                    if (!filename) return 'DOC';
                    const ext = filename.split('.').pop();
                    return ext && ext.length <= 4 ? ext.toUpperCase() : 'DOC';
                },

                formatFileSize(bytes) {
                    if (!bytes) return '0 B';
                    const k = 1024;
                    const sizes = ['B', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
                }
            }
        });
    </script>
@endPushOnce
