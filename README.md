# Bantu Sekolah

Aplikasi Laravel dan Filament untuk mengelola pengajuan bantuan pendidikan. Siswa mengajukan bantuan lewat portal publik, operator mengelola data, asesor meninjau dan melakukan survei rumah, lalu admin menetapkan keputusan akhir.

## 1. Pemahaman Permasalahan

Proses manual berbasis spreadsheet dan survei kertas menyulitkan sekolah mengelola bantuan bagi lebih dari 1.000 siswa. Proses ini memakan waktu, rentan salah input, dan dapat menghasilkan penilaian yang tidak konsisten. Aplikasi ini merapikan alur kerja dan membantu melakukan penilaian awal sebelum survei rumah.

## 2. Pendekatan Penyelesaian

- Halaman publik `/` menjelaskan program dan menyediakan tombol ke formulir siswa `/daftar`, pengecekan status `/cek-status`, serta login staf `/admin/login`.
- Siswa mengisi formulir publik `/daftar` dan dapat mengunggah dokumen. Operator juga dapat menambah pengajuan dan mengimpor data melalui CSV.
- Sistem mencocokkan siswa berdasarkan NIK/NISN, memvalidasi setiap baris impor, lalu memberi skor berbasis aturan dan menandai anomali untuk ditinjau.
- Asesor meninjau pengajuan dan mengisi hasil survei rumah. Admin mencatat keputusan kelayakan akhir.
- Audit log mencatat perubahan data. Skor dan flag dapat dijelaskan; flag tidak mengubah skor.

Kategori skor: `≥ 70` direkomendasikan, `50–69.9` dipertimbangkan, dan `< 50` tidak direkomendasikan. Skor mempertimbangkan penghasilan, tanggungan, kondisi orang tua, tempat tinggal, dan dokumen.

## 3. Asumsi dan Keputusan Teknis

- Laravel, Filament, dan SQLite dipilih agar aplikasi mudah dijalankan tanpa Docker, Redis, atau queue worker.
- Zona waktu aplikasi memakai `Asia/Jakarta` melalui `APP_TIMEZONE`, dengan fallback `UTC` di `config/app.php`.
- Skor menggunakan aturan berbobot, bukan machine learning. Belum tersedia data hasil bantuan untuk melatih atau memvalidasi model; bobot ada di `config/scoring.php` dan perlu divalidasi dengan data nyata.
- Role tetap (`operator`, `asesor`, `admin`) diatur melalui policy. Siswa tidak perlu akun karena pengajuan publik memang diminta.
- Dokumen dan data demo bersifat sintetis. Tidak ada verifikasi dokumen eksternal. Deployment publik tidak diperlukan.
- Notifikasi, integrasi data pemerintah, dan pembalikan keputusan akhir tidak termasuk cakupan build ini.
- Dashboard hanya membaca data yang sudah tersimpan. Ekspor, filter rentang tanggal, polling, dan cache tidak dibangun. Rekap asesmen terbaru diurutkan dengan `id` karena tabel `assessments` tidak memiliki kolom waktu.
- Pengecekan status memakai nomor pengajuan berurutan. Karena nomor mudah ditebak, respons hanya menampilkan status dan keputusan tanpa data pribadi, dokumen, skor, atau catatan asesor. Route dibatasi 10 permintaan per menit per IP.

## 4. Cara Menjalankan

Persyaratan: PHP 8.3+, Composer, Node.js, dan SQLite.

```powershell
composer setup
php artisan serve
```

`composer setup` membuat `.env`, menghasilkan application key, membuat file SQLite, menjalankan migrasi dan seeder demo, membuat storage link, lalu memasang dan membangun aset frontend. Untuk menjalankan ulang hanya migrasi dan seeder, gunakan `php artisan migrate --seed`.

Buka `http://127.0.0.1:8000/admin`; portal siswa tersedia di `http://127.0.0.1:8000/daftar`. Dengan Laravel Herd, buka `http://bantu-sekolah.test/admin` tanpa menjalankan `php artisan serve`.

Seeder menyiapkan data demo. Contoh CSV tersedia di `database/samples/import_demo.csv` dan `database/samples/template_import.csv`.

### Alur demo singkat

1. Buka `/` untuk melihat halaman program, lalu pilih **Daftar Bantuan Pendidikan**.
2. Isi formulir, unggah dokumen, lalu catat nomor pengajuan pada halaman konfirmasi.
3. Buka `/cek-status`, masukkan nomor pengajuan, lalu tinjau progres dan keputusan yang tampil.
4. Masuk sebagai operator, buka menu Aplikasi, dan periksa baris dari portal siswa (`Sumber: Portal siswa`).
5. Dari tabel Aplikasi, jalankan aksi Import dengan `database/samples/import_demo.csv` dan tinjau laporan berhasil/gagal.
6. Masuk sebagai asesor, buka Antrean Asesor, lalu lanjutkan atau tolak pengajuan dengan catatan.
7. Isi hasil survei rumah, lalu masuk sebagai admin untuk menetapkan keputusan akhir.
8. Buka `/admin` untuk melihat dashboard sesuai role, termasuk antrean, corong keputusan, dan aktivitas terbaru.
9. Buka Audit Log untuk menelusuri perubahan data.

Akun demo (kata sandi semua akun: `password`):

| Role | Email |
| --- | --- |
| Operator | `operator@sibantu.test` |
| Asesor | `asesor@sibantu.test` |
| Admin | `admin@sibantu.test` |

## 5. Dashboard

Dashboard bawaan Filament menampilkan widget yang berbeda per role, semuanya dibatasi pada tahun ajaran berjalan:

- **Operator**: ringkasan penerimaan (total pengajuan, draf, masuk hari ini, porsi portal siswa, aplikasi berstatus skor tanpa SKTM) dan tabel pengajuan terbaru.
- **Asesor**: ukuran antrean (menunggu penilaian, flag anomali, override, usia antrean tertua), diagram kategori skor, dan tabel asesmen terbaru.
- **Admin**: seluruh widget operator dan asesor, ditambah corong status pengajuan, tingkat kelayakan, tingkat override, diagram hasil survei, dan aktivitas audit terbaru.

Angka dihitung dari tabel yang sudah ada melalui `App\Services\DashboardMetrics`; tidak ada tabel baru. Baris tanpa pembuat ditampilkan sebagai `Portal siswa`. Jika penyebut sebuah rasio nol, nilai ditampilkan sebagai `—`. Asesmen terbaru diurutkan dengan `id` karena skema tidak menyimpan waktu asesmen.

## 6. Keterbatasan dan Pengembangan

Bobot skor belum diuji dengan hasil bantuan nyata. Dokumen hanya simulasi, dan aplikasi belum memiliki akun atau pelacakan pengajuan siswa, notifikasi, maupun integrasi data pemerintah. Keputusan akhir belum dapat dibuka atau diubah. Pengembangan berikutnya dapat mencakup validasi bobot, pelacakan dan notifikasi siswa, laporan, serta pembalikan keputusan.

Aplikasi ini dibuat sebagai solusi take-home yang berfokus pada alur utama, ketepatan pengolahan data, dan kesederhanaan—bukan sebagai aplikasi siap produksi.
