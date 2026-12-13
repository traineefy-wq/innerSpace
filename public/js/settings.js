/* Settings > Preferences. Registered on `alpine:init`, so load this as a plain (non-deferred)
   script before the Vite module starts Alpine. Each change is saved straight away via PATCH /api/me. */
document.addEventListener('alpine:init', () => {
    Alpine.data('preferences', (initial) => ({
        memory: !!initial.memory_enabled,
        tone: initial.ai_tone,
        remind: !!initial.reminders_enabled,
        hour: Number(initial.reminder_hour),
        busy: false,
        error: '',
        saved: '',

        async save(patch) {
            this.busy = true; this.error = ''; this.saved = '';
            try {
                const res = await fetch('/api/me', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify(patch),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.error || 'Could not save this setting. Please try again.');
                // Take the server's word for the final values.
                this.memory = !!data.user.memory_enabled;
                this.tone = data.user.ai_tone;
                this.remind = !!data.user.reminders_enabled;
                this.hour = Number(data.user.reminder_hour);
                this.saved = 'Saved';
            } catch (e) {
                this.error = e.message || 'Could not save this setting. Please try again.';
            }
            this.busy = false;
        },

        toggleMemory() { return this.save({ memory_enabled: !this.memory }); },
        setTone(key) { return this.save({ ai_tone: key }); },
        toggleReminders() { return this.save({ reminders_enabled: !this.remind }); },
        setHour(h) { return this.save({ reminder_hour: Number(h) }); },
    }));
});
