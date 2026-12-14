import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, CircleAlert, LockKeyhole, TicketCheck, UsersRound } from 'lucide-react';
import { useRef, useState } from 'react';
import { Countdown, EmptyState, PageHeading, Portrait, Schedule, Status } from '../../components/public/PublicContent';
import VoteDialog from '../../components/public/VoteDialog';
import VoteHistory from '../../components/public/VoteHistory';
import { categories, formatRupiah, periodLabel } from '../../lib/public';

export default function Voting({ periode, kontestan, checkout, riwayat }) {
    const { url } = usePage();
    const requested = new URL(url, window.location.origin).searchParams.get('kontestan');
    const preliminary = kontestan.find((candidate) => String(candidate.id) === requested);
    const [category, setCategory] = useState(preliminary?.kategori ?? '');
    const [detailsOpen, setDetailsOpen] = useState(false);
    const [requestError, setRequestError] = useState('');
    const form = useForm({ checkout_id: checkout.id, kontestan_id: preliminary?.id ?? '', quantity: 1, supporter: '', comment: '' });
    const trigger = useRef(null);
    const firstField = useRef(null);
    const errorSummary = useRef(null);
    const voteOpen = periode?.fase === 'terbuka';
    const candidates = kontestan.filter((candidate) => candidate.kategori === category);
    const selected = candidates.find((candidate) => candidate.id === form.data.kontestan_id);
    const quantity = Number(form.data.quantity);
    const validQuantity = Number.isInteger(quantity) && quantity >= 1 && quantity <= checkout.max_quantity;
    const total = formatRupiah(validQuantity ? quantity * checkout.unit_price : 0);
    const error = requestError || Object.values(form.errors)[0];

    function changeCategory(value) {
        setCategory(value);
        form.setData('kontestan_id', '');
    }

    function closeDetails() {
        setDetailsOpen(false);
        window.requestAnimationFrame(() => trigger.current?.focus());
    }

    function showError(message = '') {
        setRequestError(message);
        window.requestAnimationFrame(() => errorSummary.current?.focus());
        return false;
    }

    function submit(event) {
        event.preventDefault();
        if (!selected || !validQuantity || !checkout.available || form.processing) return;
        setRequestError('');
        form.post('/voting', {
            preserveScroll: true,
            onError: () => showError(),
            onHttpException: (response) => showError(response.status === 419
                ? 'Sesi kedaluwarsa. Muat ulang halaman sebelum mencoba lagi.'
                : 'Pembayaran belum bisa disiapkan. Coba lagi sebentar.'),
            onNetworkError: () => showError('Koneksi terputus. Silakan coba lagi dengan pilihan yang sama.'),
        });
    }

    return (
        <>
            <Head title="Voting" />
            <PageHeading title="Berikan suara">Pilih kategori dan kontestan yang ingin Anda dukung.</PageHeading>
            <div className="container content-section voting-layout">
                <aside className="voting-aside" aria-labelledby="price-title">
                    <span className="feature-icon"><TicketCheck size={23} aria-hidden="true" /></span>
                    <h2 id="price-title">{formatRupiah(checkout.unit_price)} per suara</h2>
                    <p className="muted">Suara masuk ke klasemen setelah pembayaran terverifikasi.</p>
                    <div className="voting-period">
                        <Status period={periode} />
                        {periode && <><p className="period-label">{periode.nama_periode}</p><Schedule period={periode} /><Countdown period={periode} /></>}
                    </div>
                    {checkout.pending_url && <Link className="text-link" href={checkout.pending_url}>Lanjutkan pembayaran terakhir <ArrowRight size={16} aria-hidden="true" /></Link>}
                    <a className="text-link" href="#riwayat-pembayaran">Riwayat pembayaran <ArrowRight size={16} aria-hidden="true" /></a>
                </aside>
                <section className="ballot" aria-label="Pilihan kontestan">
                    {!voteOpen ? <EmptyState title={periodLabel(periode)} icon={LockKeyhole}
                        action={<Link className="text-link" href="/klasemen">Lihat klasemen <ArrowRight size={17} aria-hidden="true" /></Link>}>
                        Pesanan baru tersedia selama periode pemilihan dibuka.
                    </EmptyState> : !kontestan.length ? <EmptyState title="Kontestan belum tersedia" icon={UsersRound}>
                        Pilihan akan tampil setelah kontestan ditambahkan pada periode ini.
                    </EmptyState> : (
                        <>
                            <fieldset className="ballot-fieldset">
                                <legend>Pilih kategori</legend>
                                <div className="category-switch vote-categories">
                                    {categories.map((value) => (
                                        <label key={value}>
                                            <input type="radio" name="vote_category" value={value} checked={category === value}
                                                onChange={() => changeCategory(value)} />
                                            <span>{value}</span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            {category && (
                                <fieldset className="ballot-fieldset">
                                    <legend>Pilih kontestan {category}</legend>
                                    {candidates.length ? <div className="ballot-options">
                                        {candidates.map((candidate) => (
                                            <label className="ballot-option" key={candidate.id}>
                                                <input type="radio" name="kontestan_id" value={candidate.id} checked={selected?.id === candidate.id}
                                                    onChange={() => form.setData('kontestan_id', candidate.id)} />
                                                <Portrait contestant={candidate} decorative />
                                                <span><strong>{candidate.nama}</strong><small>No. {candidate.nomor_peserta} · {candidate.asal_instansi}</small></span>
                                            </label>
                                        ))}
                                    </div> : <p className="muted">Belum ada kontestan {category}.</p>}
                                </fieldset>
                            )}
                            {!checkout.available && <p className="muted">Pembayaran belum tersedia.</p>}
                            <button ref={trigger} className="button button--dark review-vote" type="button"
                                onClick={() => setDetailsOpen(true)} disabled={!selected || !checkout.available}>
                                Lanjut <ArrowRight size={17} aria-hidden="true" />
                            </button>
                        </>
                    )}
                </section>
            </div>
            <VoteHistory history={riwayat} />
            {detailsOpen && (
                <VoteDialog title="Rincian dukungan" onDismiss={closeDetails} busy={form.processing} focusRef={firstField}>
                    <p className="vote-dialog-intro">{selected?.nama} · {selected?.kategori}</p>
                    {error && <div className="form-alert" role="alert" tabIndex={-1} ref={errorSummary}>
                        <CircleAlert size={20} aria-hidden="true" /><p>{error}</p>
                    </div>}
                    <form className="vote-order-fields" onSubmit={submit}>
                        <div className="field">
                            <label htmlFor="quantity">Jumlah suara</label>
                            <input id="quantity" ref={firstField} name="quantity" type="number" min="1" max={checkout.max_quantity} step="1" inputMode="numeric"
                                required disabled={form.processing} aria-describedby="quantity-hint" aria-invalid={Boolean(form.errors.quantity)}
                                value={form.data.quantity} onChange={(event) => form.setData('quantity', event.target.value)} />
                            <p className="field-hint" id="quantity-hint">1–{checkout.max_quantity} suara per transaksi.</p>
                        </div>
                        <div className="field">
                            <label htmlFor="supporter">Nama tampilan (opsional)</label>
                            <input id="supporter" name="supporter" maxLength="40" placeholder="Pendukung" disabled={form.processing}
                                value={form.data.supporter} onChange={(event) => form.setData('supporter', event.target.value)} />
                        </div>
                        <div className="field">
                            <label htmlFor="comment">Pesan dukungan (opsional)</label>
                            <textarea id="comment" name="comment" rows="3" maxLength="280" aria-describedby="comment-hint" disabled={form.processing}
                                value={form.data.comment} onChange={(event) => form.setData('comment', event.target.value)} />
                            <p className="field-hint" id="comment-hint">Pesan dan nama tampilan akan tampil setelah pembayaran berhasil. Maksimal 280 karakter.</p>
                        </div>
                        <div className="vote-total"><span>Total pembayaran</span><strong>{total}</strong></div>
                        <div className="button-row">
                            <button className="button button--outline" type="button" disabled={form.processing} onClick={closeDetails}>Kembali</button>
                            <button className="button button--dark" type="submit" disabled={!validQuantity || form.processing}>
                                {form.processing ? 'Menyiapkan pembayaran…' : 'Lanjut ke pembayaran'} <ArrowRight size={17} aria-hidden="true" />
                            </button>
                        </div>
                    </form>
                </VoteDialog>
            )}
        </>
    );
}
