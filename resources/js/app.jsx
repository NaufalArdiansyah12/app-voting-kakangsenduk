import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import PublicLayout from './layouts/PublicLayout';

const pages = import.meta.glob('./pages/**/*.jsx');

createInertiaApp({
    progress: { color: '#9b682c' },
    resolve: async (name) => {
        const page = await resolvePageComponent(`./pages/${name}.jsx`, pages);
        if (name.startsWith('admin/')) {
            page.default.layout = (await import('./layouts/AdminLayout')).default;
        } else if (name === 'Home' || name.startsWith('public/') || name.startsWith('auth/')) {
            page.default.layout = PublicLayout;
        }
        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
