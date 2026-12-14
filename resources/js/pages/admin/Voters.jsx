import { useState } from 'react';
import { UserCheck, UserRoundX, UsersRound } from 'lucide-react';
import { ActionDialog, AdminEmpty, AdminHeader, ListFilters, PageLinks, PeriodStatus } from '../../components/admin/AdminUi';
import { formatNumber } from '../../lib/public';

const path = '/admin/pemilih';

export default function Voters({ pemilih, periode, filter, pilihan_periode }) {
    const [action, setAction] = useState(null);

    function changeStatus(voter, trigger) {
        const deactivate = voter.status === 'Aktif';
        setAction({
            method: 'patch',
            url: `${path}/${voter.id}/status`,
            data: {
                status: deactivate ? 'Nonaktif' : 'Aktif',
                ...Object.fromEntries(Object.entries(filter).filter(([, value]) => value !== null && value !== '')),
            },
            title: deactivate ? 'Nonaktifkan pemilih?' : 'Aktifkan pemilih?',
            description: deactivate ? `${voter.nama} tidak dapat memberikan suara selama akunnya nonaktif. Suara yang sudah masuk tetap tercatat.`
                : `${voter.nama} dapat membeli suara saat voting dibuka.`,
            confirm: deactivate ? 'Nonaktifkan pemilih' : 'Aktifkan pemilih',
            danger: deactivate,
            trigger,
        });
    }

    return (
        <>
            <AdminHeader title="Pemilih" description="Pantau jumlah suara terverifikasi per kategori dan kelola status akun pemilih." />
            <section className="admin-panel" aria-label="Daftar pemilih">
                <div className="admin-panel-heading"><div><h2>{periode?.nama_periode ?? 'Daftar pemilih'}</h2><p>{formatNumber(pemilih.total)} pemilih</p></div><PeriodStatus period={periode} /></div>
                <ListFilters key={JSON.stringify(filter)} path={path} filters={filter} currentPeriod={periode} periods={pilihan_periode} searchLabel="Cari nama atau email" />
                {!pemilih.data.length ? <AdminEmpty icon={UsersRound} title={filter.keyword ? 'Tidak ada pemilih yang cocok' : 'Belum ada pemilih'}>
                    {filter.keyword ? 'Coba nama atau alamat email lain.' : 'Akun pemilih muncul setelah pendaftaran selesai.'}
                </AdminEmpty> : (
                    <div className="admin-table-wrap" role="region" aria-label="Tabel pemilih" tabIndex={0}>
                        <table className="admin-table admin-table--voters">
                            <thead><tr><th scope="col">Pemilih</th><th scope="col">Nomor HP</th><th scope="col">Kakang</th><th scope="col">Senduk</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                            <tbody>{pemilih.data.map((voter) => (
                                <tr key={voter.id}>
                                    <th scope="row"><div className="admin-person"><span className="admin-avatar" aria-hidden="true">{voter.nama.trim().slice(0, 1).toUpperCase()}</span>
                                        <span>{voter.nama}<small>{voter.email}</small></span></div></th>
                                    <td>{voter.no_hp || '—'}</td>
                                    <td className="admin-number">{periode ? formatNumber(voter.suara_kakang) : '—'}</td>
                                    <td className="admin-number">{periode ? formatNumber(voter.suara_senduk) : '—'}</td>
                                    <td><span className={`admin-pill admin-pill--${voter.status === 'Aktif' ? 'good' : 'neutral'}`}>{voter.status}</span></td>
                                    <td><button className="admin-icon-button" type="button" aria-label={`${voter.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'} ${voter.nama}`}
                                        onClick={(event) => changeStatus(voter, event.currentTarget)}>
                                        {voter.status === 'Aktif' ? <UserRoundX size={17} aria-hidden="true" /> : <UserCheck size={17} aria-hidden="true" />}
                                    </button></td>
                                </tr>
                            ))}</tbody>
                        </table>
                    </div>
                )}
                <PageLinks page={pemilih} label="Halaman pemilih" />
            </section>
            {action && <ActionDialog action={action} onClose={() => setAction(null)} />}
        </>
    );
}
