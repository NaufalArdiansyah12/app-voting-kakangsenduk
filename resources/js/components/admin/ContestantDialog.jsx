import { Link, useForm } from '@inertiajs/react';
import { ImagePlus, Save, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { AdminEmpty, AdminModal, Field, Notice } from './AdminUi';
import { Portrait } from '../public/PublicContent';
import { categories } from '../../lib/public';

const path = '/admin/kontestan';
const descriptions = [['deskripsi', 'Deskripsi'], ['visi', 'Visi'], ['misi', 'Misi'], ['prestasi', 'Prestasi']];

export default function ContestantDialog({ editor, periods, preferredPeriod, listFilters, trigger, onClose, closing }) {
    const contestant = editor.record;
    const available = periods.filter((item) => item.fase !== 'berakhir');
    const initialPeriod = contestant?.periode_id ?? available.find((item) => item.id === preferredPeriod)?.id ?? available[0]?.id ?? '';

    if (!contestant && !available.length) {
        return (
            <AdminModal title="Tambah kontestan" trigger={trigger} onClose={onClose} busy={closing}
                actions={<button type="button" className="button button--outline" onClick={onClose} disabled={closing}>Kembali</button>}>
                <AdminEmpty title="Siapkan periode terlebih dahulu"
                    action={<Link className="button button--dark" href="/admin/periode">Kelola periode</Link>}>
                    Kontestan baru harus terdaftar pada periode yang belum berakhir.
                </AdminEmpty>
            </AdminModal>
        );
    }

    return <ProfileForm contestant={contestant} periods={periods} initialPeriod={initialPeriod}
        listFilters={listFilters} trigger={trigger} onClose={onClose} closing={closing} />;
}

function ProfileForm({ contestant, periods, initialPeriod, listFilters, trigger, onClose, closing }) {
    const period = periods.find((item) => item.id === initialPeriod);
    const readonly = period?.fase === 'berakhir';
    const locked = Boolean(contestant?.has_vote_history);
    const form = useForm({
        periode_id: initialPeriod, nomor_peserta: contestant?.nomor_peserta ?? '', nama: contestant?.nama ?? '',
        kategori: contestant?.kategori ?? '', asal_instansi: contestant?.asal_instansi ?? '', tempat_lahir: contestant?.tempat_lahir ?? '',
        tanggal_lahir: contestant?.tanggal_lahir ?? '', deskripsi: contestant?.deskripsi ?? '', visi: contestant?.visi ?? '',
        misi: contestant?.misi ?? '', prestasi: contestant?.prestasi ?? '', foto: null,
    });
    const [preview, setPreview] = useState(null);
    const [fileError, setFileError] = useState('');
    const fileInput = useRef(null);
    const error = useRef(null);

    useEffect(() => {
        if (!form.data.foto) {
            setPreview(null);
            return;
        }
        const asset = URL.createObjectURL(form.data.foto);
        setPreview(asset);
        return () => URL.revokeObjectURL(asset);
    }, [form.data.foto]);

    const setField = (event) => {
        form.setData(event.target.name, event.target.value);
        form.clearErrors(event.target.name);
    };

    function choosePhoto(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            form.setData('foto', null);
            event.target.value = '';
            setFileError('Pilih foto JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.');
            return;
        }
        setFileError('');
        form.clearErrors('foto');
        form.setData('foto', file);
    }

    function submit(event) {
        event.preventDefault();
        if (readonly || fileError || form.processing || closing) return;
        form.transform(({ foto, ...data }) => ({ ...data, ...(foto ? { foto } : {}), ...(contestant ? { _method: 'PATCH' } : {}) }));
        const endpoint = contestant ? `${path}/${contestant.id}` : path;
        const query = new URLSearchParams();
        for (const key of ['keyword', 'kategori']) {
            if (listFilters[key]) query.set(key, listFilters[key]);
        }
        form.post(query.size ? `${endpoint}?${query}` : endpoint, {
            forceFormData: Boolean(contestant || form.data.foto),
            preserveScroll: true,
            onError: () => requestAnimationFrame(() => error.current?.querySelector('[role="alert"]')?.focus()),
        });
    }

    const textInput = (label, name, limit, required = false) => (
        <Field label={label} name={name} errors={form.errors}>
            {(attributes) => <input {...attributes} maxLength={limit} required={required} onChange={setField} value={form.data[name]} />}
        </Field>
    );

    return (
        <AdminModal title={readonly ? 'Profil kontestan' : contestant ? 'Edit kontestan' : 'Tambah kontestan'}
            description={readonly ? 'Periode ini sudah berakhir. Profil tersedia untuk dibaca.' : 'Isi informasi peserta dan unggah foto profil.'}
            size="wide" trigger={trigger} onClose={onClose} onSubmit={submit} busy={form.processing || closing}
            actions={<>
                <button type="button" className="button button--outline" disabled={form.processing || closing} onClick={onClose}>{readonly ? 'Kembali' : 'Batal'}</button>
                {!readonly && <button className="button button--dark" type="submit" disabled={Boolean(fileError) || form.processing || closing}>
                    <Save size={17} aria-hidden="true" /> {form.processing ? 'Menyimpan…' : 'Simpan kontestan'}
                </button>}
            </>}>
            <div className="admin-contestant-form">
                {Object.keys(form.errors).length > 0 && <div ref={error} className="admin-form-wide"><Notice tone="error" tabIndex={-1}>Periksa kembali kolom yang ditandai sebelum menyimpan.</Notice></div>}
                <section className="admin-panel admin-photo-panel" aria-labelledby="admin-photo-heading">
                    <h2 id="admin-photo-heading">Foto profil</h2>
                    <Portrait contestant={{ nama: form.data.nama || 'kontestan', foto_url: preview ?? contestant?.foto_url }} />
                    {!readonly && <>
                        <label className="admin-file-label"><ImagePlus size={18} aria-hidden="true" /> {form.data.foto ? 'Ganti pilihan foto' : 'Pilih foto'}
                            <input ref={fileInput} type="file" name="foto" accept="image/jpeg,image/png,image/webp" onChange={choosePhoto}
                                aria-invalid={Boolean(fileError || form.errors.foto)} aria-describedby="contestant-photo-help" />
                        </label>
                        {form.data.foto && <button type="button" className="button button--plain" onClick={() => {
                            form.setData('foto', null);
                            if (fileInput.current) fileInput.current.value = '';
                        }}><X size={16} aria-hidden="true" /> Batalkan foto baru</button>}
                        <p id="contestant-photo-help" className={fileError || form.errors.foto ? 'field-error' : 'muted'}>
                            {fileError || form.errors.foto || 'JPG, PNG, atau WebP. Maksimal 2 MB.'}
                        </p>
                    </>}
                </section>
                <section className="admin-panel admin-profile-panel" aria-label="Data kontestan">
                    <fieldset disabled={readonly}>
                        <legend>Identitas peserta</legend>
                        {locked && !readonly && <Notice>Periode dan kategori dikunci karena kontestan memiliki riwayat suara atau pesanan.</Notice>}
                        <div className="admin-form-grid">
                            <Field label="Periode" name="periode_id" errors={form.errors}>{(attributes) =>
                                <select {...attributes} value={form.data.periode_id} onChange={setField} required disabled={locked || readonly}>
                                    <option value="">Pilih periode</option>{periods.filter((item) => item.fase !== 'berakhir' || item.id === initialPeriod)
                                        .map((item) => <option value={item.id} key={item.id}>{item.nama_periode}</option>)}
                                </select>}
                            </Field>
                            <Field label="Kategori" name="kategori" errors={form.errors}>{(attributes) =>
                                <select {...attributes} value={form.data.kategori} onChange={setField} required disabled={locked || readonly}>
                                    <option value="">Pilih kategori</option>{categories.map((item) => <option key={item}>{item}</option>)}
                                </select>}
                            </Field>
                            {textInput('Nomor peserta', 'nomor_peserta', 10, true)}
                            {textInput('Nama lengkap', 'nama', 100, true)}
                            {textInput('Asal instansi', 'asal_instansi', 150, true)}
                            {textInput('Tempat lahir', 'tempat_lahir', 100)}
                            <Field label="Tanggal lahir" name="tanggal_lahir" errors={form.errors}>{(attributes) =>
                                <input {...attributes} type="date" value={form.data.tanggal_lahir} onChange={setField} />}
                            </Field>
                        </div>
                    </fieldset>
                    <fieldset disabled={readonly}>
                        <legend>Profil kontestan</legend>
                        <div className="admin-form-grid">
                            {descriptions.map(([name, label]) => <Field key={name} label={label} name={name} errors={form.errors}>
                                {(attributes) => <textarea {...attributes} rows={3} maxLength={10000} value={form.data[name]} onChange={setField} />}
                            </Field>)}
                        </div>
                    </fieldset>
                </section>
            </div>
        </AdminModal>
    );
}
