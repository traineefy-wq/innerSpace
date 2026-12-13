import Alpine from 'alpinejs';
import chatPage from './chat';
import moodPage from './mood';
import pricingPage from './pricing';
import journalPage from './journal';

window.Alpine = Alpine;
Alpine.data('chatPage', chatPage);
Alpine.data('moodPage', moodPage);
Alpine.data('pricingPage', pricingPage);
Alpine.data('journalPage', journalPage);
Alpine.start();

/* ---- Async controls (no framework needed) ----
   Forms: disable [data-async] buttons + show spinner once submitted.
   Links: [data-pending] show spinner (and optional label) while navigating. */
document.addEventListener('submit', (event) => {
    const form = event.target;
    setTimeout(() => {
        if (event.defaultPrevented) return;
        form.querySelectorAll('[data-async]').forEach((btn) => {
            btn.classList.add('is-busy');
            btn.disabled = true;
            if (btn.dataset.busyLabel) {
                const label = btn.querySelector('[data-label]');
                if (label) label.textContent = btn.dataset.busyLabel;
            }
        });
    }, 0);
});

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-pending]');
    if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    const href = link.getAttribute('href') || '';
    if (href.startsWith('#') || link.target === '_blank') return;
    link.classList.add('is-pending');
    link.setAttribute('aria-busy', 'true');
    if (link.dataset.pendingLabel) {
        const label = link.querySelector('[data-label]');
        if (label) label.textContent = link.dataset.pendingLabel;
    }
});

// Back/forward cache: clear stale spinners.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('.is-busy, .is-pending').forEach((el) => {
        el.classList.remove('is-busy', 'is-pending');
        el.removeAttribute('aria-busy');
        if ('disabled' in el) el.disabled = false;
    });
});
