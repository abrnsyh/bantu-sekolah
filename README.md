# Bantu Sekolah

Aplikasi Laravel dan Filament untuk mengelola pengajuan bantuan pendidikan. Siswa mengajukan bantuan lewat portal publik, operator mengelola data, asesor meninjau dan melakukan survei rumah, lalu admin menetapkan keputusan akhir.

## 1. Pemahaman Permasalahan

Proses manual berbasis spreadsheet dan survei kertas menyulitkan sekolah mengelola bantuan bagi lebih dari 1.000 siswa. Proses ini memakan waktu, rentan salah input, dan dapat menghasilkan penilaian yang tidak konsisten. Aplikasi ini merapikan alur kerja dan membantu melakukan penilaian awal sebelum survei rumah.

## 2. Pendekatan Penyelesaian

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
- Dashboard, notifikasi, integrasi data pemerintah, dan pembalikan keputusan akhir tidak termasuk cakupan build ini.

## 4. Cara Menjalankan

Persyaratan: PHP 8.3+, Composer, dan SQLite. Node.js hanya diperlukan untuk build Vite.

Windows PowerShell:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000/admin`; portal siswa tersedia di `http://127.0.0.1:8000/daftar`. Dengan Laravel Herd, buka `http://bantu-sekolah.test/admin` tanpa menjalankan `php artisan serve`.

Seeder menyiapkan data demo. Contoh CSV tersedia di `database/samples/import_demo.csv` dan `database/samples/template_import.csv`.

Akun demo (kata sandi semua akun: `password`):

| Role | Email |
| --- | --- |
| Operator | `operator@sibantu.test` |
| Asesor | `asesor@sibantu.test` |
| Admin | `admin@sibantu.test` |

## 5. Keterbatasan dan Pengembangan

Bobot skor belum diuji dengan hasil bantuan nyata. Dokumen hanya simulasi, dan aplikasi belum memiliki akun atau pelacakan pengajuan siswa, notifikasi, maupun integrasi data pemerintah. Keputusan akhir belum dapat dibuka atau diubah. Pengembangan berikutnya dapat mencakup validasi bobot, pelacakan dan notifikasi siswa, laporan, serta pembalikan keputusan.

Aplikasi ini dibuat sebagai solusi take-home yang berfokus pada alur utama, ketepatan pengolahan data, dan kesederhanaan—bukan sebagai aplikasi siap produksi.
