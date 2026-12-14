import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, UsersRound } from 'lucide-react';
import { ContestantCard, Countdown, EmptyState, Schedule, ScheduleTitle, Status } from '../components/public/PublicContent';
import SupportMessages from '../components/public/SupportMessages';
import { formatRupiah, voteUrl } from '../lib/public';

const steps = [
    ['Buat akun', 'Daftar dengan email dan nomor HP, lalu masuk ke akun Anda.'],
    ['Kenali kontestan', 'Baca profil, visi, dan misi kandidat Kakang dan Senduk.'],
    ['Konfirmasi pilihan', 'Pilih jumlah suara, tambahkan pesan dukungan, lalu selesaikan pembayaran.'],
];

export default function Home({ periode, kontestan_pilihan = [], harga_suara, pesan_dukungan = [] }) {
    const admin = usePage().props.auth?.user?.role === 'admin';
    const votingOpen = periode?.fase === 'terbuka' && !admin;
    return (
        <>
            <Head title="Kakang Senduk Ponorogo" />
            <section className="home-hero" aria-labelledby="home-title">
                <div className="container hero-inner">
                    <div className="hero-copy">
                        <p className="hero-kicker"><span aria-hidden="true" /> Pemilihan duta budaya</p>
                        <h1 id="home-title">Kakang Senduk <span>Ponorogo</span></h1>
                        <p className="hero-lead">Kenali para kontestan dan berikan suara Anda dalam pemilihan Kakang Senduk Ponorogo.</p>
                        <div className="button-row">
                            <Link className="button button--gold" href={votingOpen ? '/voting' : '/kontestan'}>
                                {votingOpen ? 'Mulai voting' : 'Lihat kontestan'} <ArrowRight size={18} aria-hidden="true" />
                            </Link>
                            <Link className="button button--outline" href="/klasemen">Lihat klasemen</Link>
                        </div>
                    </div>
                    <figure className="hero-media">
                        <img className="hero-image" src="/images/reog-ponorogo.webp" alt="Pertunjukan Reog dengan topeng Dadak Merak" fetchPriority="high" width="1536" height="1024" />
                        <figcaption>Ilustrasi Reog Ponorogo</figcaption>
                    </figure>
                </div>
            </section>

            <section className="schedule-band" aria-label="Jadwal voting">
                <div className="container schedule-inner">
                    <ScheduleTitle period={periode} />
                    <Schedule period={periode} />
                    <div className="schedule-status"><Status period={periode} /><Countdown period={periode} /></div>
                </div>
            </section>

            <section className="container content-section home-featured" aria-labelledby="featured-title">
                <div className="section-header">
                    <div><h2 id="featured-title">Kenali kontestan</h2><p>Lihat profil kandidat Kakang dan Senduk yang mengikuti pemilihan.</p></div>
                    <Link className="text-link" href="/kontestan">Daftar kontestan <ArrowRight size={18} aria-hidden="true" /></Link>
                </div>
                {kontestan_pilihan.length ? (
                    <div className="contestant-grid">
                        {kontestan_pilihan.map((contestant) => <ContestantCard key={contestant.id} contestant={contestant} period={periode} heading="h3"
                            voteLink={votingOpen ? voteUrl(contestant) : null} />)}
                    </div>
                ) : (
                    <EmptyState title="Kontestan belum diumumkan" icon={UsersRound}>
                        Profil kontestan akan tampil di sini setelah tersedia.
                    </EmptyState>
                )}
            </section>

            <section className="guide" aria-labelledby="guide-title">
                <div className="container guide-inner">
                    <div className="guide-intro">
                        <h2 id="guide-title">Cara memberikan suara</h2>
                        <p>Anda dapat memberi beberapa suara. Setiap suara berharga {formatRupiah(harga_suara)} dan dihitung setelah pembayaran terverifikasi.</p>
                        {!admin && <Link className="text-link" href={votingOpen ? '/voting' : '/hasil-pemilihan'}>
                            {votingOpen ? 'Beri suara' : 'Lihat status pemilihan'} <ArrowRight size={17} aria-hidden="true" />
                        </Link>}
                    </div>
                    <ol className="guide-steps" role="list">
                        {steps.map(([title, description], index) => (
                            <li key={title}><span aria-hidden="true">0{index + 1}</span><div><h3>{title}</h3><p>{description}</p></div></li>
                        ))}
                    </ol>
                </div>
            </section>
            <SupportMessages messages={pesan_dukungan} />
        </>
    );
}
