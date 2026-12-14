import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { formatNumber, formatRupiah, formatSchedule, paymentStatuses } from '../../lib/public';

export default function VoteHistory({ history }) {
    return (
        <section className="container content-section vote-history" id="riwayat-pembayaran" aria-labelledby="vote-history-title">
            <h2 id="vote-history-title">Riwayat pembayaran</h2>
            {history.data.length ? (
                <ul className="vote-history-list" role="list">
                    {history.data.map((order) => (
                        <li key={order.id}>
                            <div>
                                <h3>{order.contestant}</h3>
                                <p>{order.category} · {formatNumber(order.quantity)} suara · <time dateTime={order.created_at}>{formatSchedule(order.created_at)}</time></p>
                                {order.comment && <p className="vote-history-comment">{order.comment}</p>}
                            </div>
                            <div className="vote-history-status">
                                <strong>{formatRupiah(order.amount)}</strong>
                                <span className={`status${order.status === 'paid' ? ' status--open' : ''}`}>{paymentStatuses[order.status]}</span>
                                <Link className="text-link" href={order.url} aria-label={`Lihat pesanan untuk ${order.contestant}`}>
                                    Lihat pesanan <ArrowRight size={16} aria-hidden="true" />
                                </Link>
                            </div>
                        </li>
                    ))}
                </ul>
            ) : <p className="muted">Pesanan voting Anda akan tampil di sini.</p>}
            {(history.prev_page_url || history.next_page_url) && (
                <nav className="button-row vote-history-pages" aria-label="Halaman riwayat pembayaran">
                    {history.prev_page_url && <Link className="button button--outline" href={history.prev_page_url}>Sebelumnya</Link>}
                    {history.next_page_url && <Link className="button button--outline" href={history.next_page_url}>Berikutnya</Link>}
                </nav>
            )}
        </section>
    );
}
