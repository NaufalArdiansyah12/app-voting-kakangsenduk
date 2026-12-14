import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, SearchX, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import { formatSchedule, periodLabel } from '../../lib/public';

export function PageHeading({ title, children, back }) {
    return (
        <header className="page-heading">
            <div className="container">
                {back && <Link className="back-link" href={back.href}>← {back.label}</Link>}
                <h1>{title}</h1>
                {children && <p>{children}</p>}
            </div>
        </header>
    );
}

export function Status({ period }) {
    return <span className={`status${period?.fase === 'terbuka' ? ' status--open' : ''}`}><span aria-hidden="true" />{periodLabel(period)}</span>;
}

export function Schedule({ period }) {
    return (
        <dl className="schedule-dates">
            <div><dt>Mulai</dt><dd>{period ? <time dateTime={period.tanggal_mulai}>{formatSchedule(period.tanggal_mulai)}</time> : 'Belum ditetapkan'}</dd></div>
            <div><dt>Selesai</dt><dd>{period ? <time dateTime={period.tanggal_selesai}>{formatSchedule(period.tanggal_selesai)}</time> : 'Belum ditetapkan'}</dd></div>
        </dl>
    );
}

export function Countdown({ period }) {
    const opening = period?.fase === 'belum_dimulai' && period?.status === 'Aktif';
    const target = opening ? period?.tanggal_mulai : period?.fase === 'terbuka' ? period?.tanggal_selesai : null;
    const [time, setTime] = useState(Date.now);
    useEffect(() => {
        if (!target) return;
        const interval = window.setInterval(() => setTime(Date.now()), 1000);
        return () => window.clearInterval(interval);
    }, [target]);

    if (!target) return null;
    const seconds = Math.max(0, Math.ceil((Date.parse(target) - time) / 1000));
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor(seconds / 3600) % 24;
    const minutes = Math.floor(seconds / 60) % 60;
    return (
        <div className="countdown">
            <span>{opening ? 'Voting dimulai dalam' : 'Voting berakhir dalam'}</span>
            <strong>{days ? `${days} hari ` : ''}{String(hours).padStart(2, '0')}:{String(minutes).padStart(2, '0')}:{String(seconds % 60).padStart(2, '0')}</strong>
        </div>
    );
}

export function ScheduleTitle({ period }) {
    return (
        <div className="schedule-title">
            <span className="feature-icon"><CalendarDays size={22} aria-hidden="true" /></span>
            <div><h2>Jadwal voting</h2>{period && <p>{period.nama_periode}</p>}</div>
        </div>
    );
}

export function Portrait({ contestant, className = '', decorative = false }) {
    const [failedUrl, setFailedUrl] = useState(null);
    const url = contestant.foto_url;
    return (
        <span className={`portrait ${className}`.trim()}>
            {url && url !== failedUrl ? (
                <img src={url} alt={decorative ? '' : `Foto ${contestant.nama}`} loading="lazy" onError={() => setFailedUrl(url)} />
            ) : <UserRound aria-hidden="true" />}
        </span>
    );
}

export function ContestantCard({ contestant, period, voteLink, heading: Heading = 'h2' }) {
    const archived = period?.fase === 'berakhir';
    return (
        <article className="contestant-card">
            <div className="card-media">
                <Portrait contestant={contestant} />
                <span className="number-tag">No. {contestant.nomor_peserta}</span>
            </div>
            <div className="card-body">
                <span className="category-label">{contestant.kategori}</span>
                <Heading className="card-heading">{contestant.nama}</Heading>
                <p>{contestant.asal_instansi}</p>
                {contestant.deskripsi && <p className="card-description">{contestant.deskripsi}</p>}
                <div className="card-actions">
                    <Link className="text-link" href={`/kontestan/${contestant.id}`} aria-label={`Lihat profil ${contestant.nama}`}>
                        Lihat profil <ArrowRight size={16} aria-hidden="true" />
                    </Link>
                    {voteLink && !archived && <Link className="text-link" href={voteLink} aria-label={`Beri suara untuk ${contestant.nama}`}>Beri suara</Link>}
                </div>
            </div>
        </article>
    );
}

export function EmptyState({ title, children, action, icon: Icon = SearchX }) {
    return (
        <div className="empty-state">
            <span className="feature-icon"><Icon size={22} aria-hidden="true" /></span>
            <h2>{title}</h2><p>{children}</p>{action}
        </div>
    );
}
