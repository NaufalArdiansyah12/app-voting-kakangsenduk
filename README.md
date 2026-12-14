# Voting Kakang Senduk

Fondasi aplikasi menggunakan Laravel 13, Inertia.js 3, React 19, dan Vite.

## Struktur folder

| Lokasi | Isi |
| --- | --- |
| `app/Http/` | Controller dan middleware Laravel, termasuk middleware Inertia |
| `app/Models/` | Model Eloquent |
| `routes/web.php` | Rute web dan pemetaan rute ke halaman Inertia |
| `resources/views/app.blade.php` | Dokumen HTML utama yang memuat React |
| `resources/js/app.jsx` | Titik masuk Inertia dan React |
| `resources/js/pages/` | Halaman React yang dirender melalui Inertia |
| `resources/css/` | Gaya global |
| `database/migrations/` | Migrasi basis data |
| `tests/Feature/` | Pengujian rute dan integrasi |

## Menjalankan secara lokal

Siapkan PHP 8.4.1 atau lebih baru dengan ekstensi `pdo_mysql` aktif, Composer 2, Node.js 24 atau lebih baru, serta server MySQL dengan database `db_voting_kakang_senduk`.

Untuk pemasangan pertama, jalankan dari folder proyek.

```bash
composer install
cp .env.example .env
php artisan key:generate
npm ci
```

Sesuaikan `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` dengan konfigurasi MySQL lokal. Jika instalasi XAMPP menggunakan soket Unix, isi juga `DB_SOCKET` sesuai lokasi soketnya.

Jalankan migrasi dan periksa statusnya.

```bash
php artisan config:clear
php artisan migrate
php artisan migrate:status
```

Jalankan `composer run dev`, lalu buka [halaman utama](http://localhost:8000).
Jalankan `composer test` untuk pengujian yang terisolasi dari database aplikasi. Tes skema menggunakan SQLite dalam memori dan memerlukan ekstensi `pdo_sqlite`. Buat aset produksi dengan `npm run build`.

## Skema voting

Skema multi-periode mengikuti [bagian 8 PRD](docs/PRD.md#8-erd-dan-database-schema). Migrasi menyesuaikan tabel `users` yang sudah ada dan menambahkan `periode_voting`, `kontestan`, serta `voting`. Constraint database membatasi satu periode aktif, satu suara per pemilih per kategori per periode, dan memastikan periode serta kategori setiap suara sesuai dengan kontestannya.

Kolom `users.no_hp` wajib diisi. Jika instalasi lama sudah memiliki pengguna, migrasi berhenti sebelum mengubah tabel agar nomor telepon dapat dipersiapkan melalui migrasi data.

## Backend voting

Jalankan `php artisan voting:create-admin` untuk menyiapkan akun admin, lalu `php artisan storage:link` untuk mengaktifkan URL foto kontestan. Rute, props Inertia, format jadwal, dan aturan finalisasi dijelaskan di [docs/BACKEND.md](docs/BACKEND.md).
