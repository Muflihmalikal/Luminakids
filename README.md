# Lumina Kids – Website Ujian Lomba Akademik

Website ujian online untuk lomba akademik siswa SD yang diselenggarakan komunitas **Lumina Kids**. Peserta mendaftar, membayar, lalu mengerjakan ujian IPAS, Matematika, Bahasa Inggris, dan kategori lain yang ditambahkan panitia.

> Status: dalam pengembangan. Kebutuhan lengkap ada di dokumen SRS (versi terbaru 1.5).

## Fitur Utama

- Pendaftaran peserta dengan persetujuan orang tua/wali
- Pilih satu, beberapa, atau semua kategori lomba, dengan diskon paket
- Pembayaran lewat Midtrans (QRIS, virtual account, e-wallet)
- Setelah lunas: token ujian, jadwal pengerjaan, dan tautan grup WhatsApp orang tua/wali
- Ujian online: pilihan ganda, pilihan ganda kompleks, dan esai
- Info durasi dan jumlah soal sebelum ujian, timer dihitung di server, jawaban tersimpan otomatis
- Audit log: pindah tab atau aplikasi dicatat tanpa menghentikan ujian
- Penilaian otomatis (PG) dan manual (esai), skor akhir dapat diunduh dalam PDF
- Dashboard monitoring untuk stakeholder

## Peran Pengguna

| Peran | Tugas |
| --- | --- |
| Peserta | Mendaftar, membayar, mengerjakan ujian, mengunduh skor |
| Admin/Panitia | Mengelola kategori, jadwal, peserta, pembayaran, dan token |
| Pembuat soal | Mengelola bank soal |
| Korektor | Menilai soal esai |
| Stakeholder | Memantau lomba, mengatur harga, paket, dan diskon |

Stakeholder dan admin bisa jadi orang yang sama, jadi satu akun boleh memiliki lebih dari satu peran.

## Aturan Penting

- PG kompleks mendapat poin penuh hanya jika semua pilihan tepat, tanpa nilai sebagian.
- Pelanggaran (pindah tab/aplikasi) hanya dicatat dan tidak mengurangi skor.
- Perubahan harga atau diskon tidak mengubah invoice yang sudah dibuat.
- Kunci jawaban tidak pernah dikirim ke browser peserta.

## Teknologi

| Bagian | Pilihan |
| --- | --- |
| Backend | Laravel 13 (PHP 8.3 minimal, disarankan 8.4) |
| Tampilan | Blade + Bootstrap 5 (lewat CDN, tanpa Node.js dan npm) |
| Database | MySQL |
| Pembayaran | Midtrans (`midtrans/midtrans-php`) |
| Ekspor PDF | DomPDF (`barryvdh/laravel-dompdf`) |

## Memulai

### Prasyarat

- PHP 8.4 (minimal 8.3), Composer 2, MySQL, dan Git
- Node.js dan npm **tidak diperlukan**

### Lingkungan lokal

Kedua komputer berbeda sistem operasi. Pilih salah satu sesuai komputer masing-masing.

| Komputer | Pilihan | Catatan |
| --- | --- | --- |
| Windows | Laragon (versi Full) | PHP, Composer, dan MySQL dalam satu installer |
| macOS | Laravel Herd (gratis) + MySQL terpisah | Herd gratis tidak menyertakan MySQL. Pasang lewat DBngin atau Homebrew |
| Windows dan macOS | Laravel Sail (Docker) | Lingkungan identik di kedua komputer. Di Windows butuh WSL2 |

**Yang wajib sama di kedua komputer:** PHP 8.4, versi mayor MySQL, dan Composer 2. Cek dengan:

```bash
php -v
composer -V
mysql --version
```

### Instalasi

Di Windows, gunakan Git Bash, PowerShell, atau terminal Laragon.

```bash
git clone [URL-REPOSITORI]
cd [NAMA-FOLDER]
composer install
cp .env.example .env
php artisan key:generate
```

Di Windows CMD, ganti `cp .env.example .env` dengan `copy .env.example .env`.

Buat database di MySQL:

```sql
CREATE DATABASE lumina_kids CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lanjutkan:

```bash
php artisan migrate --seed
php artisan serve
```

Aplikasi berjalan di `http://127.0.0.1:8000`.

### Pengaturan `.env`

Isi nilai berikut di file `.env`. Jangan pernah mengunggah file `.env` ke GitHub.

```env
APP_NAME="Lumina Kids"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lumina_kids
DB_USERNAME=[user]
DB_PASSWORD=[password]

# Midtrans (gunakan kunci sandbox saat pengembangan)
MIDTRANS_SERVER_KEY=[server-key]
MIDTRANS_CLIENT_KEY=[client-key]
MIDTRANS_IS_PRODUCTION=false
```

Menguji notifikasi pembayaran dari Midtrans ke komputer lokal membutuhkan alamat publik sementara, misalnya lewat ngrok.

### Paket utama

Dipasang sekali oleh yang membuat proyek. Setelah itu cukup `composer install`.

```bash
composer require midtrans/midtrans-php
composer require barryvdh/laravel-dompdf
```

### Catatan PDF (DomPDF)

- Tambahkan `<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>` di template PDF agar huruf tampil benar.
- Logo dan gambar memakai file lokal, bukan alamat internet.
- Gunakan tata letak sederhana (tabel atau blok). Hindari flexbox dan grid.

## Dua Komputer: Windows dan macOS

- Gunakan `.gitattributes` dan `.editorconfig` dari repositori agar akhir baris sama (LF).
- Nama file dan kelas harus persis sama huruf besar-kecilnya. Windows dan macOS tidak membedakannya, tetapi server Linux membedakan.
- Pakai fungsi path Laravel (`base_path()`, `storage_path()`), jangan menulis garis miring terbalik (`\`).
- Commit `composer.lock`, dan gunakan `composer install`, bukan `composer update`.

Aturan lengkapnya ada di `docs/ALUR_KERJA.md`.

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| `docs/SRS.md` | Kebutuhan perangkat lunak, use case, ERD, flowchart |
| `docs/PROMPT_DESAINER.md` | Panduan dan prompt untuk desainer |
| `docs/ALUR_KERJA.md` | Alur kerja tim: branch, commit, pull request, review |

## Berkontribusi

Baca `docs/ALUR_KERJA.md` sebelum membuat branch atau pull request.

## Tim

| Nama | Komputer | Fokus |
| --- | --- | --- |
| M. Muflih Rafiansyah Fendy | Windows | pembayaran, ujian |
| Alya Fakhrun Nisa | MacBook | landing page peserta, admin, PDF |

## Lisensi
*_*