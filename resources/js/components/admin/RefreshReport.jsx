import { router, usePoll } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { formatSchedule } from '../../lib/public';

export default function RefreshReport({ lastUpdate, only = ['laporan'], manual = true }) {
    const [busy, setBusy] = useState(false);
    const [failed, setFailed] = useState(false);
    const fail = () => { setFailed(true); return false; };
    const options = {
        only,
        showProgress: false,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
        onSuccess: () => setFailed(false),
        onError: fail,
        onHttpException: fail,
        onNetworkError: fail,
    };

    usePoll(5000, options, { background: 'pause', mode: 'rest' });

    return (
        <div className="admin-refresh">
            {(manual || failed) && <button className="button button--plain" type="button" disabled={busy} onClick={() => router.reload(options)}>
                <RefreshCw size={16} aria-hidden="true" /> {failed ? 'Coba lagi' : 'Perbarui'}
            </button>}
            <span role="status">
                {failed ? 'Gagal memperbarui. Data terakhir tetap ditampilkan.' : busy && manual ? 'Memperbarui…'
                    : lastUpdate && <>{manual ? 'Diperbarui' : 'Terakhir diperbarui'} <time dateTime={lastUpdate}>{formatSchedule(lastUpdate)}</time></>}
            </span>
        </div>
    );
}
