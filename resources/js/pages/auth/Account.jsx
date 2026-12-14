import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { useRef } from 'react';

const fields = {
    nama: { label: 'Nama lengkap', autoComplete: 'name', maxLength: 100 },
    no_hp: { label: 'Nomor HP', type: 'tel', autoComplete: 'tel', maxLength: 20 },
    email: { label: 'Email', type: 'email', autoComplete: 'email', maxLength: 100 },
    password: { label: 'Kata sandi', type: 'password', maxLength: 72 },
    password_confirmation: { label: 'Ulangi kata sandi', type: 'password', autoComplete: 'new-password', maxLength: 72 },
};

export default function Account({ mode }) {
    return <AccountForm key={mode} register={mode === 'register'} />;
}

function AccountForm({ register }) {
    const title = register ? 'Buat akun pemilih' : 'Masuk ke akun Anda';
    const names = register ? ['nama', 'no_hp', 'email', 'password', 'password_confirmation'] : ['email', 'password'];
    const form = useForm(Object.fromEntries(names.map((name) => [name, ''])));
    const formElement = useRef(null);

    function submit(event) {
        event.preventDefault();
        form.post(register ? '/register' : '/login', {
            onError: (errors) => {
                const field = names.find((name) => errors[name]);
                if (field) formElement.current?.elements.namedItem(field)?.focus();
            },
        });
    }

    return (
        <section className="account-shell" aria-labelledby="account-title">
            <Head title={register ? 'Daftar' : 'Masuk'} />
            <div className="account-visual">
                <img src="/images/reog-ponorogo.webp" alt="" />
                <p>Kakang Senduk <span>Ponorogo</span></p>
            </div>
            <div className="account-content">
                <h1 id="account-title">{title}</h1>
                <p>{register ? 'Daftar untuk memberikan suara pada pemilihan Kakang Senduk.' : 'Masuk untuk melihat hak suara dan memilih kontestan.'}</p>
                <form ref={formElement} onSubmit={submit} className="account-form">
                    {names.map((name) => {
                        const { label, ...input } = fields[name];
                        const error = form.errors[name];
                        const password = name === 'password' || name === 'password_confirmation';
                        const description = error ? `error-${name}` : register && name === 'password' ? 'password-hint' : undefined;
                        return (
                            <div className="field" key={name}>
                                <label htmlFor={name}>{label}</label>
                                <input {...input} id={name} name={name} value={form.data[name]}
                                    required minLength={register && password ? 8 : undefined}
                                    autoComplete={name === 'password' ? (register ? 'new-password' : 'current-password') : input.autoComplete}
                                    aria-invalid={Boolean(error)} aria-describedby={description}
                                    onChange={(event) => {
                                        form.setData(name, event.target.value);
                                        if (error) form.clearErrors(name);
                                        if (name === 'password' && form.errors.password_confirmation) form.clearErrors('password_confirmation');
                                    }} />
                                {register && name === 'password' && !error && <span id="password-hint" className="field-hint">Minimal 8 karakter.</span>}
                                {error && <span className="field-error" id={`error-${name}`} role="alert">{error}</span>}
                            </div>
                        );
                    })}
                    <button className="button button--dark" type="submit" disabled={form.processing}>
                        {form.processing ? 'Memproses…' : register ? 'Daftar' : 'Masuk'} <ArrowRight size={18} aria-hidden="true" />
                    </button>
                </form>
                <p className="account-switch">{register ? 'Sudah punya akun?' : 'Belum punya akun?'} <Link href={register ? '/login' : '/register'}>{register ? 'Masuk' : 'Daftar'}</Link></p>
            </div>
        </section>
    );
}
