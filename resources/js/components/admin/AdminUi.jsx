import { Head, Link, router, useForm } from '@inertiajs/react';
import { CalendarDays, ChevronLeft, ChevronRight, CircleAlert, Inbox, Search, X } from 'lucide-react';
import { useEffect, useId, useRef } from 'react';
import { categories, formatNumber, periodLabel } from '../../lib/public';

export function AdminHeader({ title, description, action }) {
    return (
        <header className="admin-heading">
            <Head title={title} />
            <div>
                <h1>{title}</h1>
                {description && <p>{description}</p>}
            </div>
            {action && <div className="admin-heading-actions">{action}</div>}
        </header>
    );
}

export function AdminEmpty({ title, children, action, icon: Icon = Inbox }) {
    return (
        <div className="admin-empty">
            <span className="admin-empty-icon"><Icon size={24} aria-hidden="true" /></span>
            <h3>{title}</h3><p>{children}</p>{action}
        </div>
    );
}

export function Notice({ children, tone = 'note', tabIndex }) {
    return (
        <div className={`admin-notice admin-notice--${tone}`} role={tone === 'error' ? 'alert' : undefined} tabIndex={tabIndex}>
            <CircleAlert size={19} aria-hidden="true" /><div>{children}</div>
        </div>
    );
}

export function PeriodStatus({ period }) {
    const tone = period?.fase === 'terbuka' ? 'good' : period?.fase === 'belum_dimulai' ? 'gold' : 'neutral';
    return <span className={`admin-pill admin-pill--${tone}`}><span aria-hidden="true" />{periodLabel(period)}</span>;
}

export function PageLinks({ page, label }) {
    if (page.total === 0) return null;
    return (
        <nav className="admin-pagination" aria-label={label}>
            <p>{formatNumber(page.from)}–{formatNumber(page.to)} dari {formatNumber(page.total)}</p>
            {page.last_page > 1 && <div>
                {page.prev_page_url ? <Link className="button button--outline" href={page.prev_page_url} preserveScroll><ChevronLeft size={16} aria-hidden="true" /><span>Sebelumnya</span></Link> : null}
                <span aria-current="page">{page.current_page} / {page.last_page}</span>
                {page.next_page_url ? <Link className="button button--outline" href={page.next_page_url} preserveScroll><span>Selanjutnya</span><ChevronRight size={16} aria-hidden="true" /></Link> : null}
            </div>}
        </nav>
    );
}

export function periodUrl(path, periodId) {
    return periodId ? `${path}?periode_id=${encodeURIComponent(periodId)}` : path;
}

export function PeriodPicker({ path, period, options }) {
    if (!options.length) return null;
    return (
        <label className="admin-period-picker">
            <span>Periode rekap</span>
            <span className="admin-period-input">
                <CalendarDays size={16} aria-hidden="true" />
                <select value={period?.id ?? ''} onChange={(event) => router.get(path, { periode_id: event.target.value }, { preserveScroll: true })}>
                    {options.map((item) => <option value={item.id} key={item.id}>{item.nama_periode}</option>)}
                </select>
            </span>
        </label>
    );
}

export function ListFilters({ path, filters, currentPeriod, periods, showCategory = false, searchLabel = 'Cari nama' }) {
    const form = useForm({ keyword: filters?.keyword ?? '', kategori: filters?.kategori ?? '', periode_id: filters?.periode_id ?? currentPeriod?.id ?? '' });
    const formId = useId();
    const isFiltered = Boolean(filters?.keyword || filters?.kategori || filters?.periode_id);
    function search(event) {
        event.preventDefault();
        form.transform((values) => Object.fromEntries(Object.entries({ ...values, keyword: values.keyword.trim() }).filter(([, value]) => value !== '')));
        form.get(path, { preserveScroll: true, preserveState: true });
    }

    return (
        <form className="admin-filters" onSubmit={search} aria-label="Saring daftar">
            <label className="admin-filter-search" htmlFor={`${formId}-keyword`}>{searchLabel}
                <span className="input-with-icon"><Search size={17} aria-hidden="true" />
                    <input id={`${formId}-keyword`} name="keyword" type="search" placeholder={searchLabel} maxLength={100} value={form.data.keyword}
                        onChange={(event) => form.setData('keyword', event.target.value)} />
                </span>
            </label>
            {showCategory && <label>Kategori<select name="kategori" value={form.data.kategori} onChange={(event) => form.setData('kategori', event.target.value)}>
                <option value="">Semua kategori</option>{categories.map((value) => <option key={value}>{value}</option>)}
            </select></label>}
            {!!periods.length && <label>Periode<select name="periode_id" value={form.data.periode_id} onChange={(event) => form.setData('periode_id', event.target.value)}>
                <option value="">Periode saat ini</option>{periods.map((item) => <option key={item.id} value={item.id}>{item.nama_periode}</option>)}
            </select></label>}
            <button className="button button--dark" type="submit" disabled={form.processing}>{form.processing ? 'Mencari…' : 'Terapkan filter'}</button>
            {isFiltered && <Link href={path} preserveScroll className="button button--plain">Atur ulang</Link>}
        </form>
    );
}

export function AdminModal({ title, description, children, actions, onClose, onSubmit, trigger, initialFocus, busy = false, size = 'compact' }) {
    const dialog = useRef(null);
    const heading = useRef(null);
    const titleId = useId();
    const bodyId = useId();
    const origin = useRef(trigger ?? document.activeElement);

    useEffect(() => {
        const element = dialog.current;
        element.showModal();
        (initialFocus?.current ?? heading.current)?.focus({ preventScroll: true });
        return () => {
            element.close();
            requestAnimationFrame(() => {
                if (origin.current?.isConnected) origin.current.focus({ preventScroll: true });
                else document.querySelector('#admin-konten')?.focus();
            });
        };
    }, [initialFocus]);

    return (
        <dialog className={`admin-dialog admin-dialog--${size}`} aria-labelledby={titleId} aria-describedby={description ? bodyId : undefined} ref={dialog}
            onCancel={(event) => { event.preventDefault(); if (!busy) onClose(); }}>
            <form className="admin-modal-surface" onSubmit={onSubmit ?? ((event) => event.preventDefault())}>
                <header className="admin-modal-header">
                    <div>
                        <h2 id={titleId} tabIndex={-1} ref={heading}>{title}</h2>
                        {description && <p id={bodyId}>{description}</p>}
                    </div>
                    <button className="admin-icon-button admin-modal-close" type="button" aria-label="Tutup modal" disabled={busy} onClick={onClose}>
                        <X size={19} aria-hidden="true" />
                    </button>
                </header>
                {children && <div className="admin-modal-body">{children}</div>}
                {actions && <footer className="admin-modal-footer">{actions}</footer>}
            </form>
        </dialog>
    );
}

export function ActionDialog({ action, onClose }) {
    const form = useForm(action.data ?? {});
    const cancel = useRef(null);
    const error = useRef(null);

    function submit(event) {
        event.preventDefault();
        if (form.processing) return;
        form.submit(action.method, action.url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
            onError: () => requestAnimationFrame(() => error.current?.focus()),
        });
    }

    return (
        <AdminModal title={action.title} description={action.description} trigger={action.trigger} initialFocus={cancel}
            onClose={onClose} onSubmit={submit} busy={form.processing}
            actions={<>
                    <button type="button" className="button button--outline" disabled={form.processing} onClick={onClose} ref={cancel}>Batal</button>
                    <button type="submit" className={`button button--${action.danger ? 'danger' : 'dark'}`} disabled={form.processing}>
                        {form.processing ? 'Memproses…' : action.confirm}
                    </button>
            </>}>
            {Object.keys(form.errors).length > 0 ? <div tabIndex={-1} ref={error}><Notice tone="error">{Object.values(form.errors)[0]}</Notice></div> : null}
        </AdminModal>
    );
}

export function Field({ label, name, errors, hint, children }) {
    const id = useId();
    const message = errors?.[name];
    return (
        <div className="admin-field">
            <label htmlFor={id}>{label}</label>
            {children({
                id,
                name,
                'aria-invalid': Boolean(message),
                'aria-describedby': message ? `${id}-error` : hint ? `${id}-hint` : undefined,
            })}
            {hint && !message && <small id={`${id}-hint`}>{hint}</small>}
            {message && <span className="field-error" id={`${id}-error`}>{message}</span>}
        </div>
    );
}
