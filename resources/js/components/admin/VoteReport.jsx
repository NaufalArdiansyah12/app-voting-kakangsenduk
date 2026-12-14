import { BarChart3 } from 'lucide-react';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { AdminEmpty } from './AdminUi';
import { Portrait } from '../public/PublicContent';
import { categories, formatNumber } from '../../lib/public';

export function CategoryPicker({ category, onChange }) {
    return (
        <fieldset className="admin-category-switch">
            <legend className="visually-hidden">Kategori suara</legend>
            {categories.map((item) => (
                <label key={item}>
                    <input type="radio" name="kategori-suara" value={item} checked={category === item} onChange={() => onChange(item)} />
                    <span>{item}</span>
                </label>
            ))}
        </fieldset>
    );
}

export function VoteChart({ data, category }) {
    if (!data.total_suara) {
        return <AdminEmpty icon={BarChart3} title="Belum ada suara tercatat">
            Grafik kategori {category} akan tampil setelah suara masuk.
        </AdminEmpty>;
    }

    const points = data.peringkat.map((item) => ({
        label: `${item.nomor_peserta} · ${item.nama}`,
        suara: item.jumlah_suara,
    }));

    return (
        <div className="admin-chart-scroll" role="region" aria-label={`Grafik suara ${category}`} tabIndex={0}>
            <ResponsiveContainer width="100%" height={Math.max(180, points.length * 38 + 35)} minWidth={0}>
                <BarChart data={points} layout="vertical" margin={{ top: 4, right: 16, bottom: 5, left: 4 }} accessibilityLayer>
                    <CartesianGrid stroke="var(--admin-line)" horizontal={false} />
                    <XAxis type="number" allowDecimals={false} tick={{ fontSize: 12, fill: 'var(--admin-muted)' }} tickLine={false} axisLine={false} />
                    <YAxis type="category" dataKey="label" width="auto" tickFormatter={(value) => value.length > 18 ? value.slice(0, 17) + '…' : value}
                        tick={{ fontSize: 12, fill: 'var(--ink)' }} tickLine={false} axisLine={false} />
                    <Tooltip formatter={(value) => [formatNumber(value), 'Suara']} cursor={{ fill: 'var(--admin-soft)' }}
                        contentStyle={{ borderColor: 'var(--admin-line)', borderRadius: 8 }} />
                    <Bar dataKey="suara" name="Suara" fill={category === 'Kakang' ? 'var(--chart-kakang)' : 'var(--chart-senduk)'} radius={[0, 4, 4, 0]}
                        maxBarSize={19} isAnimationActive={false} />
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}

export function RankingTable({ data, category }) {
    if (!data.peringkat.length) {
        return <AdminEmpty title={`Belum ada peringkat ${category}`}>Kontestan akan muncul setelah ditambahkan pada periode ini.</AdminEmpty>;
    }

    return (
        <div className="admin-table-wrap" role="region" aria-label={`Tabel peringkat ${category}`} tabIndex={0}>
            <table className="admin-table admin-table--ranking">
                <thead><tr><th scope="col">Peringkat</th><th scope="col">Kontestan</th><th scope="col">Suara</th><th scope="col">Persentase</th></tr></thead>
                <tbody>{data.peringkat.map((item) => (
                    <tr key={item.id}>
                        <td className="admin-number">{item.peringkat}</td>
                        <th scope="row"><div className="admin-person"><Portrait contestant={item} decorative />
                            <span>{item.nama}<small>No. {item.nomor_peserta}</small></span></div></th>
                        <td className="admin-number">{formatNumber(item.jumlah_suara)}</td>
                        <td><span className="admin-percentage"><meter min={0} max={100} value={item.persentase} aria-label={`Persentase ${item.nama}`} />
                            {formatNumber(item.persentase)}%</span></td>
                    </tr>
                ))}</tbody>
            </table>
        </div>
    );
}
