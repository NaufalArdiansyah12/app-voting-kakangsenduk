import { Link, usePage } from '@inertiajs/react';
import { ArrowUpRight, Feather, Menu, TicketCheck, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Toaster, toast } from 'sonner';
import { urlPath } from '../lib/public';

const links = [
    { href: '/', label: 'Beranda' },
    { href: '/kontestan', label: 'Kontestan' },
    { href: '/klasemen', label: 'Klasemen' },
    { href: '/hasil-pemilihan', label: 'Hasil' },
];

function Brand({ onClick }) {
    return (
        <Link className="brand" href="/" onClick={onClick}>
            <span className="brand-mark"><Feather size={19} strokeWidth={1.6} aria-hidden="true" /></span>
            <span className="brand-type">Kakang Senduk <small>Ponorogo</small></span>
        </Link>
    );
}

function NavLinks({ activePath = '', onClick }) {
    return links.map(({ href, label }) => {
        const current = href === activePath || (href === '/kontestan' && activePath.startsWith('/kontestan/'));
        return <Link key={href} href={href} onClick={onClick} aria-current={current ? 'page' : undefined}>{label}</Link>;
    });
}

export default function PublicLayout({ children }) {
    const { props, url, flash } = usePage();
    const user = props.auth?.user;
    const path = urlPath(url);
    const [open, setOpen] = useState(false);
    const menuButton = useRef(null);
    const previousPath = useRef(path);
    const main = useRef(null);
    const close = () => setOpen(false);

    useEffect(() => {
        if (flash?.message) toast.success(flash.message);
    }, [flash]);

    useEffect(() => {
        if (previousPath.current !== path) {
            previousPath.current = path;
            main.current?.focus({ preventScroll: true });
        }
    }, [path]);

    const account = user ? (
        <Link className="button button--plain" href="/logout" method="post" as="button" onClick={close}>Keluar</Link>
    ) : <Link className="button button--plain" href="/login" onClick={close}>Masuk</Link>;

    return (
        <div className="public-site">
            <a className="skip-link" href="#konten">Lewati ke konten</a>
            <header className="site-header" onKeyDown={(event) => {
                if (event.key === 'Escape' && open) {
                    close();
                    menuButton.current?.focus();
                }
            }}>
                <div className="container header-inner">
                    <Brand onClick={close} />
                    <button ref={menuButton} className="menu-toggle" type="button" aria-controls="public-navigation"
                        aria-expanded={open} aria-label={open ? 'Tutup menu' : 'Buka menu'} onClick={() => setOpen(!open)}>
                        {open ? <X size={22} aria-hidden="true" /> : <Menu size={22} aria-hidden="true" />}
                    </button>
                    <div id="public-navigation" className={`header-menu${open ? ' header-menu--open' : ''}`}>
                        <nav className="site-nav" aria-label="Navigasi utama"><NavLinks activePath={path} onClick={close} /></nav>
                        <div className="header-actions">
                            {account}
                            {user?.role === 'admin' ? (
                                <Link className="button button--dark" href="/admin/dashboard" onClick={close}>Dashboard <ArrowUpRight size={16} aria-hidden="true" /></Link>
                            ) : (
                                <Link className="button button--dark" href="/voting" onClick={close}><TicketCheck size={17} aria-hidden="true" /> Beri suara</Link>
                            )}
                        </div>
                    </div>
                </div>
            </header>
            <main id="konten" ref={main} tabIndex={-1}>{children}</main>
            <footer className="site-footer">
                <div className="container footer-inner">
                    <div><Brand /><p>Pemilihan publik Kakang Senduk Ponorogo.</p></div>
                    <nav aria-label="Navigasi footer"><NavLinks /></nav>
                </div>
            </footer>
            <Toaster position="bottom-right" closeButton toastOptions={{ className: 'public-toast' }} />
        </div>
    );
}
