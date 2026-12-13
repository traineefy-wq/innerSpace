<x-layout title="Session">
<x-page-header title="Session" accent="with InnerSpace AI" :crumbs="[['Dashboard', '/dashboard'], ['Session']]" sm />
<div class="in-app" x-data="chatPage(@js(['id' => $sessionId, 'tools' => $tools]))">
    <div class="container">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <div>
                    <h2 class="mb-1" style="font-size: 24px;">Session with InnerSpace AI <span class="in-pill live ms-2">Live</span></h2>
                    <p class="mb-0" style="font-size: 13px;">AI Companion</p>
                </div>
            </div>
            <button type="button" class="btn-default btn-danger-in" @click="end()" :disabled="ending">
                <i class="fa-solid fa-spinner fa-spin me-2" x-show="ending" x-cloak></i>
                <span x-text="ending ? 'Creating summary...' : 'End Session'"></span>
            </button>
        </div>

        <div x-show="error" x-cloak role="alert" class="in-note danger"><x-icon name="alert-triangle" /><span x-text="error"></span></div>
        <div x-show="session && session.status === 'flagged'" x-cloak class="in-note danger">This session was paused for your safety. If you are in danger, call 112 (India) or contact a trusted person now. You can end the session to see your summary. <a href="{{ url('/helplines') }}" target="_blank" rel="noopener"><b>See help lines in India</b></a>.</div>
        <div x-show="session && session.status !== 'flagged' && remaining <= 0" x-cloak class="in-note warn">You have used all messages in this session. You can end the session to generate your summary, or start another session.</div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="in-card flush chat-card mb-0 in-form">
                    <div class="chat-scroll" aria-live="polite">
                        <template x-if="session && messages.length === 0">
                            <div class="bubble ai">
                                <div class="who"><x-icon name="bot" /> InnerSpace</div>
                                Hi, I am here to listen and support you. What would you like to talk about today?
                            </div>
                        </template>
                        <template x-for="(m, i) in messages" :key="i">
                            <div class="bubble" :class="m.role === 'user' ? 'me' : 'ai'">
                                <div class="who">
                                    <span x-show="m.role === 'user'"><x-icon name="user-round" /></span>
                                    <span x-show="m.role !== 'user'"><x-icon name="bot" /></span>
                                    <span x-text="m.role === 'user' ? 'You' : 'InnerSpace'"></span>
                                </div>
                                <span class="msg-text" x-text="m.content"></span>
                            </div>
                        </template>
                        <div x-show="loading" x-cloak class="bubble ai" style="font-weight: 700;"><x-icon name="loader" class="me-2" />InnerSpace is reflecting...</div>
                        <div x-ref="end"></div>
                    </div>

                    <div class="chat-compose">
                        <div class="d-flex gap-2 align-items-stretch">
                            <x-textarea rows="2" x-model="input" @input="onInput()" @keydown.enter="onEnter($event)" ::disabled="composerDisabled" ::placeholder="placeholder" aria-label="Your message" maxlength="4000" />
                            <button type="button" class="btn-default btn-icon btn-outline-in" @click="toggleRecording()" :class="recording ? 'is-on' : ''"
                                    :disabled="!isVoice || transcribing || loading || remaining <= 0 || closed"
                                    :title="isVoice ? (recording ? 'Stop recording' : 'Record voice note') : 'Available with Voice Quick and Voice Deep'"
                                    :aria-label="recording ? 'Stop recording' : 'Record voice note'">
                                <i class="fa-solid fa-spinner fa-spin" x-show="transcribing" x-cloak></i>
                                <i class="fa-solid fa-microphone" x-show="!transcribing && !recording"></i>
                                <i class="fa-solid fa-stop" x-show="!transcribing && recording" x-cloak></i>
                            </button>
                            <button type="button" class="btn-default btn-icon" @click="send()" :disabled="composerDisabled || !input.trim()" aria-label="Send message"><x-icon name="send" /></button>
                        </div>
                        <p class="hint" x-text="footerText"></p>
                        <p x-show="helper" x-cloak class="hint" style="font-weight: 700; color: var(--accent-color);" x-text="helper"></p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <x-card class="tight">
                    <h3 class="mb-3">Session insights</h3>
                    <div class="row g-2">
                        <div class="col-6"><div class="in-stat"><p class="val" x-text="duration"></p><p class="lbl mb-0">time spent</p></div></div>
                        <div class="col-6"><div class="in-stat"><p class="num" style="margin-top: 0;" x-text="remaining"></p><p class="lbl mb-0" x-text="isVoice ? 'voice turns left' : 'user messages left'"></p></div></div>
                    </div>
                    <p class="mt-4 mb-2" style="font-weight: 700; color: var(--primary-color);">You have been talking about</p>
                    <span class="topic-chip">Stress</span><span class="topic-chip">Work</span><span class="topic-chip">Life balance</span>
                </x-card>
                <x-card class="tight">
                    <h3>Tools you can try</h3>
                    @foreach (array_keys($tools) as $tool)
                        <button type="button" class="tool-btn" @click="prefillTool(@js($tool))" :disabled="remaining <= 0 || closed"><span>{{ $tool }}</span><span>&gt;</span></button>
                    @endforeach
                </x-card>
                <div class="in-note"><x-icon name="shield-check" /> AI messages are supportive and not a replacement for professional care.</div>
            </div>
        </div>
    </div>
</div>
</x-layout>
