# Backend Voting Kakang Senduk

Backend menggunakan rute web Laravel, autentikasi sesi, CSRF, dan respons halaman Inertia. Halaman publik, pemilih, dan admin menggunakan React. Akun admin dibuat melalui `php artisan voting:create-admin` dengan kata sandi yang dimasukkan secara tersembunyi. Setelah masuk sebagai administrator, buka `/admin/dashboard`. Jalankan `php artisan storage:link` untuk menyajikan foto kontestan. Direktori foto perlu disajikan sebagai berkas statis tanpa penangan skrip di server web.

Formulir tambah dan edit kontestan serta periode tampil sebagai modal di atas daftar. Rute GET untuk tambah dan edit kontestan memuat prop `editor` bersama daftar, sehingga tautan langsung dan validasi Inertia tetap bekerja. Hapus kontestan dan perubahan status memakai dialog konfirmasi.

## Voting berbayar

Aturan pembayaran, penyiapan Midtrans, serta penghitungan suara historis dan pesanan dijelaskan di [Voting berbayar](PAID_VOTING.md).

## Rute dan data Inertia

| Rute | Akses dan data utama |
| --- | --- |
| `GET /` | Publik. Props `periode` berisi jadwal dan fase voting. |
| `GET /kontestan`, `GET /kontestan/{kontestan}` | Publik. Daftar berpaginasi dan profil. Daftar menerima `keyword`, `kategori`, `periode_id`, dan `page`. |
| `GET\|POST /register` | Tamu. Kirim `nama`, `email`, `no_hp`, `password`, dan `password_confirmation`. |
| `GET\|POST /login`, `POST /logout` | Login menerima email dan kata sandi. Logout memerlukan sesi dan CSRF. |
| `GET\|POST /voting` | Pemilih aktif. GET mengirim jadwal, kontestan, konfigurasi checkout, dan riwayat transaksi akun tersebut. POST menerima `checkout_id`, `kontestan_id`, `quantity`, serta `supporter` dan `comment` opsional. |
| `GET /voting/pembayaran/{order}`, `POST /voting/pembayaran/{order}/cek` | Pemilik pesanan. GET menampilkan halaman. POST dengan `Accept: application/json` memeriksa status dan mengembalikan `status`, `checkout_url`, dan `auto_check` untuk pembaruan otomatis. |
| `POST /payments/midtrans/notification` | Webhook Midtrans dengan validasi tanda tangan dan pemeriksaan status melalui API. |
| `GET /klasemen`, `GET /hasil-pemilihan` | Publik. Props `laporan` berisi peringkat, podium, jumlah, persentase, dan waktu pembaruan per periode. |
| `GET /admin/dashboard`, `GET /admin/hasil-voting` | Admin aktif. Props `laporan` memakai perhitungan yang sama dan `pilihan_periode` menyediakan daftar periode untuk penyaringan. Dashboard menambahkan jumlah seluruh akun pemilih. |
| `GET\|POST /admin/kontestan`, `GET /admin/kontestan/create`, `GET /admin/kontestan/{kontestan}/edit`, `PATCH\|DELETE /admin/kontestan/{kontestan}` | Admin aktif. Data kontestan mengikuti PRD dan wajib menyertakan `periode_id`. Kirim perubahan foto sebagai multipart POST dengan `_method=PATCH`. |
| `GET /admin/pemilih`, `PATCH /admin/pemilih/{user}/status` | Admin aktif. Daftar mendukung pencarian dan menampilkan jumlah suara per kategori. PATCH menerima `status` berupa `Aktif` atau `Nonaktif`. |
| `GET\|POST /admin/periode`, `PATCH /admin/periode/{periode}` | Admin aktif. Form menerima `nama_periode`, `tanggal_mulai`, `tanggal_selesai`, dan `status` opsional. Kirim jadwal dalam format `YYYY-MM-DDTHH:mm` waktu Asia/Jakarta. |
| `PATCH /admin/periode/{periode}/activate`, `PATCH /admin/periode/{periode}/deactivate` | Admin aktif. Tindakan eksplisit untuk membuka atau menutup periode. |
| `GET /admin/export/excel`, `GET /admin/export/pdf` | Admin aktif. Unduhan XLSX dan PDF melalui navigasi HTTP biasa. |

Gunakan `periode_id` opsional untuk melihat rekap periode tertentu. Publik dapat memilih periode yang ditampilkan saat ini atau periode yang sudah berakhir. Props autentikasi bersama hanya memuat ID, nama, dan role. URL foto bernilai `null` bila kontestan belum memiliki foto.

Mutasi bisnis merespons dengan redirect, error form, dan Inertia flash. Penolakan oleh middleware menggunakan status HTTP Laravel, dengan kode `UNAUTHENTICATED`, `FORBIDDEN`, atau `INVALID_CSRF` pada header `X-Vote-Code`. Klasemen dan hasil sementara menggunakan polling Inertia setiap 15 detik untuk props `laporan`, dengan parameter periode dan pilihan kategori tetap dipertahankan.

Dashboard admin memperbarui rekap suara dan pilihan periode melalui polling parsial setiap 5 detik saat tab terlihat. Beranda dan profil kontestan memperbarui pesan dukungan dalam interval yang sama. Polling berhenti selama tab tidak terlihat dan berjalan kembali saat tab dibuka. Dashboard dengan arsip yang dipilih secara eksplisit menampilkan hasil tetap.

## Aturan periode dan rekap

Jadwal tersimpan dalam UTC dan periode terbuka pada interval mulai inklusif hingga selesai eksklusif. Penonaktifan sebelum jadwal selesai menutup voting sementara. Setelah waktu selesai, hasil menjadi final dan aplikasi mengunci perubahan periode serta kontestannya. Periode yang masih berstatus aktif perlu dinonaktifkan sebelum periode lain diaktifkan. Klasemen memakai peringkat yang sama untuk jumlah suara seri dan menampilkan peserta yang belum menerima suara.

Pesanan dibuat dalam transaksi dengan pemeriksaan ulang periode, kontestan, dan status pemilih. Konfirmasi pembayaran memperbarui satu pesanan dengan lock eksklusif agar callback berulang tidak menggandakan suara. Seluruh laporan menggunakan agregasi yang sama.
