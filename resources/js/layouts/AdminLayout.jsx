import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, CalendarDays, ChartNoAxesColumn, Feather, LayoutDashboard, LogOut, Menu, Users, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Toaster, toast } from 'sonner';
import { urlPath } from '../lib/public';
import '../../css/admin.css';

const adminLinks = [
    { href: '/admin/dashboard', label: 'Dashboard', Icon: LayoutDashboard },
    { href: '/admin/kontestan', label: 'Kontestan', Icon: Feather },
    { href: '/admin/pemilih', label: 'Pemilih', Icon: Users },
    { href: '/admin/periode', label: 'Periode voting', Icon: CalendarDays },
    { href: '/admin/hasil-voting', label: 'Hasil voting', Icon: ChartNoAxesColumn },
];

export default function AdminLayout({ children }) {
    const { props, url, flash } = usePage();
    const path = urlPath(url);
    const [open, setOpen] = useState(false);
    const main = useRef(null);
    const previousPath = useRef(path);
    const toggle = useRef(null);

    useEffect(() => {
        if (flash?.message) toast.success(flash.message);
    }, [flash?.message]);

    useEffect(() => {
        if (previousPath.current !== path) {
            previousPath.current = path;
            main.current?.focus({ preventScroll: true });
        }
    }, [path]);

    return (
        <>
            <div className="admin-shell" onKeyDown={(event) => {
                if (open && event.key === 'Escape') {
                    setOpen(false);
                    toggle.current?.focus();
                }
            }}>
                <a className="skip-link" href="#admin-konten">Lewati ke konten</a>
                <header className="admin-topbar">
                    <button ref={toggle} type="button" className="admin-menu-toggle" aria-expanded={open} aria-controls="admin-navigation"
                        aria-label={open ? 'Tutup menu admin' : 'Buka menu admin'} onClick={() => setOpen(!open)}>
                        {open ? <X size={21} aria-hidden="true" /> : <Menu size={21} aria-hidden="true" />}
                    </button>
                    <span className="admin-topbar-title">Panel admin</span>
                    <div className="admin-account">
                        <span className="admin-avatar" aria-hidden="true">{props.auth?.user?.nama?.trim().slice(0, 1).toUpperCase() || 'A'}</span>
                        <span>
                            <span className="admin-account-name">{props.auth?.user?.nama}</span>
                            <small>Administrator</small>
                        </span>
                    </div>
                </header>
                <aside id="admin-navigation" className={`admin-sidebar${open ? ' admin-sidebar--open' : ''}`}>
                    <Link href="/admin/dashboard" className="admin-brand" onClick={() => setOpen(false)}>
                        <span><Feather size={21} aria-hidden="true" /></span>
                        <span>Kakang Senduk<small>PONOROGO</small></span>
                    </Link>
                    <nav aria-label="Navigasi admin">
                        {adminLinks.map(({ href, label, Icon }) => (
                            <Link key={href} href={href} onClick={() => {
                                if (open) toggle.current?.focus();
                                setOpen(false);
                            }}
                                aria-current={path === href || path.startsWith(href + '/') ? 'page' : undefined}>
                                <Icon size={19} aria-hidden="true" />{label}
                            </Link>
                        ))}
                    </nav>
                    <div className="admin-sidebar-footer">
                        <Link href="/">Lihat situs publik <ArrowUpRight size={17} aria-hidden="true" /></Link>
                        <Link href="/logout" method="post" as="button"><LogOut size={17} aria-hidden="true" /> Keluar</Link>
                    </div>
                </aside>
                <main id="admin-konten" className="admin-main" tabIndex={-1} ref={main}>{children}</main>
            </div>
            <Toaster position="bottom-right" closeButton />
        </>
    );
}
