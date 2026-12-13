import { api } from './api';

const PREFERRED_TYPES = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'];
const MAX_RECORDING_MS = 60000;

export default (cfg) => ({
    id: cfg.id,
    tools: cfg.tools,
    messages: [],
    session: null,
    input: '',
    inputType: 'text',
    loading: false,
    ending: false,
    recording: false,
    transcribing: false,
    error: '',
    helper: '',
    now: Date.now(),
    recorder: null,
    stream: null,
    chunks: [],
    recordTimer: null,

    async init() {
        const { ok, data } = await api(`/api/sessions/${this.id}`);
        if (ok) {
            this.session = data.session;
            this.messages = data.messages || [];
            this.$nextTick(() => this.scroll());
        } else {
            this.error = data.error || 'Unable to load session. Please refresh.';
        }
        setInterval(() => (this.now = Date.now()), 30000);
        window.addEventListener('beforeunload', () => this.stopStream());
        this.$watch('messages', () => this.$nextTick(() => this.scroll()));
    },

    get isVoice() { return !!this.session && this.session.voice_turn_limit > 0; },
    get closed() { return !!this.session && ['completed', 'flagged'].includes(this.session.status); },
    get used() {
        return this.messages.filter(m => m.role === 'user' && (this.isVoice || m.input_type !== 'voice_transcript')).length;
    },
    get remaining() {
        if (!this.session) return 0;
        const limit = this.isVoice ? this.session.voice_turn_limit : this.session.message_limit;
        return Math.max(limit - this.used, 0);
    },
    get composerDisabled() { return this.loading || this.transcribing || this.remaining <= 0 || this.closed; },
    get placeholder() {
        return this.isVoice ? 'Type your message or tap the microphone to speak...' : 'Type what’s on your mind...';
    },
    get duration() {
        void this.now;
        const start = this.session?.started_at || this.session?.created_at;
        if (!start) return 'Less than 1 minute';
        const end = this.session?.ended_at ? new Date(this.session.ended_at).getTime() : Date.now();
        const mins = Math.floor((end - new Date(start).getTime()) / 60000);
        if (!(mins >= 1)) return 'Less than 1 minute';
        return mins === 1 ? '1 minute' : `${mins} minutes`;
    },
    get footerText() {
        if (this.closed) return 'This session is closed. End the session to see your summary.';
        if (this.remaining <= 0) return 'Message limit reached. End the session to create your summary.';
        if (this.isVoice) {
            if (this.recording) return 'Recording... tap the microphone to stop.';
            if (this.transcribing) return 'Transcribing your voice note...';
            return `${this.remaining} voice turns remaining.`;
        }
        return `${this.remaining} user messages remaining.`;
    },

    // Scroll only the chat box; scrollIntoView would also jump the whole page.
    scroll() {
        const box = this.$refs.end?.parentElement;
        if (box) box.scrollTop = box.scrollHeight;
    },

    async send() {
        if (!this.input.trim() || this.composerDisabled) return;
        this.error = '';
        this.helper = '';
        this.loading = true;
        const content = this.input.trim();
        const sentType = this.inputType;
        this.input = '';
        this.inputType = 'text';
        this.messages.push({ role: 'user', content, input_type: sentType });

        const { ok, data } = await api('/api/ai/chat', {
            method: 'POST',
            body: { session_id: this.id, content, input_type: sentType },
        });
        this.loading = false;

        if (!ok) {
            this.messages.pop();
            this.error = data.error || 'AI response failed.';
            this.input = content;
            this.inputType = sentType;
            if (data.code === 'SESSION_CLOSED' && this.session) this.session.status = 'completed';
            return;
        }
        if (data.flagged && this.session) this.session.status = 'flagged';
        if (data.reply) this.messages.push({ role: 'assistant', content: data.reply, input_type: 'text' });
    },

    onInput() {
        if (this.inputType === 'voice_transcript') this.inputType = 'text';
    },

    onEnter(event) {
        if (event.shiftKey) return;
        event.preventDefault();
        this.send();
    },

    prefillTool(name) {
        if (this.remaining <= 0 || this.closed) {
            this.error = 'You have used all messages in this session. You can end the session to generate your summary, or start another session.';
            return;
        }
        this.input = this.tools[name];
        this.inputType = 'text';
        this.helper = 'Prompt added. You can edit it or send it.';
    },

    stopStream() {
        if (this.recordTimer) clearTimeout(this.recordTimer);
        this.stream?.getTracks().forEach(t => t.stop());
        this.stream = null;
    },

    async toggleRecording() {
        if (this.recording) { this.recorder?.stop(); return; }
        if (!this.isVoice) { this.error = 'Voice input is available only with Voice Quick or Voice Deep.'; return; }
        if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
            this.error = 'Microphone permission is unavailable. You can continue by typing.';
            return;
        }
        this.error = '';
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            this.chunks = [];
            const type = PREFERRED_TYPES.find(t => MediaRecorder.isTypeSupported(t));
            const recorder = new MediaRecorder(this.stream, type ? { mimeType: type } : undefined);
            this.recorder = recorder;
            recorder.ondataavailable = e => { if (e.data.size) this.chunks.push(e.data); };
            recorder.onstop = () => this.transcribe(recorder.mimeType);
            recorder.start();
            this.recording = true;
            this.recordTimer = setTimeout(() => { if (recorder.state === 'recording') recorder.stop(); }, MAX_RECORDING_MS);
        } catch {
            this.error = 'Microphone permission is unavailable. You can continue by typing.';
        }
    },

    async transcribe(mimeType) {
        this.recording = false;
        this.transcribing = true;
        this.stopStream();
        try {
            const blob = new Blob(this.chunks, { type: mimeType || 'audio/webm' });
            const form = new FormData();
            form.append('audio', blob, (mimeType || '').includes('mp4') ? 'voice.m4a' : 'voice.webm');
            form.append('session_id', this.id);
            const { ok, data } = await api('/api/ai/transcribe', { method: 'POST', form });
            if (!ok) throw new Error(data.error || 'Voice transcription failed.');
            this.input = data.text;
            this.inputType = 'voice_transcript';
        } catch (e) {
            this.error = e.message || 'Voice transcription failed. Please try again.';
        } finally {
            this.transcribing = false;
            this.chunks = [];
        }
    },

    async end() {
        this.error = '';
        this.ending = true;
        const { ok, data } = await api(`/api/sessions/${this.id}/end`, { method: 'POST' });
        if (ok && data.summary?.session_id) {
            location.href = `/summary/${data.summary.session_id}`;
            return;
        }
        this.error = data.error || 'Unable to end session. Please try again.';
        this.ending = false;
    },
});
