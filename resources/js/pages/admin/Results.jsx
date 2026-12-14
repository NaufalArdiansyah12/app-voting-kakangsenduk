import { Download } from 'lucide-react';
import { useState } from 'react';
import { AdminHeader, PeriodPicker, PeriodStatus, periodUrl } from '../../components/admin/AdminUi';
import RefreshReport from '../../components/admin/RefreshReport';
import { CategoryPicker, RankingTable, VoteChart } from '../../components/admin/VoteReport';
import { formatNumber } from '../../lib/public';

const path = '/admin/hasil-voting';

export default function Results({ laporan, pilihan_periode }) {
    const [category, setCategory] = useState('Kakang');
    const period = laporan.periode;
    const data = laporan.kategori[category];
    const final = laporan.status_hasil === 'final';

    return (
        <>
            <AdminHeader title="Hasil voting" description="Pantau peringkat, persentase, dan jumlah suara yang tercatat."
                action={<PeriodPicker path={path} period={period} options={pilihan_periode} />} />
            <section className="admin-panel admin-report-toolbar" aria-label="Periode dan ekspor">
                <div><h2>{period?.nama_periode ?? 'Belum ada periode'}</h2>
                    <div className="admin-report-status"><PeriodStatus period={period} />{period && <span>{final ? 'Hasil akhir' : 'Hasil sementara'}</span>}</div>
                </div>
                <div className="admin-report-actions">
                    {period && <>
                        <a className="button button--outline" href={periodUrl('/admin/export/excel', period.id)}><Download size={16} aria-hidden="true" /> XLSX</a>
                        <a className="button button--outline" href={periodUrl('/admin/export/pdf', period.id)}><Download size={16} aria-hidden="true" /> PDF</a>
                    </>}
                    {!final && <RefreshReport lastUpdate={laporan.diperbarui_pada} />}
                </div>
            </section>
            <section className="admin-panel admin-report-panel">
                <div className="admin-panel-heading">
                    <div><h2>Perolehan suara</h2><p>{formatNumber(laporan.total_suara)} suara untuk seluruh kategori</p></div>
                    <CategoryPicker category={category} onChange={setCategory} />
                </div>
                <VoteChart data={data} category={category} />
                <div className="admin-panel-heading admin-ranking-heading"><div><h2>Peringkat {category}</h2><p>{formatNumber(data.total_suara)} suara kategori {category}</p></div></div>
                <RankingTable data={data} category={category} />
            </section>
        </>
    );
}

