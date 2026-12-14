import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, CalendarDays, TicketCheck, UserRoundCheck, UsersRound } from 'lucide-react';
import { useState } from 'react';
import { AdminHeader, PeriodPicker, PeriodStatus, periodUrl } from '../../components/admin/AdminUi';
import RefreshReport from '../../components/admin/RefreshReport';
import { CategoryPicker, VoteChart } from '../../components/admin/VoteReport';
import { formatNumber, formatSchedule } from '../../lib/public';

const path = '/admin/dashboard';
const liveProps = ['laporan', 'pilihan_periode'];

export default function Dashboard({ laporan, total_pemilih, pilihan_periode }) {
    const [category, setCategory] = useState('Kakang');
    const { url } = usePage();
    const period = laporan.periode;
    const selectedPeriod = new URL(url, window.location.origin).searchParams.has('periode_id');
    const isLive = !selectedPeriod || laporan.status_hasil !== 'final';
    const metrics = [
        { label: 'Kontestan', value: laporan.total_kontestan, Icon: UsersRound },
        { label: 'Pemilih terdaftar', value: total_pemilih, Icon: UserRoundCheck },
        { label: 'Suara masuk', value: laporan.total_suara, Icon: TicketCheck },
    ];

    return (
        <>
            <AdminHeader title="Dashboard admin" description="Pantau kontestan, pemilih, dan perolehan suara dalam satu periode."
                action={<PeriodPicker path={path} period={period} options={pilihan_periode} />} />
            <dl className="admin-stats" aria-label="Ringkasan voting">
                {metrics.map(({ label, value, Icon }) => (
                    <div className="admin-stat" key={label}>
                        <span className="admin-stat-icon"><Icon size={20} aria-hidden="true" /></span>
                        <dt>{label}</dt><dd className="admin-stat-value">{formatNumber(value)}</dd>
                    </div>
                ))}
                <div className="admin-stat admin-stat--period">
                    <span className="admin-stat-icon"><CalendarDays size={20} aria-hidden="true" /></span>
                    <dt>Status periode</dt><dd><PeriodStatus period={period} /></dd>
                </div>
            </dl>
            <div className="admin-dashboard-grid">
                <section className="admin-panel">
                    <div className="admin-panel-heading">
                        <div><h2>Suara per kontestan</h2><p>{period?.nama_periode ?? 'Pilih periode untuk membaca rekap.'}</p></div>
                        <CategoryPicker category={category} onChange={setCategory} />
                    </div>
                    <VoteChart data={laporan.kategori[category]} category={category} />
                    <div className="admin-chart-footer">
                        <Link className="text-link" href={periodUrl('/admin/hasil-voting', period?.id)}>Lihat tabel hasil <ArrowRight size={17} aria-hidden="true" /></Link>
                        {isLive && <RefreshReport lastUpdate={laporan.diperbarui_pada} only={liveProps} manual={false} />}
                    </div>
                </section>
                <aside className="admin-dashboard-aside" aria-label="Ringkasan periode dan kategori">
                    <section className="admin-panel">
                        <h2>Suara per kategori</h2>
                        <dl className="admin-category-totals">
                            <div><dt>Kakang</dt><dd>{formatNumber(laporan.kategori.Kakang.total_suara)}</dd></div>
                            <div><dt>Senduk</dt><dd>{formatNumber(laporan.kategori.Senduk.total_suara)}</dd></div>
                        </dl>
                    </section>
                    <section className="admin-panel admin-period-summary">
                        <h2>{period?.nama_periode ?? 'Jadwal voting'}</h2>
                        {period ? <dl>
                            <dt>Mulai</dt><dd><time dateTime={period.tanggal_mulai}>{formatSchedule(period.tanggal_mulai)}</time></dd>
                            <dt>Selesai</dt><dd><time dateTime={period.tanggal_selesai}>{formatSchedule(period.tanggal_selesai)}</time></dd>
                        </dl> : <p>Jadwal tampil setelah periode ditambahkan.</p>}
                        <Link className="text-link" href="/admin/periode">Kelola periode <ArrowRight size={16} aria-hidden="true" /></Link>
                    </section>
                </aside>
            </div>
        </>
    );
}
