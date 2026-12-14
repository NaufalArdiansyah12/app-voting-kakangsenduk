import { Head, Link, router, usePoll } from '@inertiajs/react';
import { ArrowRight, RefreshCw, Trophy } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, PageHeading, Portrait } from '../../components/public/PublicContent';
import { categories, formatNumber, formatSchedule } from '../../lib/public';

export default function Results({ title, halaman_hasil, laporan }) {
    const [category, setCategory] = useState('Kakang');
    const data = laporan.kategori[category];
    const final = laporan.status_hasil === 'final';
    const finalLabel = final ? 'Hasil akhir' : laporan.periode ? 'Hasil sementara' : 'Belum ada hasil';

    return (
        <>
            <Head title={title} />
            <PageHeading title={title}>
                {halaman_hasil ? 'Rekap suara publik untuk Kakang dan Senduk Ponorogo.' : 'Pantau peringkat kontestan dari perolehan suara publik.'}
            </PageHeading>
            <section className="container content-section report" aria-label="Rekap suara">
                <div className="report-context">
                    <div><h2>{laporan.periode?.nama_periode ?? 'Pemilihan Kakang Senduk'}</h2><span className="status">{finalLabel}</span></div>
                    {final ? <p className="muted">Voting ditutup <time dateTime={laporan.periode.tanggal_selesai}>{formatSchedule(laporan.periode.tanggal_selesai)}</time></p>
                        : <LiveStatus lastUpdate={laporan.diperbarui_pada} hasPeriod={Boolean(laporan.periode)} />}
                </div>
                <fieldset className="category-switch">
                    <legend className="visually-hidden">Kategori hasil</legend>
                    {categories.map((item) => (
                        <label key={item}>
                            <input type="radio" name="kategori-hasil" value={item} checked={category === item} onChange={() => setCategory(item)} />
                            <span>{item}</span>
                        </label>
                    ))}
                </fieldset>
                {data.peringkat.length ? (
                    <>
                        {data.total_suara > 0 && <div className="podium" aria-label={`Tiga posisi teratas ${category}`}>
                            {data.podium.map((contestant) => (
                                <article className="podium-card" key={contestant.id}>
                                    <span className="podium-rank"><Trophy size={16} aria-hidden="true" /> Peringkat {contestant.peringkat}</span>
                                    <Portrait contestant={contestant} decorative />
                                    <h3><Link href={`/kontestan/${contestant.id}`}>{contestant.nama}</Link></h3>
                                    <p>{formatNumber(contestant.jumlah_suara)} suara · {formatNumber(contestant.persentase)}%</p>
                                </article>
                            ))}
                        </div>}
                        <div className="ranking-header"><h2>Peringkat {category}</h2><span>{formatNumber(data.total_suara)} total suara</span></div>
                        <div className="ranking-scroll" role="region" aria-label={`Tabel peringkat ${category}`} tabIndex={0}>
                            <table className="ranking-table">
                                <thead><tr><th scope="col">Peringkat</th><th scope="col">Kontestan</th><th scope="col">Suara</th><th scope="col">Persentase</th></tr></thead>
                                <tbody>{data.peringkat.map((contestant) => (
                                    <tr key={contestant.id}>
                                        <td>{contestant.peringkat}</td>
                                        <th scope="row"><Link className="ranking-person" href={`/kontestan/${contestant.id}`}>
                                            <Portrait contestant={contestant} decorative /><span>{contestant.nama}<small>No. {contestant.nomor_peserta}</small></span>
                                        </Link></th>
                                        <td>{formatNumber(contestant.jumlah_suara)}</td>
                                        <td><div className="percent-cell"><meter aria-label={`Persentase ${contestant.nama}`} min={0} max={100} value={contestant.persentase} />
                                            <span>{formatNumber(contestant.persentase)}%</span></div></td>
                                    </tr>
                                ))}</tbody>
                            </table>
                        </div>
                    </>
                ) : <EmptyState icon={Trophy} title={laporan.periode ? `Belum ada hasil ${category}` : 'Hasil belum tersedia'}
                    action={<Link className="text-link" href="/kontestan">Lihat kontestan <ArrowRight size={17} aria-hidden="true" /></Link>}>
                    {laporan.periode ? 'Peringkat akan ditampilkan setelah kontestan tersedia.' : 'Rekap suara akan tampil setelah periode pemilihan tersedia.'}
                </EmptyState>}
                {halaman_hasil && final && <p className="report-note">Hasil ini mencerminkan suara publik pada periode terpilih.</p>}
            </section>
        </>
    );
}

function LiveStatus({ lastUpdate, hasPeriod }) {
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);
    const fail = () => { setFailed(true); return false; };
    const options = {
        only: ['laporan'],
        showProgress: false,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
        onSuccess: () => setFailed(false),
        onError: fail,
        onHttpException: fail,
        onNetworkError: fail,
    };
    usePoll(15000, options, { background: 'pause', mode: 'rest' });

    return (
        <div className="live-status">
            <span role="status">
                {failed ? 'Pembaruan gagal. Data terakhir tetap ditampilkan.' : busy ? 'Memperbarui…' : hasPeriod ? <>
                    Diperbarui <time dateTime={lastUpdate}>{formatSchedule(lastUpdate)}</time>
                </> : ''}
            </span>
            <button className="button button--outline" type="button" disabled={busy} onClick={() => router.reload(options)}>
                <RefreshCw size={16} aria-hidden="true" /> Perbarui
            </button>
        </div>
    );
}
