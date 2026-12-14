import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Building2, CalendarDays } from 'lucide-react';
import { PageHeading, Portrait, Status } from '../../components/public/PublicContent';
import SupportMessages from '../../components/public/SupportMessages';
import { formatBirthDate, voteUrl } from '../../lib/public';

const profileSections = [['deskripsi', 'Profil'], ['visi', 'Visi'], ['misi', 'Misi'], ['prestasi', 'Prestasi']];

export default function Contestant({ periode, kontestan, pesan_dukungan = [] }) {
    const admin = usePage().props.auth?.user?.role === 'admin';
    const birth = [kontestan.tempat_lahir, kontestan.tanggal_lahir && formatBirthDate(kontestan.tanggal_lahir)].filter(Boolean).join(', ');
    const hasProfile = profileSections.some(([key]) => kontestan[key]);
    return (
        <>
            <Head title={kontestan.nama} />
            <PageHeading title={kontestan.nama} back={{ href: `/kontestan?periode_id=${encodeURIComponent(periode.id)}`, label: 'Daftar kontestan' }}>
                {kontestan.kategori} · No. {kontestan.nomor_peserta}
            </PageHeading>
            <div className="container content-section profile-layout">
                <aside className="profile-aside" aria-label="Identitas kontestan">
                    <Portrait contestant={kontestan} />
                    <dl className="profile-facts">
                        <div><Building2 size={18} aria-hidden="true" /><div><dt>Asal instansi</dt><dd>{kontestan.asal_instansi}</dd></div></div>
                        {birth && <div><CalendarDays size={18} aria-hidden="true" /><div><dt>Tempat dan tanggal lahir</dt><dd>{birth}</dd></div></div>}
                    </dl>
                </aside>
                <div className="profile-copy">
                    <div className="profile-vote">
                        <div><p>{periode.nama_periode}</p><Status period={periode} /></div>
                        {periode.fase === 'terbuka' && !admin && <Link className="button button--dark" href={voteUrl(kontestan)}>Beri suara <ArrowRight size={17} aria-hidden="true" /></Link>}
                        {periode.fase === 'berakhir' && <Link className="text-link" href={`/hasil-pemilihan?periode_id=${periode.id}`}>Lihat hasil <ArrowRight size={17} aria-hidden="true" /></Link>}
                    </div>
                    {hasProfile ? profileSections.map(([key, label]) => kontestan[key] && (
                        <section className="profile-section" key={key}><h2>{label}</h2><p>{kontestan[key]}</p></section>
                    )) : <p className="muted">Profil lengkap kontestan belum tersedia.</p>}
                </div>
            </div>
            <SupportMessages messages={pesan_dukungan} />
        </>
    );
}
