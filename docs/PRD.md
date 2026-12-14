# Product Requirements Document (PRD)
## Sistem Voting Kakang Senduk Ponorogo

**Versi:** 1.1 | **Status:** Draft implementasi | **Bahasa:** Indonesia

Dokumen ini mengonsolidasikan PRD dan revisi teknologi dalam percakapan. Kebutuhan jobsheet mengikuti pembahasan sebelumnya; dokumen asli tidak diverifikasi ulang. Keputusan tambahan ditandai sebagai usulan. Prioritas P0 wajib, P1 tambahan, P2 lanjutan.

> **Revisi voting berbayar.** Aturan kuota satu suara gratis pada spesifikasi awal digantikan oleh pembelian suara berulang, Rp2.000 per suara, konfirmasi Midtrans, dan pesan dukungan opsional. Rincian perubahan tersedia di [Voting berbayar](PAID_VOTING.md).

## 1. Gambaran produk
Aplikasi web untuk mengenalkan kontestan Kakang Senduk Ponorogo, menerima suara masyarakat, menampilkan klasemen dan menyediakan pengelolaan kegiatan oleh administrator. Target: desktop, tablet, mobile. Zona waktu tampilan Asia/Jakarta.

### Tujuan dan indikator keberhasilan
- Registrasi, login, CRUD kontestan dan pengelolaan periode berjalan.
- Satu akun maksimal satu suara Kakang dan satu suara Senduk dalam satu kegiatan.
- Voting ganda dan voting di luar jadwal ditolak, termasuk request bersamaan.
- Perhitungan suara akurat sesuai database; kontestan tanpa suara tetap tampil.
- Seluruh 12 pengujian utama lulus dan akses admin terlindungi.

### Ruang lingkup
P0: beranda, daftar/detail kontestan, autentikasi, voting, klasemen, hasil akhir, dashboard, CRUD kontestan, upload foto, pemilih, periode, monitoring dan grafik. P1: pencarian/filter, podium, polling. P2: ekspor XLSX/PDF. Di luar cakupan: pembayaran, OTP SMS, NIK, aplikasi native, penilaian juri, pendaftaran peserta dan login sosial.

## 2. Teknologi dan arsitektur

| Layer | Teknologi |
|---|---|
| Backend | Laravel (target 13, PHP 8.3+ sesuai kompatibilitas) |
| Bridge | Inertia.js |
| Frontend | React 19, TypeScript |
| UI | Tailwind CSS 4, shadcn/ui, Lucide React, Sonner |
| Database | MySQL 8, InnoDB, utf8mb4 |
| ORM | Eloquent, Query Builder |
| Auth | React Starter Kit / Fortify, session-based |
| Authorization | Middleware, Gates, Policies |
| Forms | Inertia useForm, Laravel Form Requests |
| Build | Vite, Composer, npm |
| Grafik | Recharts |
| Storage | Laravel Storage |
| QA | Pest, Playwright, Pint, ESLint, Prettier |

Laravel + Inertia + React adalah pilihan pengguna. Library pendukung dan versi adalah rekomendasi; verifikasi kompatibilitas sebelum instalasi. Penggunaan Tailwind dan framework sebagai pengganti pendekatan PHP Native/Bootstrap perlu persetujuan guru apabila jobsheet mewajibkannya.

```mermaid
flowchart TD
 A[Guest / Pemilih] --> C[React Pages]
 B[Administrator] --> C
 C <-->|Props, navigation, forms| D[Inertia.js]
 D <--> E[Laravel Routes and Middleware]
 E --> F[Controllers and Form Requests]
 F --> G[Services and Policies]
 G --> H[Eloquent ORM]
 H <--> I[(MySQL)]
 G --> J[Laravel Storage]
```

Modern monolith: satu proyek Laravel, tanpa REST API terpisah untuk halaman biasa. Controller tipis; aturan voting dan periode berada di service. Server merupakan sumber kebenaran; React hanya menyajikan data dan interaksi.

## 3. Aktor dan hak akses
| Akses | Guest | Pemilih | Admin |
|---|---|---|---|
| Beranda, profil, klasemen, hasil | Ya | Ya | Ya |
| Registrasi/login | Ya | Tidak | Tidak |
| Voting dan status hak suara | Tidak | Ya | Tidak |
| Dashboard, CRUD kontestan, pemilih, periode, monitoring | Tidak | Tidak | Ya |
| Ekspor (P2) | Tidak | Tidak | Ya |
| Ubah/hapus suara | Tidak | Tidak | Tidak |
| Logout | Tidak | Ya | Ya |

## 4. Spesifikasi fitur

### FR-001 — Beranda (P0)
GET `/`. Semua aktor. Hero, navbar, informasi kegiatan, jadwal/status periode, CTA kontestan/voting/klasemen, footer. Data jadwal dari database. AC: dapat diakses tanpa login, navigasi benar, jadwal akurat, responsif.

### FR-002 — Daftar kontestan (P0)
GET `/kontestan`. Card foto, nomor, nama, kategori, instansi, ringkasan, detail dan CTA vote. Data kontestan kegiatan terpilih; filter/pencarian P1. AC: data sesuai database, tautan detail tepat, guest diarahkan login saat vote, empty state tersedia.

### FR-003 — Detail kontestan (P0)
GET `/kontestan/{kontestan}`. Route model binding; profil foto, nomor, nama, kategori, instansi, tempat/tanggal lahir opsional, visi, misi, prestasi, deskripsi. AC: ID tidak valid 404; data sesuai peserta; CTA tepat; tidak membocorkan data internal.

### FR-004 — Registrasi (P0)
GET/POST `/register`. Input nama maks.100, email valid unik maks.100, no_hp maks.20, password minimal 8 dan konfirmasi sama. Form Request/Fortify, Hash, role pemilih ditentukan server. Redirect login setelah sukses (sesuaikan starter kit). AC: akun dibuat, duplikat/field invalid ditolak, password hash, role tidak dapat diinjeksi. Pesan validasi berbahasa Indonesia.

### FR-005 — Login (P0)
GET/POST `/login`. Email dan password wajib, akun aktif, rate limiting, regenerasi session. Admin menuju dashboard, pemilih menuju halaman publik atau intended URL aman. AC: kredensial benar diterima, salah/nonaktif ditolak, role redirect tepat.

### FR-006 — Logout (P0)
POST `/logout`, auth dan CSRF. Invalidate session dan regenerate CSRF token. AC: halaman terlindungi tidak dapat diakses setelah logout.

### FR-007 — Voting (P0, kritis)
GET `/voting`, POST `/voting`. Pemilih aktif saja. UI menampilkan hak suara per kategori, pilihan kontestan dan dialog konfirmasi. Payload hanya `kontestan_id`; user dari session, kategori/periode dari database. Inertia useForm menonaktifkan submit saat processing. VoteRequest memvalidasi input, VotingController memanggil VotingService.

Proses transaksi: kunci baris pengaturan periode yang relevan; periksa status dan waktu; baca ulang akun dan kontestan dengan penguncian konsisten; pastikan kategori/periode sesuai; cek hak suara; insert; commit. Unique constraint adalah perlindungan final terhadap race condition. Tangani duplicate key sebagai ALREADY_VOTED, bukan error umum. Rollback pada kegagalan. Admin menutup periode dengan mekanisme lock yang sama. Jangan menerima user_id/kategori dari browser.

| Kode domain | Kondisi |
|---|---|
| VOTE_SUCCESS | Suara tersimpan |
| UNAUTHENTICATED | Belum login |
| FORBIDDEN | Role/status tidak memenuhi |
| INVALID_CSRF | Token tidak valid |
| PERIOD_INACTIVE | Jadwal/status tidak memenuhi |
| ALREADY_VOTED | Hak kategori habis |
| CONTESTANT_NOT_FOUND | Peserta tidak tersedia |
| SERVER_ERROR | Kegagalan tak terduga |

Gunakan redirect dan flash message/error bag Inertia, bukan JSON API untuk form biasa. AC: guest/admin ditolak; satu Kakang dan satu Senduk berhasil; kategori sama ditolak; di luar jadwal ditolak; manipulasi payload gagal; suara immutable; concurrent request tidak menggandakan suara; feedback jelas.

### FR-008 — Klasemen (P0)
GET `/klasemen`. Semua aktor. Tab Kakang/Senduk, ranking, foto, nomor, nama, jumlah suara, persentase, total kategori, waktu pembaruan. LEFT JOIN atau withCount dengan scope kegiatan; urut suara DESC, nomor ASC, id ASC. Persentase = suara peserta / total kategori × 100; jika total nol, 0%. Seri diberi peringkat setara (usulan); urutan nomor hanya untuk tampilan. AC: kategori terpisah, angka akurat, peserta nol suara tampil.

### FR-009 — Hasil akhir (P0)
GET `/hasil-pemilihan`. Label sementara saat voting berlangsung; hasil akhir setelah penutupan final. Tidak menetapkan pemenang resmi juri. AC: label dan angka konsisten dengan status; hasil final tidak berubah melalui UI. Penutupan sementara vs final perlu dibedakan melalui aturan operasional yang disetujui.

### FR-010 — Dashboard admin (P0)
GET `/admin/dashboard`. Statistik total kontestan, pemilih, suara Kakang/Senduk, total suara, status periode, grafik per peserta. Agregasi database, Recharts. AC: angka akurat, admin saja, empty state grafik.

### FR-011 — CRUD kontestan (P0)
GET `/admin/kontestan`, GET `/admin/kontestan/create`, POST `/admin/kontestan`, GET `/admin/kontestan/{kontestan}/edit`, PATCH `/admin/kontestan/{kontestan}`, DELETE `/admin/kontestan/{kontestan}`. Input nomor maks.10 unik per kategori/kegiatan, nama maks.100, kategori Kakang/Senduk, instansi maks.150, foto, tempat/tanggal lahir, visi, misi, prestasi, deskripsi. Policy dan Form Request. AC: CRUD berjalan, validasi dan foto benar; hapus atau ubah kategori/periode peserta bersuara ditolak. Untuk multipart update gunakan POST dengan `_method=PATCH` bila diperlukan.

### FR-012 — Upload foto (P0)
Terintegrasi CRUD. JPG/JPEG/PNG/WebP, maks.2 MB (usulan), validasi MIME dan gambar, nama acak, simpan relative path pada disk public, storage:link, larang eksekusi skrip. Foto lama dihapus setelah update sukses; bersihkan file baru bila transaksi gagal. Fallback placeholder, rasio 3:4. AC: gambar valid tampil; file berbahaya/terlalu besar ditolak.

### FR-013 — Pemilih (P0)
GET `/admin/pemilih`, PATCH `/admin/pemilih/{user}/status`. Nama, email, HP, status, hak suara Kakang/Senduk. Admin dapat mencari dan menonaktifkan/mengaktifkan pemilih (usulan). Tidak mengubah suara atau menghapus akun bersuara. AC: status efektif pada request berikutnya, akun admin tidak dapat ditargetkan, data privat tidak tampil publik.

### FR-014 — Periode voting (P0)
GET `/admin/periode`, POST `/admin/periode`, PATCH `/admin/periode/{periode}`, PATCH `/admin/periode/{periode}/activate` dan `/deactivate`. Nama maks.100, mulai, selesai, status Aktif/Nonaktif. Selesai > mulai. Efektif terbuka jika Aktif dan mulai <= sekarang < selesai. Nonaktif = tertutup; sebelum mulai = belum dimulai; setelah selesai = berakhir. Maksimal satu periode aktif. Serialisasi aktivasi dan penutupan melalui lock bersama. AC: jadwal invalid ditolak, buka/tutup efektif di backend, aktivasi ganda ditolak.

### FR-015 — Monitoring hasil (P0)
GET `/admin/hasil-voting`. Rekap kategori, ranking, persentase, grafik, total, status. Read-only terhadap suara. AC: admin saja, data sesuai klasemen dan database.

### FR-016 — Pencarian/filter (P1)
GET query `keyword`, `kategori`, `page`. Validasi kategori dan panjang keyword; pagination dengan query dipertahankan. AC: pencarian nama dan filter dapat dikombinasikan, hasil kosong jelas.

### FR-017 — Podium (P1)
Tiga peserta teratas per kategori, foto, ranking, suara, persentase. Jika kurang dari tiga tampilkan yang ada; seri tidak dianggap penentu pemenang. AC: urutan sesuai klasemen.

### FR-018 — Auto-refresh (P1)
Inertia polling/partial reload setiap 15 detik (usulan), hentikan saat halaman dilepas. Pertahankan data terakhir saat gagal, tampilkan status pembaruan. AC: angka diperbarui tanpa reload penuh dan tanpa mengganggu filter.

### FR-019 — Ekspor (P2)
GET `/admin/export/excel`, `/admin/export/pdf`. Library kompatibel seperti PhpSpreadsheet dan Dompdf. Isi nama kegiatan, periode, kategori, ranking, nomor, nama, suara, persentase, total, waktu cetak. AC: admin saja, file valid dan angka sesuai rekap.

## 5. Business rules
| ID | Aturan |
|---|---|
| BR-001–002 | Email unik; registrasi publik hanya role pemilih |
| BR-003–006 | Pemilih login dan aktif; maksimal satu suara tiap kategori, dua per kegiatan |
| BR-007–008 | Periode aktif dan waktu dalam interval [mulai, selesai) |
| BR-009–010 | Suara immutable, tidak dapat dihapus melalui aplikasi |
| BR-011 | Kategori dan periode suara berasal dari kontestan |
| BR-012–013 | Ranking berdasarkan suara; kategori terpisah |
| BR-014–015 | Validasi server, transaksi, unique constraint |
| BR-016 | Admin routes memerlukan role admin |
| BR-017 | Maksimal satu periode aktif |
| BR-018–019 | Peserta bersuara tidak dapat dihapus; admin tidak memanipulasi suara |
| BR-020 | Akun nonaktif tidak dapat voting |

Satu akun bukan satu identitas manusia; tanpa verifikasi identitas, akun ganda tetap mungkin.

## 6. Use case diagram
```mermaid
flowchart LR
 G((Guest))
 P((Pemilih))
 A((Admin))
 subgraph Sistem Voting
 U1([Beranda / daftar / detail])
 U2([Klasemen / hasil])
 U3([Registrasi / login])
 U4([Voting Kakang])
 U5([Voting Senduk])
 U6([Validasi hak suara dan periode])
 U7([Logout])
 U8([Dashboard / monitoring])
 U9([CRUD kontestan dan foto])
 U10([Kelola pemilih])
 U11([Kelola periode])
 U12([Ekspor P2])
 end
 G --- U1 & U2 & U3
 P --- U1 & U2 & U4 & U5 & U7
 A --- U1 & U2 & U7 & U8 & U9 & U10 & U11 & U12
 U4 -. include .-> U6
 U5 -. include .-> U6
```
Diagram bergaya use case dengan Mermaid; bukan notasi UML formal sepenuhnya. UC voting: precondition login aktif, pilihan valid dan periode terbuka; alur pilih, konfirmasi, validasi, simpan; postcondition suara tersimpan dan hak kategori habis; alternatif gagal tidak mengubah database.

## 7. Flowchart
### 7.1 Alur utama
```mermaid
flowchart TD
 A([Mulai]) --> B[Beranda]
 B --> C{Menu}
 C --> D[Kontestan dan detail]
 C --> E[Klasemen / hasil]
 C --> F[Login / registrasi]
 D --> G{Vote?}
 G -->|Ya| H{Login?}
 G -->|Tidak| B
 H -->|Tidak| F
 H -->|Ya| I[Proses voting]
 F --> J{Role}
 J -->|Pemilih| B
 J -->|Admin| K[Dashboard dan manajemen]
 I --> E
```
### 7.2 Registrasi
```mermaid
flowchart TD
 A[Form registrasi] --> B{Input valid dan email unik?}
 B -->|Tidak| C[Error validasi] --> A
 B -->|Ya| D[Hash password dan simpan role pemilih]
 D --> E[Login]
```
### 7.3 Login
```mermaid
flowchart TD
 A[Input email dan password] --> B{Akun aktif dan password benar?}
 B -->|Tidak| C[Error] --> A
 B -->|Ya| D[Regenerasi session]
 D --> E{Role}
 E -->|Admin| F[Dashboard]
 E -->|Pemilih| G[Halaman publik]
```
### 7.4 Voting
```mermaid
flowchart TD
 A[Pilih peserta] --> B{Konfirmasi?}
 B -->|Tidak| Z([Batal])
 B -->|Ya| C[Inertia POST]
 C --> D{Auth, role, CSRF, input valid?}
 D -->|Tidak| X[Error]
 D -->|Ya| E[Begin transaction dan lock]
 E --> F{Akun aktif, periode terbuka, peserta valid?}
 F -->|Tidak| R[Rollback]
 F -->|Ya| G{Hak suara tersedia?}
 G -->|Tidak| R
 G -->|Ya| H[Insert dengan unique constraint]
 H --> I{Berhasil?}
 I -->|Tidak| R
 I -->|Ya| J[Commit]
 J --> K[Flash sukses dan klasemen]
 R --> X
```
### 7.5 CRUD kontestan
```mermaid
flowchart TD
 A[Admin terotorisasi] --> B{Operasi}
 B -->|Tambah / edit| C[Form dan validasi foto]
 C --> D{Valid dan perubahan diizinkan?}
 D -->|Ya| E[Simpan]
 D -->|Tidak| F[Error]
 B -->|Hapus| G{Konfirmasi dan belum bersuara?}
 G -->|Ya| H[Hapus]
 G -->|Tidak| F
 E --> I[Daftar]
 H --> I
 F --> I
```
### 7.6 Klasemen
```mermaid
flowchart TD
 A[Pilih kegiatan dan kategori] --> B[Ambil peserta dan count suara]
 B --> C[Hitung total kategori]
 C --> D{Total > 0?}
 D -->|Ya| E[Hitung persentase]
 D -->|Tidak| F[Persentase 0]
 E --> G[Urut dan ranking]
 F --> G
 G --> H[Tabel, podium, waktu update]
```
### 7.7 Periode
```mermaid
flowchart TD
 A[Admin input jadwal] --> B{Valid?}
 B -->|Tidak| A
 B -->|Ya| C[Simpan]
 C --> D{Aktivasi?}
 D -->|Tidak| E[Nonaktif]
 D -->|Ya| F[Lock bersama]
 F --> G{Ada periode aktif lain?}
 G -->|Ya| H[Tolak]
 G -->|Tidak| I[Aktif]
 I --> J{Dalam jadwal?}
 J -->|Ya| K[Voting tersedia]
 J -->|Tidak| L[Voting tidak tersedia]
 K -->|Tutup atau waktu habis| L
```

## 8. ERD dan database schema
**Keputusan terbuka:** multi-periode adalah rekomendasi pada revisi terakhir, belum disetujui eksplisit. Rancangan berikut menggunakan multi-periode sebagai usulan implementasi; sebelum coding, konfirmasi apakah jobsheet mengharuskan single-periode. Untuk single-periode, hilangkan periode_id dari kontestan/voting dan gunakan UNIQUE(user_id,kategori) serta UNIQUE(nomor_peserta,kategori). Jangan mencampur kedua rancangan.

```mermaid
erDiagram
 USERS ||--o{ VOTING : memberikan
 KONTESTAN ||--o{ VOTING : menerima
 PERIODE_VOTING ||--o{ KONTESTAN : memiliki
 PERIODE_VOTING ||--o{ VOTING : mencatat
 USERS {
 bigint id PK
 varchar nama
 varchar email UK
 varchar no_hp
 varchar password
 enum role
 enum status
 }
 KONTESTAN {
 bigint id PK
 bigint periode_id FK
 varchar nomor_peserta
 varchar nama
 enum kategori
 varchar foto
 varchar asal_instansi
 varchar tempat_lahir
 date tanggal_lahir
 text visi
 text misi
 text prestasi
 text deskripsi
 }
 VOTING {
 bigint id PK
 bigint user_id FK
 bigint kontestan_id FK
 bigint periode_id FK
 enum kategori
 timestamp created_at
 }
 PERIODE_VOTING {
 bigint id PK
 varchar nama_periode
 datetime tanggal_mulai
 datetime tanggal_selesai
 enum status
 }
```

### 8.1 Data dictionary
Semua ID BIGINT UNSIGNED auto increment; FK BIGINT UNSIGNED. Kolom wajib kecuali ditandai nullable. users, kontestan, periode_voting memiliki created_at/updated_at; voting hanya created_at.

| Tabel | Kolom dan tipe | Constraint/default |
|---|---|---|
| users | id, nama VARCHAR(100), email VARCHAR(100), no_hp VARCHAR(20), password VARCHAR(255) | PK id, UNIQUE email, password hash |
| users | role ENUM(admin,pemilih), status ENUM(Aktif,Nonaktif) | default pemilih/Aktif |
| users | remember_token VARCHAR(100), email_verified_at TIMESTAMP | nullable, kompatibilitas auth |
| periode_voting | id, nama_periode VARCHAR(100), tanggal_mulai DATETIME, tanggal_selesai DATETIME, status ENUM(Aktif,Nonaktif) | PK, selesai > mulai, default Nonaktif |
| kontestan | id, periode_id, nomor_peserta VARCHAR(10), nama VARCHAR(100), kategori ENUM(Kakang,Senduk), asal_instansi VARCHAR(150) | FK periode, UNIQUE(periode_id,nomor_peserta,kategori) |
| kontestan | foto VARCHAR(255), tempat_lahir VARCHAR(100), tanggal_lahir DATE, visi/misi/prestasi/deskripsi TEXT | nullable |
| voting | id, user_id, kontestan_id, periode_id, kategori ENUM(Kakang,Senduk), created_at TIMESTAMP | FK user/periode, composite FK peserta/periode/kategori, UNIQUE(periode_id,user_id,kategori) |

### 8.2 Laravel migrations (inti)
Gunakan migration terpisah berurutan: users (adaptasi starter kit, jangan duplikasi), periode_voting, kontestan, voting. Tabel bawaan session/cache/password reset mengikuti konfigurasi Laravel. Model dengan nama tabel nonstandar harus mendeklarasikan `$table`; Voting menonaktifkan UPDATED_AT.

```php
Schema::create('users', function (Blueprint $t) {
    $t->id();
    $t->string('nama', 100);
    $t->string('email', 100)->unique();
    $t->string('no_hp', 20);
    $t->string('password');
    $t->enum('role', ['admin','pemilih'])->default('pemilih');
    $t->enum('status', ['Aktif','Nonaktif'])->default('Aktif');
    $t->timestamp('email_verified_at')->nullable();
    $t->rememberToken();
    $t->timestamps();
    $t->index(['role','status']);
});
Schema::create('periode_voting', function (Blueprint $t) {
    $t->id();
    $t->string('nama_periode', 100);
    $t->dateTime('tanggal_mulai');
    $t->dateTime('tanggal_selesai');
    $t->enum('status', ['Aktif','Nonaktif'])->default('Nonaktif');
    $t->timestamps();
    $t->index(['status','tanggal_mulai','tanggal_selesai']);
});
Schema::create('kontestan', function (Blueprint $t) {
    $t->id();
    $t->foreignId('periode_id')->constrained('periode_voting')->restrictOnDelete();
    $t->string('nomor_peserta', 10);
    $t->string('nama', 100);
    $t->enum('kategori', ['Kakang','Senduk']);
    $t->string('asal_instansi', 150);
    $t->string('foto')->nullable();
    $t->string('tempat_lahir', 100)->nullable();
    $t->date('tanggal_lahir')->nullable();
    foreach (['visi','misi','prestasi','deskripsi'] as $field) {
        $t->text($field)->nullable();
    }
    $t->timestamps();
    $t->unique(['periode_id','nomor_peserta','kategori'], 'uq_nomor_periode');
    $t->unique(['id','periode_id','kategori'], 'uq_kontestan_periode');
    $t->index(['periode_id','kategori']);
});
Schema::create('voting', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $t->foreignId('periode_id')->constrained('periode_voting')->restrictOnDelete();
    $t->unsignedBigInteger('kontestan_id');
    $t->enum('kategori', ['Kakang','Senduk']);
    $t->timestamp('created_at')->useCurrent();
    $t->unique(['periode_id','user_id','kategori'], 'uq_vote_periode_user_kategori');
    $t->foreign(['kontestan_id','periode_id','kategori'], 'fk_vote_kontestan_periode')
        ->references(['id','periode_id','kategori'])->on('kontestan')
        ->restrictOnDelete()->restrictOnUpdate();
    $t->index(['periode_id','kategori']);
});
```
Tambahkan CHECK tanggal_selesai > tanggal_mulai pada MySQL yang mendukung, serta validasi aplikasi. Untuk menjamin satu periode aktif secara konkuren, usulan: generated column bernilai 1 jika Aktif, NULL jika Nonaktif, dengan unique index; gunakan transaksi dan lock periode untuk perubahan status. Migration down menghapus tabel dalam urutan terbalik. Simpan waktu secara konsisten (usulan UTC) dan konversi Asia/Jakarta pada UI. Adaptasi starter kit dari `name` ke `nama` di seluruh form, model dan factory. Contoh migration belum dieksekusi.

### 8.3 Query klasemen
```sql
SELECT k.id,k.nomor_peserta,k.nama,k.foto,k.kategori,COUNT(v.id) AS total_suara
FROM kontestan k LEFT JOIN voting v
ON v.kontestan_id=k.id AND v.periode_id=k.periode_id AND v.kategori=k.kategori
WHERE k.periode_id=:periode_id AND k.kategori=:kategori
GROUP BY k.id,k.nomor_peserta,k.nama,k.foto,k.kategori
ORDER BY total_suara DESC,k.nomor_peserta ASC,k.id ASC;
```
Semua dashboard, hak suara, klasemen dan ekspor harus memakai scope periode yang sama. Jika tidak ada periode aktif, usulan: tampilkan kegiatan terakhir dengan label status dan nonaktifkan voting; jangan memilih periode secara ambigu. Arsip kegiatan lama read-only setelah finalisasi (aturan finalisasi perlu persetujuan).

## 9. UI/UX
Modern Cultural Elegance, identitas budaya Ponorogo. Public cream/black/gold; admin clean light. Warna #141414, #C6A15B, #F7F4ED, #FFFFFF, #71717A. Heading Playfair Display, body Plus Jakarta Sans. Spacing 4/8/12/16/24/32/48px, radius card 12–16px, button 8px, container 1280px. Pastikan kontras teks dan fokus keyboard. Komponen: navbar, hero, card peserta, tabs, dialog konfirmasi, Sonner, countdown, podium, progress, sidebar, data table, pagination, skeleton, empty/error state. Mobile-first dari 320px. Desain ini usulan, bukan ketentuan jobsheet.

## 10. Struktur proyek
```text
app/
  Enums/ (UserRole, Kategori, StatusAkun, StatusPeriode)
  Models/ (User, Kontestan, Voting, PeriodeVoting)
  Http/Controllers/Public/
  Http/Controllers/Admin/
  Http/Controllers/VotingController.php
  Http/Middleware/
  Http/Requests/
  Services/ (VotingService, KlasemenService, PeriodeVotingService)
  Policies/
resources/js/
  pages/{public,admin,auth}/
  components/{ui,kontestan,voting,klasemen,dashboard,shared}/
  layouts/
  hooks/
  types/
  lib/
database/{migrations,seeders,factories}/
routes/{web.php,admin.php}
tests/{Feature,Unit}/
docs/{PRD.md,ARCHITECTURE.md,DESIGN_SYSTEM.md,DATABASE.md,BUSINESS_RULES.md,ROADMAP.md,TASKS.md,TEST_CASES.md}
AGENTS.md
README.md
.env.example
```
Daftarkan admin.php melalui routing Laravel; gunakan named routes, middleware auth/role dan policy. Seeder admin memakai kredensial dari konfigurasi aman, bukan password produksi hardcoded.

## 11. Non-functional requirements
- SEC: Hash password, CSRF, session regeneration, HttpOnly/SameSite/Secure pada HTTPS, rate limiting, Eloquent parameter binding, React escaping (hindari dangerouslySetInnerHTML), Form Requests, policies, upload aman, error tanpa secret, privasi email/HP, transaksi dan unique constraints.
- PERF (target usulan): halaman <=3 detik, vote dan klasemen <=2 detik pada environment pengujian yang dicatat; polling 15 detik; index dan eager loading; tidak ada N+1.
- COMPAT: Chrome, Firefox, Edge, Safari modern; desktop/tablet/mobile; PHP dan Node sesuai dependency lockfile.
- UX: label form, keyboard navigation, feedback loading/error/sukses, konfirmasi voting, empty state, responsivitas.

## 12. Testing dan traceability
| ID | Skenario | Expected | FR |
|---|---|---|---|
| TC-001 | Registrasi | Akun dibuat | 004 |
| TC-002 | Login pemilih | Berhasil | 005 |
| TC-003 | Password salah | Ditolak | 005 |
| TC-004 | Daftar kontestan | Data tampil | 002 |
| TC-005 | Detail kontestan | Profil tepat | 003 |
| TC-006 | Voting pertama | Tersimpan | 007 |
| TC-007 | Voting kategori sama dua kali | Ditolak | 007 |
| TC-008 | Voting kategori berbeda | Berhasil | 007 |
| TC-009 | Klasemen | Ranking akurat | 008 |
| TC-010 | Periode ditutup | Vote ditolak | 014 |
| TC-011 | Tambah peserta | Tersimpan | 011 |
| TC-012 | Edit peserta | Diperbarui | 011 |
| TC-013 | Email duplikat | Ditolak | 004 |
| TC-014 | Guest akses admin | Ditolak | 010 |
| TC-015 | Pemilih akses admin | Ditolak | 010 |
| TC-016 | Manipulasi user_id | Diabaikan/ditolak | 007 |
| TC-017 | Manipulasi kategori/periode | Ditolak/diabaikan | 007 |
| TC-018 | Double click | Maksimal satu suara | 007 |
| TC-019 | Concurrent voting | Maksimal satu suara | 007 |
| TC-020 | SQL injection | Tidak berhasil | Semua |
| TC-021 | Stored XSS | Tidak dieksekusi | Semua |
| TC-022 | CSRF invalid | Ditolak | Semua mutasi |
| TC-023 | Upload PHP | Ditolak | 012 |
| TC-024 | Hapus peserta bersuara | Ditolak | 011 |
| TC-025 | Sebelum jadwal | Ditolak | 014 |
| TC-026 | Tepat/setelah selesai | Ditolak | 014 |
| TC-027 | Nol suara | Persentase 0 | 008 |
| TC-028 | Akun nonaktif | Vote ditolak | 013 |
| TC-029 | Aktivasi dua periode bersamaan | Maksimal satu aktif | 014 |
| TC-030 | Akses setelah logout | Ditolak | 006 |
| TC-031 | Navigasi dan mobile | Berfungsi | 001 |
| TC-032 | Hasil akhir dan label | Sesuai status | 009 |
| TC-033 | Statistik dan monitoring | Sesuai database | 010,015 |
| TC-034 | Filter gabungan | Hasil tepat | 016 |
| TC-035 | Podium kurang dari tiga/seri | Tampilan tepat | 017 |
| TC-036 | Polling gagal | Data terakhir tetap tampil | 018 |
| TC-037 | Ekspor | File dan angka valid | 019 |
| TC-038 | Vote lintas periode | Ditolak jika peserta bukan periode aktif | 007 |

Pest unit/feature untuk domain, auth, routes, validasi dan database; Playwright untuk E2E dan viewport. Uji concurrency menggunakan MySQL nyata dan koneksi terpisah, bukan hanya SQLite. Catat actual result dan status; seluruh test belum dijalankan. Jalankan php artisan test, npm run build, typecheck/lint sesuai scripts proyek, Pint dan Playwright.

## 13. Roadmap
| Fase | Pekerjaan | Deliverable |
|---|---|---|
| 1 | Foundation, starter kit, konfigurasi | Aplikasi lokal berjalan |
| 2 | Migration, models, enum, seeder, factory | Database dan relasi valid |
| 3 | Auth, middleware, policies | Hak akses teruji |
| 4 | Design system dan layouts | Komponen reusable |
| 5 | Admin CRUD, foto, pemilih, periode | Pengelolaan data berjalan |
| 6 | Public website | Beranda dan profil responsif |
| 7 | Voting engine | Transaksi dan anti-double-vote teruji |
| 8 | Klasemen dan hasil | Agregasi akurat |
| 9 | Dashboard dan reporting | Monitoring berjalan |
| 10 | QA, dokumentasi, deployment | Siap presentasi |

P0 diselesaikan sebelum P1/P2. Setiap fase membutuhkan review dan persetujuan sebelum lanjut.

## 14. Definition of Done
- [ ] Spesifikasi dan acceptance criteria terpenuhi.
- [ ] Validasi backend, authorization dan keamanan diterapkan.
- [ ] Tidak ada error PHP/JS yang diketahui; build dan lint lulus.
- [ ] Tampilan responsif dan aksesibel.
- [ ] Skenario normal, gagal dan regresi diuji.
- [ ] Dokumentasi, roadmap dan checklist diperbarui.
- [ ] Bukti pengujian dicatat, bukan sekadar klaim selesai.

## 15. Risiko dan keputusan terbuka
| Risiko/keputusan | Mitigasi |
|---|---|
| Double vote, race condition | Unique constraint, transaksi, lock konsisten |
| Manipulasi data/akses | Policy, Form Request, CSRF |
| File berbahaya | Validasi MIME, storage aman |
| Akun ganda | Keterbatasan registrasi; verifikasi identitas di luar scope |
| Salah jadwal | Waktu konsisten, boundary test |
| Scope terlalu besar | Prioritas P0 dahulu |
| Kesesuaian framework dengan jobsheet | Konfirmasi guru |
| Multi-periode vs single-periode | Konfirmasi pengguna sebelum migration |
| Seri, penutupan final dan pembukaan ulang | Konfirmasi aturan operasional; tidak menetapkan pemenang resmi |
| Versi dependency | Verifikasi saat setup dan kunci versi |

Rubrik yang disebut dalam pembahasan sebelumnya: voting 20%, database 15%, CRUD 15%, klasemen 15%, UI/UX 15%, autentikasi 10%, pengujian/presentasi 10%. Verifikasi terhadap jobsheet asli sebelum dijadikan dasar penilaian.

## 16. Instruksi implementasi untuk Codex
Baca PRD dan jobsheet asli. Jadikan PRD acuan implementasi setelah keputusan terbuka disetujui. Jika bertentangan, laporkan konflik dan jangan mengubah aturan diam-diam. Gunakan Laravel + Inertia.js + React; gunakan skill relevan yang tersedia. Buat AGENTS.md dan dokumentasi pendukung. Sebelum coding, sajikan analisis, rencana, daftar file, dependency, risiko dan acceptance criteria. Mulai fase 1 setelah persetujuan, kerjakan satu fase per tahap, uji dan laporkan hasil aktual. Jangan mengubah schema, business rules atau menambah dependency tanpa alasan dan persetujuan. Jangan menyatakan fitur selesai sebelum DoD terpenuhi.
