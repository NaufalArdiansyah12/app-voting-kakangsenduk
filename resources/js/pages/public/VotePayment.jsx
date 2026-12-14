import { Head, Link, router, useHttp } from '@inertiajs/react';
import { ArrowRight, Check } from 'lucide-react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { PageHeading } from '../../components/public/PublicContent';
import SnapCheckout from '../../components/public/SnapCheckout';
import VoteDialog from '../../components/public/VoteDialog';
import { formatNumber, formatRupiah, formatSchedule, paymentStatuses } from '../../lib/public';

const historyUrl = '/voting#riwayat-pembayaran';

function usePaymentStatus(order) {
    const [payment, setPayment] = useState(order);
    const [notice, setNotice] = useState('');
    const refresh = useRef(null);
    const { post, cancel } = useHttp({});
    const check = useEffectEvent(() => post(`/voting/pembayaran/${order.id}/cek`));
    const cancelCheck = useEffectEvent(() => cancel());

    useEffect(() => {
        if (!payment.auto_check) return;

        let stopped = false;
        let checking = false;
        let timer;

        async function update() {
            if (stopped || checking || document.hidden) return;
            checking = true;
            let delay = 6000;

            try {
                const state = await check();
                if (stopped) return;
                setPayment((previous) => ({ ...previous, ...state }));
                setNotice('');
                if (!state.auto_check) stopped = true;
            } catch (error) {
                if (stopped) return;
                if ([401, 403, 419].includes(error.response?.status)) {
                    setNotice('Sesi Anda berakhir. Masuk kembali untuk melihat status pembayaran.');
                    stopped = true;
                } else {
                    setNotice('Status belum dapat diperbarui. Pemeriksaan akan diulang otomatis.');
                    delay = 12000;
                }
            } finally {
                checking = false;
                if (!stopped && !document.hidden) timer = window.setTimeout(update, delay);
            }
        }

        function onVisibilityChange() {
            window.clearTimeout(timer);
            if (!document.hidden) update();
        }

        refresh.current = onVisibilityChange;
        document.addEventListener('visibilitychange', onVisibilityChange);
        update();
        return () => {
            stopped = true;
            refresh.current = null;
            document.removeEventListener('visibilitychange', onVisibilityChange);
            window.clearTimeout(timer);
            if (checking) cancelCheck();
        };
    }, [order.id, payment.auto_check]);

    return { payment, notice, refresh };
}

export default function VotePayment({ order, launch_checkout, snap }) {
    return <PaymentDetails key={order.id} initialOrder={order} launchCheckout={launch_checkout} snap={snap} />;
}

function PaymentDetails({ initialOrder, launchCheckout, snap }) {
    const { payment: order, notice, refresh } = usePaymentStatus(initialOrder);
    const [checkoutFinished, setCheckoutFinished] = useState(false);
    const showSnap = Boolean(launchCheckout && snap && order.checkout_url && !checkoutFinished);
    const redirect = launchCheckout && !snap && order.checkout_url;

    useEffect(() => {
        if (redirect) window.location.replace(redirect);
    }, [redirect]);

    function finishCheckout() {
        setCheckoutFinished(true);
        refresh.current?.();
    }

    return (
        <>
            <Head title="Status pembayaran" />
            <PageHeading title="Status pembayaran" back={{ href: historyUrl, label: 'Riwayat pembayaran' }}>
                {order.contestant} · {order.category}
            </PageHeading>
            <VoteDialog title={order.status === 'pending' ? 'Pembayaran' : paymentStatuses[order.status]}
                onDismiss={() => router.visit(historyUrl)}>
                {order.status === 'paid' && <div className="vote-paid-message">
                    <Check size={22} aria-hidden="true" />
                    <p>{formatNumber(order.quantity)} suara untuk <strong>{order.contestant}</strong> sudah masuk ke klasemen.</p>
                </div>}
                {order.status === 'refunded' && <p>Suara dari pesanan ini dikeluarkan dari klasemen.</p>}
                {order.status === 'failed' && <p>Jika Anda sudah membayar, hubungi panitia sebelum membuat pesanan lain.</p>}
                {redirect && <p className="vote-dialog-intro" role="status">Membuka Snap Midtrans…</p>}
                {showSnap && <SnapCheckout config={snap} onFinish={finishCheckout}
                    onUnavailable={() => window.location.replace(order.checkout_url)} />}
                {!showSnap && !redirect && order.auto_check && <p className="vote-dialog-intro" role="status">Menunggu pembayaran. Status diperiksa otomatis.</p>}
                {notice && <p className="field-error" role="status">{notice}</p>}
                {!showSnap && <dl className="payment-details">
                    <div><dt>Kontestan</dt><dd>{order.contestant} · {order.category}</dd></div>
                    <div><dt>Jumlah suara</dt><dd>{formatNumber(order.quantity)}</dd></div>
                    <div><dt>Total pembayaran</dt><dd>{formatRupiah(order.amount)}</dd></div>
                    {order.status === 'pending' && <div><dt>Batas bayar</dt><dd><time dateTime={order.expires_at}>{formatSchedule(order.expires_at)}</time></dd></div>}
                </dl>}
                <div className="button-row">
                    <Link className="button button--outline" href={historyUrl}>Lihat riwayat</Link>
                    {!showSnap && !redirect && order.checkout_url && <a className="button button--dark" href={order.checkout_url}>Buka Snap Midtrans <ArrowRight size={17} aria-hidden="true" /></a>}
                    {order.status === 'paid' && <Link className="button button--dark" href={order.leaderboard_url}>Lihat klasemen <ArrowRight size={17} aria-hidden="true" /></Link>}
                </div>
            </VoteDialog>
        </>
    );
}
