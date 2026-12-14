import { useEffect, useEffectEvent, useState } from 'react';

export default function SnapCheckout({ config, onFinish, onUnavailable }) {
    const [loading, setLoading] = useState(true);
    const finish = useEffectEvent(() => onFinish());
    const unavailable = useEffectEvent(() => onUnavailable());

    useEffect(() => {
        let active = true;
        let snap;
        const script = document.createElement('script');
        script.src = config.script_url;
        script.dataset.clientKey = config.client_key;
        script.async = true;

        function fallback() {
            if (!active) return;
            active = false;
            unavailable();
        }

        const timer = window.setTimeout(fallback, 8000);
        script.onerror = fallback;
        script.onload = () => {
            if (!active) return;
            window.clearTimeout(timer);
            snap = window.snap;
            try {
                snap.embed(config.token, {
                    embedId: 'midtrans-snap-checkout',
                    onSuccess: () => { if (active) finish(); },
                    onPending: () => { if (active) finish(); },
                    onError: () => { if (active) finish(); },
                    onClose: () => { if (active) finish(); },
                });
                setLoading(false);
            } catch {
                fallback();
            }
        };
        document.head.append(script);

        return () => {
            active = false;
            window.clearTimeout(timer);
            snap?.hide?.();
            script.remove();
        };
    }, [config]);

    return (
        <>
            {loading && <p className="vote-dialog-intro" role="status">Membuka Snap Midtrans…</p>}
            <div id="midtrans-snap-checkout" aria-label="Checkout Midtrans" />
        </>
    );
}
