import { usePoll } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { useId } from 'react';
import { formatSchedule } from '../../lib/public';

export default function SupportMessages({ messages }) {
    const heading = useId();
    usePoll(5000, { only: ['pesan_dukungan'], showProgress: false }, { background: 'pause', mode: 'rest' });

    return (
        <section className="container content-section support-messages" aria-labelledby={heading}>
            <h2 id={heading}>Pesan dukungan</h2>
            <div aria-live="polite" aria-relevant="additions">
                {messages.length ? <ul className="support-list" role="list">
                    {messages.map((message) => (
                        <li key={message.id}>
                            <MessageCircle size={20} aria-hidden="true" />
                            <div>
                                <div className="support-meta">
                                    <strong>{message.supporter}</strong>
                                    {message.published_at && <time dateTime={message.published_at}>{formatSchedule(message.published_at)}</time>}
                                </div>
                                <p>{message.comment}</p>
                                <small>Untuk {message.contestant}</small>
                            </div>
                        </li>
                    ))}
                </ul> : <p className="muted">Belum ada pesan dukungan.</p>}
            </div>
        </section>
    );
}
