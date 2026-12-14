import { Head } from '@inertiajs/react';

export default function BackendPage({ title }) {
    return (
        <main>
            <Head title={title} />
            <h1>{title}</h1>
        </main>
    );
}
