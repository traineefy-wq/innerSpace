import { api } from './api';

export default (cfg) => ({
    mood: cfg.mood,
    billing: 'one_time',
    loadingPlan: null,
    paymentSuccess: false,
    redirecting: false,
    slow: false,
    sessionId: null,
    paymentId: null,
    error: '',
    notice: '',

    get busy() { return !!this.loadingPlan || this.paymentSuccess || this.redirecting; },

    openSession(id) {
        this.paymentSuccess = true;
        this.redirecting = true;
        this.sessionId = id;
        setTimeout(() => (this.slow = true), 3000);
        setTimeout(() => (location.href = `/session/${id}`), 800);
    },

    async select(type) {
        if (this.busy) return;
        this.loadingPlan = type;
        this.error = '';
        this.notice = '';

        const created = await api('/api/sessions', { method: 'POST', body: { session_type: type, mood_checkin_id: this.mood || undefined } });
        if (!created.ok) { this.fail(created.data.error || 'Unable to create session.'); return; }
        const session = created.data;

        const orderRes = await api('/api/payments/create-order', { method: 'POST', body: { session_type: type, session_id: session.id } });
        if (!orderRes.ok) { this.fail(orderRes.data.error || 'Unable to start payment. Please try again.'); return; }
        const order = orderRes.data;

        // Server flag: no Razorpay keys configured => local bypass, no payment taken.
        if (order.mode === 'bypass') { this.openSession(session.id); return; }

        try {
            await this.loadCheckout();
        } catch {
            this.fail('Could not load the payment window. Check your connection and try again.');
            return;
        }

        const rz = new window.Razorpay({
            key: order.key,
            amount: order.amount,
            currency: 'INR',
            name: 'InnerSpace Global',
            description: 'AI wellness session',
            order_id: order.order_id,
            handler: async (res) => {
                this.paymentSuccess = true;
                this.redirecting = true;
                this.sessionId = session.id;
                this.paymentId = res.razorpay_payment_id || null;
                setTimeout(() => (this.slow = true), 3000);

                const verify = await api('/api/payments/verify', {
                    method: 'POST',
                    body: { ...res, session_type: type, session_id: session.id },
                });
                if (!verify.ok) {
                    this.redirecting = false;
                    this.error = verify.data.error || 'Payment verification failed. Please contact support with your payment ID.';
                    return;
                }
                location.href = `/session/${session.id}`;
            },
            modal: { ondismiss: () => (this.loadingPlan = null) },
        });
        rz.on?.('payment.failed', () => (this.loadingPlan = null));
        rz.open();
    },

    fail(message) {
        this.loadingPlan = null;
        this.error = message;
    },

    loadCheckout() {
        if (window.Razorpay) return Promise.resolve();
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = 'https://checkout.razorpay.com/v1/checkout.js';
            s.onload = () => (window.Razorpay ? resolve() : reject());
            s.onerror = reject;
            document.body.appendChild(s);
        });
    },

    subscribe() {
        this.notice = 'Subscription will be enabled after Razorpay subscription setup.';
    },
});
