/* Free exercise widgets. Registered on `alpine:init`, so this must load as a plain
   (non-deferred) script BEFORE the Vite module starts Alpine. Everything stays on the device. */
document.addEventListener('alpine:init', () => {
    const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Alpine.data('breathingExercise', (phases, rounds) => ({
        phases, rounds,
        running: false, done: false,
        round: 1, phaseIndex: 0, left: 0, label: 'Ready when you are',
        scale: 0.7, timer: null,

        start() {
            this.stop(true);
            this.running = true; this.done = false;
            this.round = 1; this.phaseIndex = 0;
            this.enterPhase();
            this.timer = setInterval(() => this.tick(), 1000);
        },
        stop(silent = false) {
            clearInterval(this.timer); this.timer = null;
            this.running = false;
            this.scale = 0.7;
            if (!silent) this.label = 'Paused. Begin when ready.';
        },
        enterPhase() {
            const p = this.phases[this.phaseIndex];
            this.left = p.seconds;
            this.label = p.label;
            // First phase grows, last phase shrinks, middle phases hold.
            if (this.phaseIndex === 0) this.scale = 1.25;
            else if (this.phaseIndex === this.phases.length - 1) this.scale = 0.7;
        },
        tick() {
            this.left -= 1;
            if (this.left > 0) return;
            this.phaseIndex += 1;
            if (this.phaseIndex >= this.phases.length) {
                this.phaseIndex = 0;
                this.round += 1;
                if (this.round > this.rounds) {
                    this.stop(true);
                    this.done = true;
                    this.label = 'Well done';
                    return;
                }
            }
            this.enterPhase();
        },
        circleStyle() {
            const secs = this.running ? this.phases[this.phaseIndex].seconds : 0.4;
            return `transform: scale(${this.scale}); transition-duration: ${reduceMotion() ? 0 : secs}s;`;
        },
        destroy() { clearInterval(this.timer); },
    }));

    Alpine.data('groundingExercise', (steps) => ({
        steps, i: 0, done: false,
        next() {
            if (this.i >= this.steps.length - 1) { this.done = true; return; }
            this.i += 1;
        },
        restart() { this.i = 0; this.done = false; },
    }));

    // Nothing is stored or sent: values live in memory until the page closes.
    Alpine.data('thoughtJournal', () => ({
        values: { situation: '', thought: '', feeling: '', kinder: '' },
        done: false,
        finish() { this.done = true; },
        clear() { this.values = { situation: '', thought: '', feeling: '', kinder: '' }; this.done = false; },
    }));
});
