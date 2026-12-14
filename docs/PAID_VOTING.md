# Voting berbayar dengan Midtrans Snap

Voting berbayar menggantikan aturan satu suara gratis per kategori pada PRD awal. Pemilih aktif dapat membeli 1–1.000 suara per transaksi selama periode terbuka, dengan harga tetap Rp2.000 per suara. Pemilih dapat bertransaksi kembali untuk kategori atau kontestan yang sama. Suara historis tetap ikut dihitung.

## Konfigurasi lokal dan sandbox

1. Nyalakan layanan MySQL lokal dan arahkan konfigurasi Laravel ke `db_voting_kakang_senduk`. Jalankan `php artisan migrate` untuk menambahkan tabel `vote_orders`.
2. Di dashboard Sandbox, buka **Settings → Access Keys → Payment**. Buat **Server Key** untuk akses API dan simpan di `MIDTRANS_SERVER_KEY`. Tambahkan **Client Key** Sandbox pada `MIDTRANS_CLIENT_KEY` untuk menampilkan Snap di dalam modal. Jika memakai webhook, isi `MIDTRANS_SIGNATURE_SECRET_KEY` dengan **Signature Secret Key**. Pertahankan `MIDTRANS_IS_PRODUCTION=false` dan jalankan `php artisan config:clear` jika konfigurasi sebelumnya di-cache. [Panduan Access Keys](https://docs.midtrans.com/docs/access-keys)
3. Isi `APP_URL` dengan URL aplikasi yang dipakai pemilih untuk kembali dari checkout. Untuk menerima webhook, atur Payment Notification URL di dashboard Midtrans ke `https://<domain>/payments/midtrans/notification`. Endpoint ini harus dapat dijangkau Midtrans melalui HTTPS. Pada localhost, halaman pesanan kembali terbuka setelah pembayaran Sandbox selesai. Halaman meminta status otomatis sebagai cadangan ketika webhook belum dapat menjangkau aplikasi.
4. Buka `/voting` sebagai pemilih aktif. Pilih kategori dan kontestan, lalu klik **Lanjut** untuk mengisi rincian dukungan. Setelah pesanan dibuat, Snap tampil di modal jika Client Key tersedia. Jika Client Key belum diisi atau Snap.js gagal dimuat, checkout Midtrans langsung dibuka di tab yang sama. Kanal pembayaran yang tampil mengikuti akun merchant dan minimum nominal masing-masing kanal.

Lihat [panduan Snap](https://docs.midtrans.com/docs/snap-snap-integration-guide) dan [panduan webhook Midtrans](https://docs.midtrans.com/docs/https-notification-webhooks).

Pemilih dapat membuka transaksi sebelumnya melalui **Riwayat pembayaran** di halaman voting. Riwayat hanya memuat pesanan akun yang sedang masuk.

## Pembaruan otomatis

- Halaman pesanan memeriksa status ke server saat dibuka dan sekitar setiap 6 detik selama masih menunggu. Pemeriksaan berhenti setelah status akhir, berjeda ketika tab tersembunyi, dan mencoba ulang jika koneksi gagal. Pesanan menunggu konfirmasi hingga 2 menit setelah batas bayar yang tertera.
- Dashboard admin dan pesan dukungan di beranda serta profil meminta data terbaru setiap 5 detik saat tab terlihat. Data diperbarui lewat permintaan parsial Inertia tanpa memuat ulang halaman.

## Penghitungan dan pesan publik

- Aplikasi menetapkan nominal sesuai jumlah suara dan menyimpan setiap pesanan dengan referensi unik. Pemanggilan ulang dengan referensi yang sama memakai pesanan yang sudah dibuat.
- Pembayaran hanya dihitung setelah Get Status API mengembalikan `settlement` atau `capture` dengan `fraud_status=accept`. Webhook harus lolos pemeriksaan tanda tangan, dan referensi, nominal, serta mata uang bila tersedia harus cocok dengan pesanan lokal. Parameter URL kembalian hanya digunakan untuk navigasi.
- Permintaan checkout baru berhenti ketika periode ditutup atau waktunya kurang dari satu menit. Checkout memiliki batas bayar maksimal 15 menit, disesuaikan dengan sisa jadwal saat pesanan dibuat. Pesanan yang sudah dibuat tetap dapat dikonfirmasi saat webhook tiba setelah periode ditutup. Pengembalian dana penuh dan chargeback penuh mengeluarkan jumlah suara pesanan dari rekap. Pengembalian dana sebagian membutuhkan rekonsiliasi manual pada akun merchant dan kebijakan panitia.
- Pesan dukungan dan nama tampilan bersifat opsional. Beranda dan profil memuat sampai 12 pesan terbaru dalam konteks masing-masing. Pesan hanya tampil untuk pesanan berbayar dan diberikan sebagai teks biasa. Alamat email serta nomor HP pemilih tidak dipublikasikan.
- Tabel `voting` menyimpan suara historis. Klasemen, dashboard, hasil admin, dan ekspor menjumlahkan suara lama dengan kuantitas pesanan terverifikasi. Koreksi pembayaran yang datang terlambat dapat mengubah rekap setelah jadwal selesai.

Gunakan sandbox untuk verifikasi sebelum pemakaian produksi. Pengaktifan produksi memerlukan konfigurasi merchant, Server Key produksi, URL webhook publik, dan keputusan panitia tentang rekonsiliasi atau pengembalian dana.
