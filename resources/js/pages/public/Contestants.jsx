import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Search, UsersRound } from 'lucide-react';
import { ContestantCard, EmptyState, PageHeading, Status } from '../../components/public/PublicContent';
import { categories, formatNumber, voteUrl } from '../../lib/public';

export default function Contestants({ periode, kontestan, filter }) {
    const admin = usePage().props.auth?.user?.role === 'admin';
    const resetUrl = filter.periode_id ? `/kontestan?periode_id=${encodeURIComponent(filter.periode_id)}` : '/kontestan';

    return (
        <>
            <Head title="Kontestan" />
            <PageHeading title="Kontestan">Kenali kandidat Kakang dan Senduk Ponorogo sebelum menentukan pilihan.</PageHeading>
            <section className="container content-section catalogue" aria-label="Daftar kontestan">
                <div className="catalogue-context">
                    <p>{periode?.nama_periode ?? 'Pemilihan Kakang Senduk'}</p><Status period={periode} />
                </div>
                <Filters key={JSON.stringify(filter)} filter={filter} resetUrl={resetUrl} />
                <p className="results-count" aria-live="polite">{formatNumber(kontestan.total)} kontestan</p>
                {kontestan.data.length ? (
                    <div className="contestant-grid">
                        {kontestan.data.map((contestant) => <ContestantCard key={contestant.id} contestant={contestant} period={periode}
                            voteLink={!admin && periode?.fase === 'terbuka' ? voteUrl(contestant) : null} />)}
                    </div>
                ) : (
                    <EmptyState icon={UsersRound} title={filter.keyword || filter.kategori ? 'Tidak ada kontestan yang cocok' : 'Kontestan belum tersedia'}
                        action={(filter.keyword || filter.kategori) && <Link className="button button--outline" href={resetUrl} preserveScroll>Tampilkan semua kontestan</Link>}>
                        {filter.keyword || filter.kategori ? 'Coba kata kunci lain atau ubah kategori.' : 'Daftar kontestan akan tampil setelah peserta diumumkan.'}
                    </EmptyState>
                )}
                {kontestan.last_page > 1 && (
                    <nav className="pagination" aria-label="Halaman kontestan">
                        {kontestan.prev_page_url ? <Link className="button button--outline" href={kontestan.prev_page_url} preserveScroll><ChevronLeft size={16} /> Sebelumnya</Link> : <span />}
                        <span>Halaman {kontestan.current_page} dari {kontestan.last_page}</span>
                        {kontestan.next_page_url ? <Link className="button button--outline" href={kontestan.next_page_url} preserveScroll>Selanjutnya <ChevronRight size={16} /></Link> : <span />}
                    </nav>
                )}
            </section>
        </>
    );
}

function Filters({ filter, resetUrl }) {
    const form = useForm({ keyword: filter.keyword ?? '', kategori: filter.kategori ?? '' });
    function search(event) {
        event.preventDefault();
        form.transform((values) => ({
            ...(filter.periode_id ? { periode_id: filter.periode_id } : {}),
            ...(values.keyword.trim() ? { keyword: values.keyword.trim() } : {}),
            ...(values.kategori ? { kategori: values.kategori } : {}),
        }));
        form.get('/kontestan', { preserveScroll: true, preserveState: true });
    }

    return (
        <form className="filter-form" onSubmit={search} aria-label="Saring kontestan">
            <label>Cari nama
                <span className="input-with-icon"><Search size={18} aria-hidden="true" />
                    <input type="search" name="keyword" value={form.data.keyword} maxLength={100} placeholder="Nama kontestan" onChange={(event) => form.setData('keyword', event.target.value)} />
                </span>
            </label>
            <label>Kategori
                <select name="kategori" value={form.data.kategori} onChange={(event) => form.setData('kategori', event.target.value)}>
                    <option value="">Semua kategori</option>{categories.map((category) => <option key={category}>{category}</option>)}
                </select>
            </label>
            <button className="button button--dark" type="submit" disabled={form.processing}>{form.processing ? 'Mencari…' : 'Cari'}</button>
            {(filter.keyword || filter.kategori) && <Link className="button button--plain" href={resetUrl} preserveScroll>Atur ulang</Link>}
        </form>
    );
}
