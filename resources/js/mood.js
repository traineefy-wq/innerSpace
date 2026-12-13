import { api } from './api';

const SCORE_FOR = { Awful: 2, 'Not good': 4, Okay: 5, Good: 7, Great: 9 };

export default () => ({
    score: 7,
    mood: 'Good',
    emotions: ['Stressed'],
    note: '',
    safe: true,
    loading: false,
    error: '',
    unsafe: false,

    pick(label) {
        this.mood = label;
        this.score = SCORE_FOR[label];
    },

    toggle(emotion) {
        this.emotions = this.emotions.includes(emotion)
            ? this.emotions.filter(e => e !== emotion)
            : [...this.emotions, emotion];
    },

    async submit() {
        this.error = '';
        this.unsafe = false;
        if (!this.emotions.length) { this.error = 'Please pick at least one feeling.'; return; }
        this.loading = true;
        const { ok, data } = await api('/api/mood-checkin', {
            method: 'POST',
            body: { mood_score: this.score, emotions: this.emotions, note: this.note, is_safe_now: this.safe },
        });
        if (ok) { location.href = `/pricing?mood=${data.id}`; return; }
        this.loading = false;
        this.unsafe = data.code === 'UNSAFE_NOW';
        this.error = data.error || 'Unable to save mood check-in.';
    },
});
