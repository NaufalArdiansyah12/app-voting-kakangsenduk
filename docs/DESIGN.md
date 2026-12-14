# Desain Sistem Voting Kakang Senduk Ponorogo

Panduan desain untuk halaman publik dan area admin aplikasi Laravel, Inertia.js, dan React. Dokumen ini menerjemahkan [PRD](PRD.md) §4, §9, dan §11 menjadi aturan tampilan, komponen, dan keadaan antarmuka. Gunakan [kontrak backend](BACKEND.md) untuk rute, hak akses, status periode, dan data suara.

> **Pembaruan alur voting.** Gunakan pilihan kontestan, jumlah suara, total pembayaran, dan kolom pesan dukungan opsional. Setelah ditinjau, pesanan memiliki halaman status dengan tautan ke checkout Midtrans. Beranda dan profil menampilkan pesan yang telah terverifikasi. Detail perilaku tersedia di [Voting berbayar](PAID_VOTING.md).

## Arah visual

| Area | Keputusan desain | Rujukan |
| --- | --- | --- |
| Publik | Gunakan kanvas krem, judul editorial, dan foto kontestan sebagai pusat perhatian. Beri ruang antarseksi agar jadwal, profil, dan ajakan memilih mudah dipindai. Emas menandai tindakan utama atau elemen identitas acara. | [Parallel di Refero Styles](https://styles.refero.design/style/2230ba53-445e-411d-b483-16410a072639) |
| Admin | Gunakan ruang kerja terang dengan panel datar, garis pemisah tipis, angka yang menonjol, kontrol ringkas, dan satu tindakan utama per konteks. Pertahankan aksen identitas pada navigasi, lalu gunakan warna secara hemat di area data. | [Dub di Refero Styles](https://styles.refero.design/style/b0d80806-b724-4ed1-a1d1-074edd3c9bc9) |

Identitas Ponorogo hadir lewat potret, nama kegiatan, dan materi budaya yang tersedia. Gunakan aset berizin dan pertahankan dimensi foto ketika menampilkan placeholder. Susunan halaman, palet merek, dan bahasa antarmuka mengikuti kebutuhan Kakang Senduk.

## Token desain

| Peran | Nilai | Pemakaian |
| --- | --- | --- |
| Latar publik | `#F7F4ED` | Kanvas utama halaman publik. |
| Permukaan | `#FFFFFF` | Kartu, formulir, modal, dan area data admin. |
| Teks utama | `#141414` | Judul, angka penting, label, dan teks pada tombol emas. |
| Teks sekunder | `#71717A` pada putih, `#665F53` pada krem | Metadata, tanggal, dan keterangan. |
| Aksen merek | `#C6A15B` | Isian tombol utama publik dengan teks gelap, aksen identitas, dan penanda visual. |
| Aksen teks | `#78562B` | Tautan atau aksen teks bernuansa emas di permukaan terang. |
| Struktur admin | `#F5F3EE`, `#E4DED2`, `#202F27` | Latar ruang kerja, garis dekoratif panel, dan latar sidebar. |
| Status galat | `#962D2A` | Pesan kesalahan dan tindakan destruktif, disertai label yang menjelaskan masalah. |

- **Tipografi.** Playfair Display untuk judul editorial publik. Gunakan 32–56 px untuk hero dan 24–32 px untuk judul bagian. Plus Jakarta Sans untuk teks, navigasi, formulir, dan area data. Gunakan 16 px untuk teks utama, 14 px untuk kontrol dan tabel, serta 28–36 px untuk angka utama dashboard. Terapkan angka tabular untuk kolom yang dibandingkan.
- **Jarak.** Gunakan skala 4, 8, 12, 16, 24, 32, dan 48 px. Mulai dengan padding horizontal 16 px di layar kecil. Gunakan wadah konten hingga 1280 px, panel admin dengan padding 16–24 px, dan celah antarseksi publik 32–48 px.
- **Bentuk.** Radius kartu 12–16 px dan radius tombol 8 px. Panel data memakai garis pemisah 1 px. Beri elevasi yang cukup pada modal agar batas lapisannya terbaca.
- **Tindakan.** Tombol utama memakai isian kontras. Tindakan sekunder memakai garis atau tampilan teks. Pakai cincin fokus yang jelas pada permukaan terang dan gelap. Garis panel berkontras rendah berfungsi sebagai pemisah dekoratif.

## Halaman publik

| Halaman | Susunan dan interaksi | PRD |
| --- | --- | --- |
| Beranda `/` | Navbar, hero dengan judul kegiatan dan foto, jadwal serta status, tautan ke daftar kontestan dan klasemen, lalu footer. Tampilkan “Mulai voting” saat periode terbuka. Gunakan jadwal lengkap sebagai informasi yang menyertai hitung mundur. | FR-001 |
| Daftar `/kontestan` | Pertahankan konteks periode. Kartu menampilkan potret 3:4, nomor, kategori, nama, instansi, ringkasan, dan tautan profil. Pencarian dan filter kategori dapat dipakai bersama. Pagination mempertahankan filter dan periode. Bedakan daftar kosong dari pencarian yang tidak menemukan hasil. | FR-002, FR-012, FR-016 |
| Profil `/kontestan/{kontestan}` | Potret dan identitas di bagian atas, diikuti deskripsi, visi, misi, dan prestasi bila tersedia. CTA mencerminkan jadwal dan hak suara. | FR-003 |
| Registrasi dan masuk `/register`, `/login` | Formulir satu kolom dengan label tetap, petunjuk, dan validasi di dekat field. Gunakan bahasa Indonesia untuk pesan galat. Sediakan aksi “Keluar” bagi pengguna yang sudah masuk. | FR-004–FR-006 |
| Voting `/voting` | Tampilkan kontestan per kategori, jumlah suara, kolom pesan opsional, dan total pembayaran. Buka dialog konfirmasi sebelum membuat pesanan. | FR-007 |
| Klasemen dan hasil `/klasemen`, `/hasil-pemilihan` | Tampilkan periode, label “Sementara” atau “Final” sesuai data server, pilihan kategori, peringkat, nomor, nama, potret, jumlah suara, persentase, total kategori, dan waktu pembaruan. Podium memakai maksimal tiga peserta yang tersedia. | FR-008, FR-009, FR-017, FR-018 |

### Alur pemberian suara

1. Pengunjung yang ingin memilih masuk terlebih dahulu. Pemilih aktif memilih satu kontestan untuk setiap transaksi dan menentukan jumlah suara. Admin dapat melihat profil dan hasil publik.
2. Tampilkan nama, kategori, jumlah suara, dan nominal di dialog. Sediakan “Batal” dan “Buat pesanan”. Nonaktifkan pengiriman ulang saat diproses.
3. Tampilkan batas bayar dan tautan checkout di halaman status. Setelah pembayaran terverifikasi, perlihatkan konfirmasi dan tautan ke klasemen.
4. Saat periode tertutup atau peserta tidak tersedia, tampilkan penyebab dan arahkan pengguna ke jadwal, daftar peserta, atau klasemen sesuai konteks.

Jadwal menggunakan WIB dengan zona waktu `Asia/Jakarta`. Bedakan “Belum dimulai”, “Sedang berlangsung”, “Ditutup”, dan “Berakhir” dengan teks. Label “Final” mengikuti data server. Peserta bersuara nol tetap terlihat di tabel, dan persentase ditampilkan sebagai 0% bila total kategori nol. Peringkat seri mengikuti data server. Podium menunjukkan hasil voting publik, sementara penetapan pemenang resmi mengikuti proses penjurian.

## Dashboard dan pengelolaan admin

| Bagian | Susunan dan interaksi | PRD |
| --- | --- | --- |
| Navigasi | Sidebar memuat Dashboard, Kontestan, Pemilih, Periode, dan Hasil Voting. Tandai halaman aktif dan gunakan menu ringkas pada layar kecil. | FR-010–FR-015 |
| Dashboard `/admin/dashboard` | Letakkan pemilih periode di dekat judul. Tampilkan jumlah kontestan, pemilih terdaftar, total suara dan status periode. Beri label “Pemilih terdaftar” untuk jumlah akun secara keseluruhan. Tampilkan jumlah suara Kakang dan Senduk dalam ringkasan kategori dan grafik batang per kontestan. | FR-010, FR-018 |
| Hasil Voting `/admin/hasil-voting` | Sediakan pemilih periode dan kategori, grafik dan tabel peringkat, total, persentase, serta waktu pembaruan. Tabel menjadi cara membaca angka yang setara dengan grafik. Tautan dari dashboard mempertahankan periode. Ekspor XLSX dan PDF mengikuti konteks rekap yang ditampilkan saat tersedia. | FR-015, FR-018, FR-019 |
| Kontestan `/admin/kontestan` | Daftar menjadi konteks utama. Tambah dan edit memakai modal dengan pratinjau foto, label field, dan galat per field. Hapus memakai konfirmasi yang menyebut nama peserta. Jika ada suara atau periode terkunci, jelaskan tindakan yang dibatasi. | FR-011, FR-012, FR-016 |
| Pemilih `/admin/pemilih` | Tabel memuat nama, informasi kontak, status, dan jumlah suara per kategori. Perubahan status memakai konfirmasi. Data kontak berada di area admin. | FR-013, FR-016 |
| Periode `/admin/periode` | Tampilkan nama, jadwal, dan status. Tambah serta edit memakai modal. Konfirmasi pembukaan dan penutupan menyebut periode dan dampaknya terhadap voting. Tampilkan pesan server jika jadwal keliru atau periode lain masih aktif. | FR-014 |

### Pembaruan suara

- Saat tab terlihat, perbarui dashboard dan halaman hasil admin setiap 5 detik serta klasemen publik setiap 15 detik melalui partial reload Inertia. Perbarui angka, grafik, tabel, dan waktu pembaruan dari snapshot server yang sama sambil mempertahankan kategori, periode, posisi gulir, dan fokus pengguna.
- Dashboard mengikuti periode bawaan aplikasi saat pilihan periode tidak ditetapkan. Arsip final yang dipilih secara eksplisit ditampilkan sebagai rekap tetap. Jika belum ada periode dalam konteks, tampilkan pesan yang menjelaskan bagaimana memulai atau memilih rekap.
- Pertahankan data terakhir ketika koneksi gagal. Tampilkan pesan “Gagal memperbarui. Data terakhir tetap ditampilkan.” dan aksi “Coba lagi” pada laporan admin. Gunakan status yang terbaca pembaca layar untuk perubahan yang perlu diketahui pengguna. Hindari membacakan ulang seluruh tabel pada tiap pembaruan.
- Grafik menggunakan batang horizontal dengan label kategori, nama atau nomor peserta, dan jumlah suara. Saat total kategori nol, tampilkan pesan “Belum ada suara tercatat” dan pertahankan daftar kontestan pada tabel peringkat bila sudah tersedia.

### Modal dan kondisi formulir

- Saat modal dibuka, pindahkan fokus ke judul atau kontrol pertama yang relevan dan pertahankan navigasi keyboard di dalam modal. Pengguna dapat menutup modal dengan tombol yang berlabel jelas atau Escape pada keadaan yang memungkinkan. Saat ditutup, fokus kembali ke pemicu. Untuk konfirmasi hapus, fokus awal pada tindakan “Batal”.
- Gunakan judul spesifik seperti “Tambah kontestan” atau “Tutup periode”. Tombol utama menyebut tindakan, misalnya “Simpan perubahan” atau “Tutup periode”. Pertahankan isi formulir dan posisi pengguna saat validasi gagal. Hubungkan pesan validasi dengan field terkait.
- Gunakan modal yang dapat digulir di layar kecil dengan tindakan di bagian bawah yang mudah dijangkau. Pada unggahan foto, tampilkan format yang diterima dan batas ukuran sesuai validasi server. Gunakan notifikasi singkat untuk hasil sukses dan pesan yang dapat dibaca kembali untuk kegagalan yang perlu ditangani.

## Responsivitas dan aksesibilitas

- Mulai pada lebar 320 px. Tumpuk isi hero, kartu, filter, serta panel laporan bila ruang terbatas. Gunakan dua atau tiga kolom kartu ketika lebar memadai. Biarkan area tabel bergulir secara horizontal secara terpisah dari halaman.
- Gunakan heading berurutan, label formulir yang terlihat, navigasi keyboard, fokus yang terlihat, dan sasaran sentuh sekitar 44 × 44 px untuk kontrol utama. Saat pilihan kategori menggunakan tab, dukung keyboard dan status terpilih yang dapat dibaca.
- Targetkan rasio kontras 4,5:1 untuk teks biasa dan 3:1 untuk teks besar serta indikator visual yang diperlukan. Gunakan label, angka, atau ikon berlabel bersama warna pada status, kategori, peringkat, dan galat.
- Beri teks alternatif pada potret yang membawa informasi. Potret pendamping yang berdekatan dengan nama yang sama dapat ditandai dekoratif. Hormati preferensi pengurangan gerak pada transisi dan animasi.
- Berikan keadaan awal memuat, kosong, dan gagal. Gunakan skeleton dengan ukuran yang mendekati konten awal. Pada pembaruan berkala, pertahankan panel yang sudah tampil agar fokus dan posisi halaman stabil.

## Pemeriksaan sebelum penerapan desain

- Tinjau halaman publik, dashboard, dan satu modal CRUD pada lebar 320, 768, dan 1440 px. Periksa nama peserta panjang, potret kosong, navigasi, tindakan utama, dan area gulir tabel.
- Selesaikan alur voting dengan keyboard. Periksa fokus modal, batal, pembuatan pesanan, pembayaran yang belum terverifikasi, dan penutupan periode setelah dialog dibuka.
- Cocokkan total, urutan, persentase, dan label periode antara dashboard, tabel hasil, dan klasemen. Uji kategori tanpa suara, peringkat seri, serta podium dengan kurang dari tiga kontestan.
- Biarkan dashboard terbuka saat suara baru masuk. Periksa pembaruan angka dan grafik, retensi filter, jeda saat tab tersembunyi, pemulihan setelah kegagalan, serta perilaku arsip final.

Komponen terkait tersedia di [halaman React](../resources/js/pages), [komponen publik](../resources/js/components/public), [komponen admin](../resources/js/components/admin), dan [stylesheet](../resources/css).
