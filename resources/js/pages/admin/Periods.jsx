import { useForm } from '@inertiajs/react';
import { CalendarDays, Pencil, Plus, Power, Save } from 'lucide-react';
import { useRef, useState } from 'react';
import { ActionDialog, AdminEmpty, AdminHeader, AdminModal, Field, Notice, PageLinks, PeriodStatus } from '../../components/admin/AdminUi';
import { formatSchedule } from '../../lib/public';

const path = '/admin/periode';
const jakartaInput = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
});

function localInput(value) {
    if (!value) return '';
    const fields = Object.fromEntries(jakartaInput.formatToParts(new Date(value)).map(({ type, value }) => [type, value]));
    return `${fields.year}-${fields.month}-${fields.day}T${fields.hour}:${fields.minute}`;
}

export default function Periods({ periode }) {
    const [editing, setEditing] = useState(null);
    const [action, setAction] = useState(null);

    function begin(value, event) {
        setEditing({ period: value, trigger: event.currentTarget });
    }

    function changeStatus(period, trigger) {
        const active = period.status === 'Aktif';
        setAction({
            method: 'patch',
            url: `${path}/${period.id}/${active ? 'deactivate' : 'activate'}`,
            title: active ? 'Nonaktifkan periode?' : 'Aktifkan periode?',
            description: active
                ? `Voting untuk ${period.nama_periode} akan ditutup. Suara yang sudah tercatat tetap tersimpan.`
                : `${period.nama_periode} akan menjadi periode aktif. Voting hanya dibuka selama jadwal yang ditetapkan.`,
            confirm: active ? 'Nonaktifkan periode' : 'Aktifkan periode',
            danger: active,
            trigger,
        });
    }

    return (
        <>
            <AdminHeader title="Periode voting" description="Atur jadwal, aktifkan periode, dan tutup voting saat diperlukan."
                action={<button id="new-period" className="button button--dark" type="button" onClick={(event) => begin(null, event)}>
                    <Plus size={18} aria-hidden="true" /> Tambah periode
                </button>} />
            <section className="admin-panel" aria-label="Daftar periode">
                <div className="admin-panel-heading"><div><h2>Daftar periode</h2><p>Seluruh jadwal menggunakan waktu Asia/Jakarta.</p></div></div>
                {!periode.data.length ? (
                    <AdminEmpty icon={CalendarDays} title="Belum ada periode voting">Tambahkan periode agar kontestan dan jadwal dapat disiapkan.</AdminEmpty>
                ) : (
                    <div className="admin-table-wrap" role="region" aria-label="Tabel periode voting" tabIndex={0}>
                        <table className="admin-table admin-table--periods">
                            <thead><tr><th scope="col">Periode</th><th scope="col">Mulai</th><th scope="col">Selesai</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
                            <tbody>{periode.data.map((item) => (
                                <tr key={item.id}>
                                    <th scope="row">{item.nama_periode}</th>
                                    <td><time dateTime={item.tanggal_mulai}>{formatSchedule(item.tanggal_mulai)}</time></td>
                                    <td><time dateTime={item.tanggal_selesai}>{formatSchedule(item.tanggal_selesai)}</time></td>
                                    <td><div className="admin-period-state"><PeriodStatus period={item} /><small>{item.status}</small></div></td>
                                    <td><div className="admin-row-actions">
                                        {item.fase !== 'berakhir' && <button className="admin-icon-button" type="button"
                                            aria-label={`Edit ${item.nama_periode}`} onClick={(event) => begin(item, event)}><Pencil size={17} aria-hidden="true" /></button>}
                                        {(item.fase !== 'berakhir' || item.status === 'Aktif') && <button className="button button--outline" type="button"
                                            aria-label={`${item.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'} ${item.nama_periode}`} onClick={(event) => changeStatus(item, event.currentTarget)}>
                                            <Power size={16} aria-hidden="true" /> {item.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan'}
                                        </button>}
                                    </div></td>
                                </tr>
                            ))}</tbody>
                        </table>
                    </div>
                )}
                <PageLinks page={periode} label="Halaman periode" />
            </section>
            {editing && <PeriodForm key={editing.period?.id ?? 'new'} period={editing.period} trigger={editing.trigger} onClose={() => setEditing(null)} />}
            {action && <ActionDialog action={action} onClose={() => setAction(null)} />}
        </>
    );
}

function PeriodForm({ period, onClose, trigger }) {
    const error = useRef(null);
    const form = useForm({
        nama_periode: period?.nama_periode ?? '', tanggal_mulai: localInput(period?.tanggal_mulai),
        tanggal_selesai: localInput(period?.tanggal_selesai), status: period?.status ?? 'Nonaktif',
    });

    function submit(event) {
        event.preventDefault();
        if (form.processing) return;
        const options = {
            preserveScroll: true,
            onSuccess: onClose,
            onError: () => requestAnimationFrame(() => error.current?.querySelector('[role="alert"]')?.focus()),
        };
        if (period) form.patch(`${path}/${period.id}`, options);
        else form.post(path, options);
    }

    function change(event) {
        form.setData(event.target.name, event.target.value);
        form.clearErrors(event.target.name, 'periode');
    }

    return (
        <AdminModal title={period ? 'Edit periode' : 'Tambah periode'}
            description="Tetapkan waktu mulai dan selesai dalam WIB."
            size="form" trigger={trigger} onClose={onClose} onSubmit={submit} busy={form.processing}
            actions={<>
                <button type="button" className="button button--outline" onClick={onClose} disabled={form.processing}>Batal</button>
                <button type="submit" className="button button--dark" disabled={form.processing}><Save size={17} aria-hidden="true" /> {form.processing ? 'Menyimpan…' : 'Simpan periode'}</button>
            </>}>
                {!!Object.keys(form.errors).length && <div ref={error}><Notice tone="error" tabIndex={-1}>
                    {form.errors.periode ?? 'Periksa kembali jadwal dan status sebelum menyimpan.'}
                </Notice></div>}
                <div className="admin-form-grid">
                    <Field label="Nama periode" name="nama_periode" errors={form.errors}>
                        {(attributes) => <input {...attributes} value={form.data.nama_periode} onChange={change} maxLength={100} required />}
                    </Field>
                    <Field label="Status" name="status" errors={form.errors}>
                        {(attributes) => <select {...attributes} value={form.data.status} onChange={change}><option>Nonaktif</option><option>Aktif</option></select>}
                    </Field>
                    <Field label="Mulai (WIB)" name="tanggal_mulai" errors={form.errors}>
                        {(attributes) => <input {...attributes} type="datetime-local" value={form.data.tanggal_mulai} onChange={change} required />}
                    </Field>
                    <Field label="Selesai (WIB)" name="tanggal_selesai" errors={form.errors}>
                        {(attributes) => <input {...attributes} type="datetime-local" value={form.data.tanggal_selesai} onChange={change} required />}
                    </Field>
                </div>
        </AdminModal>
    );
}
