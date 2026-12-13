const KEY = 'innerspace_journal_draft';

// Device-local only: nothing is sent to the server.
export default () => ({
    text: '',
    saved: '',
    init() { this.text = localStorage.getItem(KEY) || ''; },
    save() {
        localStorage.setItem(KEY, this.text);
        this.saved = 'Journal saved on this device.';
    },
});
