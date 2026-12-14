import { Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus, Trash2, UsersRound } from 'lucide-react';
import { useRef, useState } from 'react';
import { ActionDialog, AdminEmpty, AdminHeader, ListFilters, PageLinks, PeriodStatus } from '../../components/admin/AdminUi';
import ContestantDialog from '../../components/admin/ContestantDialog';
import { Portrait } from '../../components/public/PublicContent';
import { formatNumber } from '../../lib/public';

const path = '/admin/kontestan';

export default function Contestants({ periode, kontestan, filter, pilihan_periode, editor }) {
    const [action, setAction] = useState(null);
    const [closing, setClosing] = useState(false);
    const editorTrigger = useRef(null);
    const finalized = periode?.fase === 'berakhir';
    const editablePeriod = pilihan_periode.find((item) => item.id === periode?.id && item.fase !== 'berakhir')
        ?? pilihan_periode.find((item) => item.fase !== 'berakhir');
    const listUrl = (endpoint = path) => {
        const query = new URLSearchParams(Object.entries(filter).filter(([, value]) => value != null && value !== ''));
        return query.size ? `${endpoint}?${query}` : endpoint;
    };
    const rememberTrigger = (event) => { editorTrigger.current = event.currentTarget; };
    const addLink = editablePeriod
        ? <Link className="button button--dark" href={listUrl(path + '/create')} preserveScroll preserveState onClick={rememberTrigger}><Plus size={18} aria-hidden="true" /> Tambah kontestan</Link>
        : <Link className="button button--dark" href="/admin/periode"><Plus size={18} aria-hidden="true" /> Siapkan periode</Link>;

    function closeEditor() {
        if (closing) return;
        setClosing(true);
        router.visit(listUrl(), { replace: true, preserveScroll: true, preserveState: true, onFinish: () => setClosing(false) });
    }

    return (
        <>
            <AdminHeader title="Kontestan" description="Kelola profil peserta Kakang dan Senduk di setiap periode." action={addLink} />
            <section className="admin-panel" aria-label="Daftar kontestan">
                <div className="admin-panel-heading"><div><h2>{periode?.nama_periode ?? 'Daftar kontestan'}</h2><p>{formatNumber(kontestan.total)} kontestan</p></div><PeriodStatus period={periode} /></div>
                <ListFilters key={JSON.stringify(filter)} path={path} filters={filter} currentPeriod={periode} periods={pilihan_periode} showCategory searchLabel="Cari nama kontestan" />
                {!kontestan.data.length ? (
                    <AdminEmpty title={filter.keyword || filter.kategori ? 'Tidak ada kontestan yang cocok' : 'Belum ada kontestan'} icon={UsersRound}
                        action={!filter.keyword && !filter.kategori && !finalized ? addLink : null}>
                        {filter.keyword || filter.kategori ? 'Ubah kata kunci atau kategori untuk menampilkan kontestan lain.' : 'Kontestan akan tampil setelah ditambahkan ke periode ini.'}
                    </AdminEmpty>
                ) : (
                    <div className="admin-table-wrap" tabIndex={0} role="region" aria-label="Tabel kontestan">
                        <table className="admin-table">
                            <thead><tr><th scope="col">No.</th><th scope="col">Kontestan</th><th scope="col">Kategori</th><th scope="col">Suara</th><th scope="col">Tindakan</th></tr></thead>
                            <tbody>{kontestan.data.map((candidate) => {
                                const canDelete = !finalized && !candidate.has_vote_history;
                                return <tr key={candidate.id}>
                                    <td className="admin-number">{candidate.nomor_peserta}</td>
                                    <th scope="row"><div className="admin-person"><Portrait contestant={candidate} decorative /><span>{candidate.nama}<small>{candidate.asal_instansi}</small></span></div></th>
                                    <td><span className="admin-pill admin-pill--neutral">{candidate.kategori}</span></td>
                                    <td className="admin-number">{formatNumber(candidate.jumlah_suara)}</td>
                                    <td><div className="admin-row-actions">
                                        <Link className="admin-icon-button" aria-label={`${finalized ? 'Lihat' : 'Edit'} ${candidate.nama}`}
                                            href={listUrl(`${path}/${candidate.id}/edit`)} preserveScroll preserveState onClick={rememberTrigger}>
                                            {finalized ? <Eye size={17} aria-hidden="true" /> : <Pencil size={17} aria-hidden="true" />}
                                        </Link>
                                        {canDelete && <button className="admin-icon-button admin-icon-button--danger" type="button"
                                            aria-label={`Hapus ${candidate.nama}`} onClick={(event) => setAction({
                                                method: 'delete', url: listUrl(`${path}/${candidate.id}`), title: 'Hapus kontestan?',
                                                description: `${candidate.nama} akan dihapus dari daftar periode ini.`,
                                                confirm: 'Hapus kontestan', danger: true, trigger: event.currentTarget,
                                            })}><Trash2 size={17} aria-hidden="true" /></button>}
                                    </div></td>
                                </tr>;
                            })}</tbody>
                        </table>
                    </div>
                )}
                <PageLinks page={kontestan} label="Halaman kontestan admin" />
            </section>
            {editor && <ContestantDialog key={editor.record?.id ?? 'create'} editor={editor} periods={pilihan_periode}
                preferredPeriod={periode?.id} listFilters={filter} trigger={editorTrigger.current} onClose={closeEditor} closing={closing} />}
            {action && <ActionDialog action={action} onClose={() => setAction(null)} />}
        </>
    );
}
