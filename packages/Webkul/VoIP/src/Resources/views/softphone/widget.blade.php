<v-softphone></v-softphone>

<!-- Hidden Remote Audio Player for WebRTC Media Streams -->
<audio id="voip-remote-audio" autoplay playsinline style="display: none;"></audio>

@pushOnce('scripts')
    <script type="text/x-template" id="v-softphone-template">
        <div 
            ref="widgetContainer"
            class="font-inter select-none" 
            :style="widgetContainerStyle"
        >
            <!-- Floating Softphone Toggle Button (Collapsed State - Draggable) -->
            <div v-if="!isOpen" class="relative group">
                <button
                    type="button"
                    @mousedown="startDrag"
                    @touchstart="startDrag"
                    @click="handleToggle"
                    class="flex items-center gap-2 px-4 py-3 text-white rounded-full shadow-2xl transition-transform duration-200 transform hover:scale-105 active:scale-95 focus:outline-none cursor-grab active:cursor-grabbing"
                    style="background: linear-gradient(to right, #059669, #0d9488); box-shadow: 0 10px 25px -5px rgba(5, 150, 105, 0.4); user-select: none;"
                    title="Drag to move, click to open Softphone"
                >
                    <!-- Drag handle grip dots -->
                    <div class="opacity-70 hover:opacity-100 flex items-center pr-0.5" title="Drag to move">
                        <svg class="w-3.5 h-3.5 text-white/80" fill="currentColor" viewBox="0 0 20 20" style="width: 13px; height: 13px;">
                            <path d="M7 2a2 2 0 1 0 .001 4.001A2 2 0 0 0 7 2zm0 6a2 2 0 1 0 .001 4.001A2 2 0 0 0 7 8zm0 6a2 2 0 1 0 .001 4.001A2 2 0 0 0 7 14zm6-12a2 2 0 1 0 .001 4.001A2 2 0 0 0 13 2zm0 6a2 2 0 1 0 .001 4.001A2 2 0 0 0 13 8zm0 6a2 2 0 1 0 .001 4.001A2 2 0 0 0 13 14z"></path>
                        </svg>
                    </div>

                    <div class="relative flex items-center justify-center">
                        <svg class="w-5 h-5" :class="{ 'animate-pulse': callState !== 'idle' }" fill="currentColor" viewBox="0 0 24 24" style="width: 20px; height: 20px;">
                            <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                        </svg>
                        <span 
                            class="absolute -top-1 -right-1 rounded-full border-2 border-white"
                            style="width: 10px; height: 10px;"
                            :style="{ backgroundColor: isConnected ? '#34d399' : (isSimulator ? '#fbbf24' : '#f87171') }"
                        ></span>
                    </div>
                    <span class="text-xs font-bold tracking-wide" style="font-size: 13px; font-weight: 700;">
                        Softphone 
                        <span v-if="extension" class="opacity-90 font-mono">(@{{ extension }})</span>
                    </span>
                    <span v-if="callState !== 'idle'" class="ml-1 px-1.5 py-0.5 rounded text-[10px] bg-white/20 font-mono font-bold">
                        @{{ callState === 'connected' ? formattedTimer : callState }}
                    </span>
                </button>
            </div>

            <!-- Expanded Softphone Card Interface -->
            <div
                v-if="isOpen"
                class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden transition-all duration-300"
                style="width: 320px; border-radius: 16px; box-shadow: 0 20px 40px rgba(0,0,0,0.3);"
            >
                <!-- Header Bar (Draggable) -->
                <div 
                    @mousedown="startDrag"
                    @touchstart="startDrag"
                    class="px-4 py-3.5 flex items-center justify-between text-white border-b border-gray-700/50 cursor-grab active:cursor-grabbing" 
                    style="background: linear-gradient(to right, #111827, #1e293b, #111827); user-select: none;"
                    title="Drag header to move softphone anywhere on screen"
                >
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center border border-emerald-500/30" style="background: rgba(16, 185, 129, 0.2); color: #34d399;">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                                <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold tracking-tight text-white flex items-center gap-1.5" style="font-size: 12px; margin: 0;">
                                AUURA Softphone
                                <span 
                                    class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[9px] font-semibold cursor-pointer"
                                    @click.stop="reconnectJsSIP"
                                    :style="{ 
                                        backgroundColor: isConnected ? 'rgba(16, 185, 129, 0.2)' : (isSimulator ? 'rgba(245, 158, 11, 0.2)' : 'rgba(239, 68, 68, 0.2)'),
                                        color: isConnected ? '#6ee7b7' : (isSimulator ? '#fcd34d' : '#fca5a5'),
                                        border: isConnected ? '1px solid rgba(16, 185, 129, 0.4)' : (isSimulator ? '1px solid rgba(245, 158, 11, 0.4)' : '1px solid rgba(239, 68, 68, 0.4)')
                                    }"
                                    :title="'Click to reconnect. Status: ' + sipStatusText"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full mr-1" :style="{ backgroundColor: isConnected ? '#34d399' : (isSimulator ? '#fbbf24' : '#f87171'), width: '6px', height: '6px' }"></span>
                                    @{{ isConnected ? 'Live PBX' : (isSimulator ? 'Simulator' : sipStatusText) }}
                                </span>
                            </h4>
                            <p class="text-[10px] text-gray-400 font-mono" style="font-size: 10px; margin: 0;">
                                Ext: @{{ extension || '1000' }} &bull; @{{ agentName }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            @click.stop="toggleSimulator"
                            class="text-[10px] px-2 py-0.5 rounded bg-gray-800 hover:bg-gray-700 text-gray-300 border border-gray-600 transition cursor-pointer"
                            :title="isSimulator ? 'Switch to Live Asterisk WS' : 'Switch to Simulator Mode'"
                        >
                            @{{ isSimulator ? 'Sim ON' : 'WS Live' }}
                        </button>
                        <button
                            type="button"
                            @click.stop="toggleSoftphone"
                            class="p-1 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800 transition cursor-pointer"
                            title="Minimize Softphone"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Softphone Body -->
                <div class="p-4 bg-gray-50 dark:bg-gray-900" style="padding: 16px;">
                    <!-- INCOMING CALL STATE BANNER -->
                    <div v-if="callState === 'incoming_ringing'" class="text-center space-y-4 py-2">
                        <div class="w-16 h-16 rounded-full mx-auto p-1 flex items-center justify-center shadow-xl animate-bounce" style="background: linear-gradient(to top right, #10b981, #06b6d4);">
                            <div class="w-full h-full rounded-full bg-white dark:bg-gray-800 flex items-center justify-center text-emerald-600">
                                <svg class="w-7 h-7 animate-pulse" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                                </svg>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-600 animate-pulse">Incoming Call</h4>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white mt-1">@{{ incomingCallerNumber || 'Ext 1000' }}</h3>
                            <p v-if="matchedLead" class="text-xs text-emerald-700 font-medium">📋 @{{ matchedLead.title }}</p>
                        </div>

                        <div class="flex gap-3 pt-3" style="display: flex; gap: 12px; margin-top: 10px;">
                            <button
                                type="button"
                                @click="answerIncomingCall"
                                class="flex-1 py-3 px-4 font-bold rounded-xl shadow-xl flex items-center justify-center gap-2 cursor-pointer transition transform active:scale-95"
                                style="flex: 1; padding: 12px; border-radius: 12px; background: linear-gradient(135deg, #059669, #10b981); color: #ffffff; border: none; font-size: 14px; font-weight: 700; box-shadow: 0 8px 20px -4px rgba(16, 185, 129, 0.5); cursor: pointer;"
                            >
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" style="width: 18px; height: 18px; margin-right: 4px;">
                                    <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                                </svg>
                                <span>Answer</span>
                            </button>
                            <button
                                type="button"
                                @click="rejectIncomingCall"
                                class="py-3 px-4 font-bold rounded-xl shadow-lg cursor-pointer transition transform active:scale-95"
                                style="padding: 12px 18px; border-radius: 12px; background: linear-gradient(135deg, #dc2626, #ef4444); color: #ffffff; border: none; font-size: 14px; font-weight: 700; box-shadow: 0 8px 20px -4px rgba(239, 68, 68, 0.5); cursor: pointer;"
                            >
                                Reject
                            </button>
                        </div>
                    </div>

                    <!-- IDLE / DIALPAD STATE -->
                    <div v-else-if="callState === 'idle'" class="space-y-4" style="display: flex; flex-direction: column; gap: 14px;">
                        <!-- Dial Number Input & Contact Lookup Indicator -->
                        <div class="relative">
                            <div class="relative flex items-center">
                                <input
                                    type="text"
                                    v-model="dialNumber"
                                    @input="onPhoneInputChange"
                                    @keyup.enter="startCall"
                                    placeholder="Enter extension or phone..."
                                    class="w-full text-center font-bold tracking-wider rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none shadow-inner"
                                    style="font-size: 18px; padding: 10px; width: 100%; border: 1px solid #d1d5db; border-radius: 12px; text-align: center;"
                                />
                                <button
                                    v-if="dialNumber"
                                    @click="backspace"
                                    class="absolute right-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition cursor-pointer"
                                    style="position: absolute; right: 10px; top: 12px;"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 18px; height: 18px;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414-6.414A2 2 0 0110.828 5H20a2 2 0 012 2v10a2 2 0 01-2 2h-9.172a2 2 0 01-1.414-.586L3 12z"/>
                                    </svg>
                                </button>
                            </div>

                            <!-- Quick Extension Preset helper buttons -->
                            <div class="flex items-center justify-center gap-2 mt-2">
                                <span class="text-[10px] text-gray-400">Quick:</span>
                                <button 
                                    type="button" 
                                    @click="dialNumber = '1000'; onPhoneInputChange();"
                                    class="px-2 py-0.5 text-[10px] font-mono font-bold rounded bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-emerald-100 dark:hover:bg-emerald-900 cursor-pointer"
                                >
                                    1000
                                </button>
                                <button 
                                    type="button" 
                                    @click="dialNumber = '1001'; onPhoneInputChange();"
                                    class="px-2 py-0.5 text-[10px] font-mono font-bold rounded bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-emerald-100 dark:hover:bg-emerald-900 cursor-pointer"
                                >
                                    1001
                                </button>
                                <button 
                                    type="button" 
                                    @click="dialNumber = '600'; onPhoneInputChange();"
                                    class="px-2 py-0.5 text-[10px] font-mono font-bold rounded bg-blue-100 text-blue-800 hover:bg-blue-200 cursor-pointer"
                                    title="Echo Audio Test"
                                >
                                    600 (Echo)
                                </button>
                            </div>

                            <!-- Contact / Lead auto-matched badge -->
                            <div v-if="matchedLead" class="mt-1.5 px-2 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 text-[11px] text-emerald-800 dark:text-emerald-300 flex items-center justify-between" style="margin-top: 6px; padding: 4px 8px; border-radius: 8px; background: #ecfdf5; font-size: 11px;">
                                <span class="truncate font-medium">📋 @{{ matchedLead.title }}</span>
                                <span v-if="matchedLead.stage" class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-200 dark:bg-emerald-800">@{{ matchedLead.stage }}</span>
                            </div>
                        </div>

                        <!-- 3x4 Dialpad Grid -->
                        <div class="grid grid-cols-3 gap-2" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px;">
                            <button
                                v-for="key in dialKeys"
                                :key="key.val"
                                type="button"
                                @click="pressKey(key.val)"
                                class="flex flex-col items-center justify-center rounded-xl bg-white dark:bg-gray-800 hover:bg-emerald-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 shadow-sm transition active:scale-95 cursor-pointer"
                                style="padding: 8px 0; border: 1px solid #e5e7eb; border-radius: 10px; background: #ffffff; cursor: pointer;"
                            >
                                <span class="text-base font-bold text-gray-800 dark:text-gray-100" style="font-size: 16px; font-weight: 700;">@{{ key.val }}</span>
                                <span class="text-[9px] text-gray-400 uppercase tracking-widest -mt-1 font-mono" style="font-size: 9px; color: #9ca3af;">@{{ key.letters }}</span>
                            </button>
                        </div>

                        <!-- Main Call Button -->
                        <button
                            type="button"
                            @click="startCall"
                            :disabled="!dialNumber"
                            class="w-full py-3 px-4 text-white font-bold rounded-xl shadow-lg flex items-center justify-center gap-2 transition duration-200 transform active:scale-98 cursor-pointer"
                            style="width: 100%; padding: 12px; border-radius: 12px; background: linear-gradient(to right, #059669, #0d9488); border: none; color: #ffffff; font-weight: 700; font-size: 14px; cursor: pointer;"
                        >
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" style="width: 18px; height: 18px; margin-right: 6px;">
                                <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                            </svg>
                            <span>Start Call</span>
                        </button>
                    </div>

                    <!-- CALL IN PROGRESS / RINGING STATE -->
                    <div v-else-if="callState === 'calling' || callState === 'ringing' || callState === 'connected'" class="text-center space-y-4 py-2" style="text-align: center;">
                        <!-- Active Caller Visual & Pulse -->
                        <div class="relative flex flex-col items-center" style="display: flex; flex-direction: column; align-items: center;">
                            <div class="w-16 h-16 rounded-full p-1 flex items-center justify-center shadow-xl animate-pulse" style="width: 60px; height: 60px; border-radius: 9999px; background: linear-gradient(to top right, #10b981, #2dd4bf); display: flex; align-items: center; justify-content: center;">
                                <div class="w-full h-full rounded-full bg-white dark:bg-gray-800 flex items-center justify-center text-emerald-600" style="width: 52px; height: 52px; border-radius: 9999px; background: #ffffff; display: flex; align-items: center; justify-content: center; color: #059669;">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24" style="width: 24px; height: 24px;">
                                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                    </svg>
                                </div>
                            </div>

                            <h3 class="mt-3 text-sm font-bold text-gray-900 dark:text-white" style="margin-top: 10px; font-size: 14px; font-weight: 700;">
                                @{{ matchedLead ? matchedLead.title : (dialNumber || 'Calling...') }}
                            </h3>
                            <p class="text-xs text-gray-500 font-mono" style="font-size: 12px; color: #6b7280; margin: 2px 0 0 0;">@{{ dialNumber }}</p>

                            <!-- Call Status Label & Live Timer -->
                            <div 
                                class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
                                style="margin-top: 8px; padding: 4px 10px; border-radius: 9999px; display: inline-flex; align-items: center; font-size: 12px;"
                                :style="{ backgroundColor: callState === 'connected' ? '#d1fae5' : '#fef3c7', color: callState === 'connected' ? '#065f46' : '#92400e' }"
                            >
                                <span class="w-2 h-2 rounded-full mr-1" style="width: 8px; height: 8px; border-radius: 9999px;" :style="{ backgroundColor: callState === 'connected' ? '#10b981' : '#f59e0b' }"></span>
                                <span v-if="callState === 'calling'">Calling...</span>
                                <span v-else-if="callState === 'ringing'">Ringing...</span>
                                <span v-else-if="callState === 'connected'" class="font-mono text-sm" style="font-weight: 700;">@{{ formattedTimer }}</span>
                            </div>
                        </div>

                        <!-- In-Call Control Buttons (Mute, Hold, Keypad, End) -->
                        <div class="grid grid-cols-3 gap-2 pt-2" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 12px;">
                            <button
                                type="button"
                                @click="toggleMute"
                                class="flex flex-col items-center justify-center p-2 rounded-xl border transition cursor-pointer"
                                style="padding: 8px; border-radius: 10px; border: 1px solid #e5e7eb; cursor: pointer;"
                                :style="{ background: isMuted ? '#fee2e2' : '#ffffff', color: isMuted ? '#b91c1c' : '#374151' }"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 18px; height: 18px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/>
                                </svg>
                                <span class="text-[10px] mt-1 font-medium" style="font-size: 10px; margin-top: 4px;">@{{ isMuted ? 'Unmute' : 'Mute' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="toggleHold"
                                class="flex flex-col items-center justify-center p-2 rounded-xl border transition cursor-pointer"
                                style="padding: 8px; border-radius: 10px; border: 1px solid #e5e7eb; cursor: pointer;"
                                :style="{ background: isOnHold ? '#fef3c7' : '#ffffff', color: isOnHold ? '#92400e' : '#374151' }"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 18px; height: 18px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="text-[10px] mt-1 font-medium" style="font-size: 10px; margin-top: 4px;">@{{ isOnHold ? 'Resume' : 'Hold' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="showInCallKeypad = !showInCallKeypad"
                                class="flex flex-col items-center justify-center p-2 rounded-xl border transition cursor-pointer"
                                style="padding: 8px; border-radius: 10px; border: 1px solid #e5e7eb; background: #ffffff; color: #374151; cursor: pointer;"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 18px; height: 18px;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                                </svg>
                                <span class="text-[10px] mt-1 font-medium" style="font-size: 10px; margin-top: 4px;">Keypad</span>
                            </button>
                        </div>

                        <!-- In-Call DTMF Keypad (Collapsible) -->
                        <div v-if="showInCallKeypad" class="grid grid-cols-3 gap-1 p-2 bg-gray-100 dark:bg-gray-800 rounded-xl" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 8px; padding: 8px; background: #f3f4f6; border-radius: 10px;">
                            <button
                                v-for="key in dialKeys"
                                :key="key.val"
                                type="button"
                                @click="sendDTMF(key.val)"
                                class="p-1.5 text-xs font-bold rounded bg-white text-gray-800 shadow-sm cursor-pointer"
                                style="padding: 6px; border: none; border-radius: 6px; background: #ffffff; font-weight: 700;"
                            >
                                @{{ key.val }}
                            </button>
                        </div>

                        <!-- Hang Up / End Call Button -->
                        <button
                            type="button"
                            @click="hangUp"
                            class="w-full py-2.5 px-4 text-white font-bold rounded-xl shadow-lg flex items-center justify-center gap-2 transition transform active:scale-98 cursor-pointer"
                            style="width: 100%; margin-top: 12px; padding: 10px; border-radius: 12px; background: linear-gradient(to right, #dc2626, #b91c1c); border: none; color: #ffffff; font-weight: 700; font-size: 13px; cursor: pointer;"
                        >
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" style="width: 16px; height: 16px; margin-right: 6px;">
                                <path d="M12 9c-1.6 0-3.15.25-4.6.72v3.1c0 .39-.23.74-.56.9-.98.49-1.87 1.12-2.66 1.85-.18.18-.43.28-.7.28-.28 0-.53-.11-.71-.29L.29 13.08c-.18-.17-.29-.42-.29-.7 0-.28.11-.53.29-.71C3.34 8.78 7.46 7 12 7s8.66 1.78 11.71 4.67c.18.18.29.43.29.71 0 .28-.11.53-.29.71l-2.48 2.48c-.18.18-.43.29-.71.29-.27 0-.52-.11-.7-.28-.79-.74-1.69-1.36-2.67-1.85-.33-.16-.56-.5-.56-.9v-3.1C15.15 9.25 13.6 9 12 9z"/>
                            </svg>
                            <span>End Call</span>
                        </button>
                    </div>

                    <!-- POST-CALL SUMMARY & NOTES STATE -->
                    <div v-else-if="callState === 'post_call'" class="space-y-3 py-1" style="display: flex; flex-direction: column; gap: 10px;">
                        <div class="text-center" style="text-align: center;">
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white" style="font-size: 13px; font-weight: 700;">Call Completed</h4>
                            <p class="text-xs text-gray-500 font-mono" style="font-size: 11px; color: #6b7280; margin: 2px 0 0 0;">Duration: @{{ formattedTimer }}</p>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-gray-700 dark:text-gray-300" style="font-size: 11px; font-weight: 600;">
                                Call Notes / Outcome
                            </label>
                            <textarea
                                v-model="postCallNotes"
                                rows="2"
                                placeholder="Enter call outcome or next action..."
                                class="w-full text-xs p-2 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none"
                                style="width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 12px;"
                            ></textarea>
                        </div>

                        <div class="flex gap-2" style="display: flex; gap: 8px;">
                            <button
                                type="button"
                                @click="savePostCallNotes"
                                class="flex-1 py-2 px-3 text-white text-xs font-bold rounded-xl shadow transition cursor-pointer"
                                style="flex: 1; padding: 8px; background: #059669; border: none; border-radius: 8px; color: #ffffff; font-weight: 700; font-size: 12px; cursor: pointer;"
                            >
                                Save to Timeline
                            </button>
                            <button
                                type="button"
                                @click="dismissPostCall"
                                class="py-2 px-3 bg-gray-200 text-gray-700 text-xs font-semibold rounded-xl hover:bg-gray-300 transition cursor-pointer"
                                style="padding: 8px 12px; background: #e5e7eb; border: none; border-radius: 8px; color: #374151; font-size: 12px; cursor: pointer;"
                            >
                                Skip
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-softphone', {
            template: '#v-softphone-template',

            data() {
                return {
                    isOpen: false,
                    isConnected: false,
                    isSimulator: false,
                    sipStatusText: 'Connecting...',
                    extension: '1000',
                    password: '',
                    agentName: 'Admin',
                    wssUrl: 'ws://127.0.0.1:8088/ws',
                    sipDomain: '127.0.0.1',
                    dialNumber: '',
                    callState: 'idle', // 'idle' | 'calling' | 'ringing' | 'connected' | 'incoming_ringing' | 'post_call'
                    timerSeconds: 0,
                    timerInterval: null,
                    isMuted: false,
                    isOnHold: false,
                    showInCallKeypad: false,
                    activeCallId: null,
                    activeLeadId: null,
                    matchedLead: null,
                    postCallNotes: '',
                    incomingCallerNumber: '',
                    // Dragging State
                    position: { x: null, y: null },
                    isDragging: false,
                    hasMoved: false,
                    dragStartX: 0,
                    dragStartY: 0,
                    initialLeft: 0,
                    initialTop: 0,
                    dialKeys: [
                        { val: '1', letters: '' },
                        { val: '2', letters: 'abc' },
                        { val: '3', letters: 'def' },
                        { val: '4', letters: 'ghi' },
                        { val: '5', letters: 'jkl' },
                        { val: '6', letters: 'mno' },
                        { val: '7', letters: 'pqrs' },
                        { val: '8', letters: 'tuv' },
                        { val: '9', letters: 'wxyz' },
                        { val: '*', letters: '' },
                        { val: '0', letters: '+' },
                        { val: '#', letters: '' },
                    ],
                };
            },

            computed: {
                formattedTimer() {
                    const mins = Math.floor(this.timerSeconds / 60);
                    const secs = this.timerSeconds % 60;
                    return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                },

                widgetContainerStyle() {
                    if (this.position.x !== null && this.position.y !== null) {
                        return {
                            position: 'fixed !important',
                            left: this.position.x + 'px !important',
                            top: this.position.y + 'px !important',
                            right: 'auto !important',
                            bottom: 'auto !important',
                            zIndex: '99999 !important',
                            touchAction: 'none',
                        };
                    }
                    return {
                        position: 'fixed !important',
                        bottom: '24px !important',
                        right: '24px !important',
                        zIndex: '99999 !important',
                        touchAction: 'none',
                    };
                },
            },

            mounted() {
                this._ua = null;
                this._rtcSession = null;
                this._incomingSession = null;
                
                // Restore saved drag position from localStorage
                try {
                    const savedPos = localStorage.getItem('auura_softphone_pos');
                    if (savedPos) {
                        const parsed = JSON.parse(savedPos);
                        if (parsed && typeof parsed.x === 'number' && typeof parsed.y === 'number') {
                            if (parsed.x >= 0 && parsed.x < window.innerWidth && parsed.y >= 0 && parsed.y < window.innerHeight) {
                                this.position = parsed;
                            }
                        }
                    }
                } catch (e) {}

                this.fetchConfig();
                this.registerGlobalEventListeners();
            },

            methods: {
                startDrag(e) {
                    if (e.type === 'mousedown' && e.button !== 0) return;

                    // Prevent dragging when clicking interactive buttons or inputs
                    if (e.target.closest('input') || e.target.closest('select') || e.target.closest('textarea') || e.target.closest('.no-drag')) {
                        return;
                    }

                    this.isDragging = true;
                    this.hasMoved = false;

                    const clientX = e.type.startsWith('touch') ? e.touches[0].clientX : e.clientX;
                    const clientY = e.type.startsWith('touch') ? e.touches[0].clientY : e.clientY;

                    this.dragStartX = clientX;
                    this.dragStartY = clientY;

                    const widgetEl = this.$refs.widgetContainer;
                    if (widgetEl) {
                        const rect = widgetEl.getBoundingClientRect();
                        this.initialLeft = rect.left;
                        this.initialTop = rect.top;
                    }

                    window.addEventListener('mousemove', this.onDrag);
                    window.addEventListener('mouseup', this.stopDrag);
                    window.addEventListener('touchmove', this.onDrag, { passive: false });
                    window.addEventListener('touchend', this.stopDrag);
                },

                onDrag(e) {
                    if (! this.isDragging) return;

                    const clientX = e.type.startsWith('touch') ? e.touches[0].clientX : e.clientX;
                    const clientY = e.type.startsWith('touch') ? e.touches[0].clientY : e.clientY;

                    const deltaX = clientX - this.dragStartX;
                    const deltaY = clientY - this.dragStartY;

                    if (Math.abs(deltaX) > 4 || Math.abs(deltaY) > 4) {
                        this.hasMoved = true;
                        if (e.cancelable) e.preventDefault();
                    }

                    if (this.hasMoved) {
                        let newLeft = this.initialLeft + deltaX;
                        let newTop = this.initialTop + deltaY;

                        const widgetEl = this.$refs.widgetContainer;
                        const width = widgetEl ? widgetEl.offsetWidth : 180;
                        const height = widgetEl ? widgetEl.offsetHeight : 50;

                        newLeft = Math.max(10, Math.min(window.innerWidth - width - 10, newLeft));
                        newTop = Math.max(10, Math.min(window.innerHeight - height - 10, newTop));

                        this.position = { x: newLeft, y: newTop };
                    }
                },

                stopDrag() {
                    if (this.isDragging) {
                        this.isDragging = false;
                        window.removeEventListener('mousemove', this.onDrag);
                        window.removeEventListener('mouseup', this.stopDrag);
                        window.removeEventListener('touchmove', this.onDrag);
                        window.removeEventListener('touchend', this.stopDrag);

                        if (this.hasMoved && this.position.x !== null) {
                            try {
                                localStorage.setItem('auura_softphone_pos', JSON.stringify(this.position));
                            } catch (e) {}
                        }
                    }
                },

                handleToggle() {
                    if (! this.hasMoved) {
                        this.toggleSoftphone();
                    }
                    this.hasMoved = false;
                },

                toggleSoftphone() {
                    this.isOpen = ! this.isOpen;
                },

                toggleSimulator() {
                    this.isSimulator = ! this.isSimulator;
                    if (this.isSimulator) {
                        this.isConnected = false;
                    } else {
                        this.initJsSIP();
                    }
                },

                reconnectJsSIP() {
                    if (this._reconnectTimeout) {
                        clearTimeout(this._reconnectTimeout);
                        this._reconnectTimeout = null;
                    }
                    this.sipStatusText = 'Reconnecting...';
                    this.initJsSIP();
                },

                fetchConfig() {
                    axios.get("{{ route('admin.voip.config') }}")
                        .then(response => {
                            if (response.data && response.data.status) {
                                this.extension = String(response.data.user.extension || '1000');
                                this.password = response.data.user.password || ('test' + this.extension);
                                this.agentName = response.data.user.name || 'Agent';
                                this.wssUrl = response.data.server.wss_url || 'ws://127.0.0.1:8088/ws';
                                this.sipDomain = response.data.server.sip_domain || '127.0.0.1';
                                this.isSimulator = Boolean(response.data.server.simulator_mode);

                                console.log('[VoIP] Config loaded:', {
                                    extension: this.extension,
                                    wssUrl: this.wssUrl,
                                    sipDomain: this.sipDomain,
                                    isSimulator: this.isSimulator,
                                });

                                if (!this.isSimulator) {
                                    this.initJsSIP();
                                }
                            }
                        })
                        .catch(err => {
                            console.error('[VoIP] Config fetch failed:', err);
                            this.extension = '1000';
                            this.isSimulator = true;
                        });
                },

                initJsSIP() {
                    if (this._reconnectTimeout) {
                        clearTimeout(this._reconnectTimeout);
                        this._reconnectTimeout = null;
                    }

                    const JsSIPLib = window.JsSIP || (typeof JsSIP !== 'undefined' ? JsSIP : null);

                    if (!JsSIPLib) {
                        console.log('[VoIP] Waiting for JsSIP library to load...');
                        setTimeout(() => this.initJsSIP(), 400);
                        return;
                    }

                    try {
                        if (this._ua) {
                            try { this._ua.stop(); } catch(e) {}
                        }

                        let currentHost = window.location.hostname || '127.0.0.1';
                        let targetWss = this.wssUrl;
                        if (targetWss.includes('localhost') || targetWss.includes('127.0.0.1')) {
                            targetWss = 'ws://' + currentHost + ':8088/ws';
                        }

                        let targetDomain = this.sipDomain;
                        if (targetDomain === 'localhost' || targetDomain === '127.0.0.1') {
                            targetDomain = currentHost;
                        }

                        console.log('[VoIP] Initializing JsSIP connection to:', targetWss, 'for Ext:', this.extension);

                        const socket = new JsSIPLib.WebSocketInterface(targetWss);
                        const configuration = {
                            sockets: [socket],
                            uri: 'sip:' + this.extension + '@' + targetDomain,
                            password: this.password,
                            display_name: this.agentName,
                            register: true,
                            register_expires: 120,
                            register_min_expires: 60,
                            no_answer_timeout: 8000,
                            trace_sip: false,
                        };

                        this._ua = new JsSIPLib.UA(configuration);

                        this._ua.on('connected', () => {
                            console.log('[VoIP] WebSocket connected to Asterisk');
                            this.sipStatusText = 'WS Connected';
                        });

                        this._ua.on('disconnected', (e) => {
                            console.warn('[VoIP] WebSocket disconnected:', e);
                            this.isConnected = false;
                            this.sipStatusText = 'Disconnected';

                            if (!this._reconnectTimeout) {
                                this._reconnectTimeout = setTimeout(() => {
                                    this._reconnectTimeout = null;
                                    this.reconnectJsSIP();
                                }, 3000);
                            }
                        });

                        this._ua.on('registered', (e) => {
                            console.log('[VoIP] Successfully REGISTERED Ext ' + this.extension, e);
                            this.isConnected = true;
                            this.sipStatusText = 'Registered';
                        });

                        this._ua.on('unregistered', () => {
                            console.log('[VoIP] Unregistered');
                            this.isConnected = false;
                            this.sipStatusText = 'Unregistered';
                        });

                        this._ua.on('registrationFailed', (e) => {
                            console.error('[VoIP] Registration failed:', e.cause, e.response ? e.response.status_code : '');
                            this.isConnected = false;
                            this.sipStatusText = e.cause || 'Auth Failed';
                        });

                        this._ua.on('newRTCSession', (e) => {
                            const session = e.session;
                            console.log('[VoIP] newRTCSession direction:', session.direction);

                            if (session.direction === 'incoming') {
                                this._incomingSession = session;
                                this.incomingCallerNumber = session.remote_identity.uri.user;
                                this.callState = 'incoming_ringing';
                                this.isOpen = true;
                                this.playTone(520, 0.5);

                                this.lookupContact(this.incomingCallerNumber);

                                session.on('peerconnection', (data) => {
                                    console.log('[VoIP] Inbound WebRTC peerconnection created');
                                    data.peerconnection.addEventListener('track', (e) => {
                                        console.log('[VoIP] Receiver attached remote audio track:', e);
                                        let audioElement = document.getElementById('voip-remote-audio');
                                        if (!audioElement) {
                                            audioElement = document.createElement('audio');
                                            audioElement.id = 'voip-remote-audio';
                                            audioElement.autoplay = true;
                                            audioElement.playsInline = true;
                                            document.body.appendChild(audioElement);
                                        }
                                        if (e.streams && e.streams[0]) {
                                            audioElement.srcObject = e.streams[0];
                                        } else if (e.track) {
                                            audioElement.srcObject = new MediaStream([e.track]);
                                        }
                                        audioElement.play().catch(err => console.warn('[VoIP] Autoplay prevented:', err));
                                    });
                                });

                                session.on('ended', () => {
                                    this.onCallTerminated();
                                });

                                session.on('failed', (err) => {
                                    console.warn('[VoIP] Incoming call failed:', err);
                                    this.onCallTerminated();
                                });
                            }
                        });

                        this._ua.start();
                    } catch (err) {
                        console.error('[VoIP] Error initializing JsSIP UA:', err);
                        this.sipStatusText = 'Init Error';
                    }
                },

                registerGlobalEventListeners() {
                    window.addEventListener('voip:dial', (e) => {
                        if (e.detail && e.detail.phone) {
                            this.isOpen = true;
                            this.dialNumber = e.detail.phone;
                            this.activeLeadId = e.detail.leadId || null;
                            if (e.detail.leadTitle) {
                                this.matchedLead = {
                                    id: e.detail.leadId,
                                    title: e.detail.leadTitle,
                                };
                            } else {
                                this.lookupContact(this.dialNumber);
                            }
                            this.startCall();
                        }
                    });
                },

                onPhoneInputChange() {
                    if (this.dialNumber && this.dialNumber.length >= 3) {
                        this.lookupContact(this.dialNumber);
                    } else {
                        this.matchedLead = null;
                    }
                },

                lookupContact(phone) {
                    axios.get("{{ route('admin.voip.lookup') }}", { params: { phone: phone } })
                        .then(response => {
                            if (response.data && response.data.found) {
                                this.matchedLead = response.data.lead;
                                if (this.matchedLead) {
                                    this.activeLeadId = this.matchedLead.id;
                                }
                            }
                        })
                        .catch(() => {});
                },

                pressKey(val) {
                    this.playTone(440, 0.08);
                    this.dialNumber += val;
                    this.onPhoneInputChange();
                },

                backspace() {
                    this.dialNumber = this.dialNumber.slice(0, -1);
                    this.onPhoneInputChange();
                },

                startCall() {
                    if (!this.dialNumber) return;

                    this.callState = 'calling';
                    this.playTone(400, 0.2);

                    axios.post("{{ route('admin.voip.calls.store') }}", {
                        direction: 'outbound',
                        to_number: this.dialNumber,
                        lead_id: this.activeLeadId,
                        status: 'initiated',
                    }).then(response => {
                        if (response.data && response.data.call) {
                            this.activeCallId = response.data.call.id;
                        }
                    }).catch(() => {});

                    if (this.isSimulator || !this._ua || !this.isConnected) {
                        console.log('[VoIP] Running call in Simulator fallback...');
                        setTimeout(() => {
                            if (this.callState === 'calling') {
                                this.callState = 'ringing';
                                this.playTone(480, 0.4);

                                setTimeout(() => {
                                    if (this.callState === 'ringing') {
                                        this.onCallConnected();
                                    }
                                }, 2500);
                            }
                        }, 1200);
                    } else {
                        // Place live WebRTC SIP call via JsSIP
                        console.log('[VoIP] Placing live WebRTC SIP call to:', this.dialNumber);

                        const eventHandlers = {
                            progress: () => {
                                console.log('[VoIP] Remote party is ringing...');
                                this.callState = 'ringing';
                                this.playTone(480, 0.3);
                            },
                            failed: (e) => {
                                console.warn('[VoIP] Call Failed:', e);
                                if (e && e.cause === 'User Denied Media Access') {
                                    alert('🎙️ Microphone Permission Required!\n\nPlease click the tune/lock icon in your browser address bar and set Microphone to "Allow".');
                                }
                                this.hangUp();
                            },
                            ended: () => {
                                console.log('[VoIP] Call Ended');
                                this.hangUp();
                            },
                            confirmed: () => {
                                console.log('[VoIP] Call Connected & Confirmed');
                                this.onCallConnected();
                            },
                            peerconnection: (data) => {
                                console.log('[VoIP] Outbound WebRTC peerconnection created');
                                data.peerconnection.addEventListener('track', (e) => {
                                    console.log('[VoIP] Caller attached remote audio track:', e);
                                    let audioElement = document.getElementById('voip-remote-audio');
                                    if (!audioElement) {
                                        audioElement = document.createElement('audio');
                                        audioElement.id = 'voip-remote-audio';
                                        audioElement.autoplay = true;
                                        audioElement.playsInline = true;
                                        document.body.appendChild(audioElement);
                                    }
                                    if (e.streams && e.streams[0]) {
                                        audioElement.srcObject = e.streams[0];
                                    } else if (e.track) {
                                        audioElement.srcObject = new MediaStream([e.track]);
                                    }
                                    audioElement.play().catch(err => console.warn('[VoIP] Autoplay prevented:', err));
                                });
                            },
                        };

                        const options = {
                            eventHandlers: eventHandlers,
                            mediaConstraints: { audio: true, video: false },
                            pcConfig: {
                                iceServers: [{ urls: ['stun:stun.l.google.com:19302'] }],
                            },
                        };

                        let targetDomain = this.sipDomain;
                        if (targetDomain === 'localhost' || targetDomain === '127.0.0.1') {
                            targetDomain = window.location.hostname || '127.0.0.1';
                        }

                        this._rtcSession = this._ua.call('sip:' + this.dialNumber + '@' + targetDomain, options);
                    }
                },

                answerIncomingCall() {
                    if (!this._incomingSession) return;

                    console.log('[VoIP] Answering incoming call...');
                    const options = {
                        mediaConstraints: { audio: true, video: false },
                        pcConfig: {
                            iceServers: [{ urls: ['stun:stun.l.google.com:19302'] }],
                        },
                    };

                    this._incomingSession.on('peerconnection', (data) => {
                        data.peerconnection.addEventListener('track', (e) => {
                            console.log('[VoIP] Attached remote audio track to incoming call player:', e);
                            let audioElement = document.getElementById('voip-remote-audio');
                            if (!audioElement) {
                                audioElement = document.createElement('audio');
                                audioElement.id = 'voip-remote-audio';
                                audioElement.autoplay = true;
                                audioElement.playsInline = true;
                                document.body.appendChild(audioElement);
                            }
                            if (e.streams && e.streams[0]) {
                                audioElement.srcObject = e.streams[0];
                            } else if (e.track) {
                                audioElement.srcObject = new MediaStream([e.track]);
                            }
                            audioElement.play().catch(err => console.warn('[VoIP] Autoplay prevented:', err));
                        });
                    });

                    this._incomingSession.answer(options);
                    this._rtcSession = this._incomingSession;

                    axios.post("{{ route('admin.voip.calls.store') }}", {
                        direction: 'inbound',
                        from_number: this.incomingCallerNumber,
                        lead_id: this.activeLeadId,
                        status: 'answered',
                    }).then(response => {
                        if (response.data && response.data.call) {
                            this.activeCallId = response.data.call.id;
                        }
                    }).catch(() => {});

                    this.onCallConnected();
                },

                rejectIncomingCall() {
                    if (this._incomingSession) {
                        this._incomingSession.terminate();
                    }
                    this.onCallTerminated();
                },

                onCallConnected() {
                    this.callState = 'connected';
                    this.timerSeconds = 0;
                    clearInterval(this.timerInterval);
                    this.timerInterval = setInterval(() => {
                        this.timerSeconds++;
                    }, 1000);
                },

                toggleMute() {
                    this.isMuted = !this.isMuted;
                    if (this._rtcSession) {
                        if (this.isMuted) {
                            this._rtcSession.mute({ audio: true });
                        } else {
                            this._rtcSession.unmute({ audio: true });
                        }
                    }
                },

                toggleHold() {
                    this.isOnHold = !this.isOnHold;
                    if (this._rtcSession) {
                        if (this.isOnHold) {
                            this._rtcSession.hold();
                        } else {
                            this._rtcSession.unhold();
                        }
                    }
                },

                sendDTMF(val) {
                    this.playTone(600, 0.1);
                    if (this._rtcSession) {
                        this._rtcSession.sendDTMF(val);
                    }
                },

                hangUp() {
                    clearInterval(this.timerInterval);

                    if (this._rtcSession && !this._rtcSession.isEnded()) {
                        this._rtcSession.terminate();
                    }

                    this.onCallTerminated();
                },

                onCallTerminated() {
                    clearInterval(this.timerInterval);
                    this.callState = 'post_call';

                    if (this.activeCallId) {
                        axios.put("{{ url('admin/voip/calls') }}/" + this.activeCallId, {
                            status: 'completed',
                            duration: this.timerSeconds,
                            lead_id: this.activeLeadId,
                        }).catch(() => {});
                    }
                },

                savePostCallNotes() {
                    if (this.activeCallId) {
                        axios.put("{{ url('admin/voip/calls') }}/" + this.activeCallId, {
                            notes: this.postCallNotes,
                            lead_id: this.activeLeadId,
                        }).then(() => {
                            this.dismissPostCall();
                        }).catch(() => {
                            this.dismissPostCall();
                        });
                    } else {
                        this.dismissPostCall();
                    }
                },

                dismissPostCall() {
                    this.callState = 'idle';
                    this.dialNumber = '';
                    this.postCallNotes = '';
                    this.timerSeconds = 0;
                    this.activeCallId = null;
                    this.matchedLead = null;
                    this.isMuted = false;
                    this.isOnHold = false;
                    this._incomingSession = null;
                    this._rtcSession = null;
                },

                playTone(freq, duration) {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.frequency.value = freq;
                        osc.type = 'sine';
                        gain.gain.setValueAtTime(0.1, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + duration);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + duration);
                    } catch (e) {}
                },
            },
        });
    </script>
@endPushOnce
