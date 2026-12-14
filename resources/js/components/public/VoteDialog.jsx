import { X } from 'lucide-react';
import { useEffect, useId, useRef } from 'react';

export default function VoteDialog({ title, children, onDismiss, busy = false, focusRef }) {
    const dialog = useRef(null);
    const heading = useRef(null);
    const titleId = useId();

    useEffect(() => {
        const element = dialog.current;
        element.showModal();
        (focusRef?.current ?? heading.current)?.focus({ preventScroll: true });
        return () => element.close();
    }, [focusRef]);

    function dismiss(event) {
        event?.preventDefault();
        if (!busy) onDismiss();
    }

    return (
        <dialog className="vote-dialog" aria-labelledby={titleId} ref={dialog} onCancel={dismiss}>
            <header className="vote-dialog-header">
                <h2 id={titleId} ref={heading} tabIndex={-1} aria-live="polite">{title}</h2>
                <button className="button button--outline vote-dialog-close" type="button" aria-label="Tutup modal" disabled={busy} onClick={dismiss}>
                    <X size={19} aria-hidden="true" />
                </button>
            </header>
            {children}
        </dialog>
    );
}
