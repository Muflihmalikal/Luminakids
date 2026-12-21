# Alur Kerja Tim

Panduan kerja berdua untuk pengembangan website ujian lomba akademik **Lumina Kids**. Kedua anggota wajib membacanya sebelum membuat branch atau pull request.

## 1. Prinsip

- Semua pekerjaan dimulai dari **issue** dan berakhir lewat **pull request**.
- Tidak ada yang mengirim langsung (push) ke `main`.
- Setiap pull request ditinjau oleh orang yang satunya.
- Pekerjaan dibuat kecil supaya cepat ditinjau dan jarang bentrok.
- Kebutuhan mengacu ke SRS (`docs/SRS.md`), misalnya FR-31 atau BR-05.

## 2. Pembagian Tugas

| Nama | Komputer | Area utama |
| --- | --- | --- |
| M. Muflih Rafiansyah Fendy | Windows (Laragon) | pembayaran, ujian, audit log |
| Alya fakhrun Nisa | MacBook (Herd) | Landing page peserta, admin, PDF, monitoring |

- Desain, kode, dan pengujian dikerjakan bergantian sesuai fitur.
- Penulis pull request tidak boleh meninjau pekerjaannya sendiri. Penulisnya A, peninjaunya B, dan sebaliknya.
- Area bisa bertukar per fitur. Catat perubahannya di tabel ini.

## 3. Lingkungan Lokal: Windows dan macOS

| | Windows | macOS |
| --- | --- | --- |
| Alat | Laragon (versi Full) | Laravel Herd (gratis) |
| MySQL | Sudah termasuk di Laragon | Dipasang terpisah (DBngin atau Homebrew), karena Herd gratis tidak menyertakan MySQL |
| Terminal | Git Bash, PowerShell, atau terminal Laragon | Terminal bawaan |

**Wajib sama di kedua komputer:** PHP 8.4, versi mayor MySQL, dan Composer 2. Cek dengan `php -v`, `composer -V`, dan `mysql --version`.

### Aturan agar proyek jalan di kedua komputer

1. **Akhir baris sama (LF).** Pastikan `.gitattributes` dan `.editorconfig` ada di repositori. Laravel biasanya sudah menyertakannya. Isi acuannya:

   ```text
   # .gitattributes
   * text=auto eol=lf
   *.png binary
   *.jpg binary
   *.jpeg binary
   *.gif binary
   *.ico binary
   *.pdf binary
   *.woff2 binary
   ```

   ```ini
   # .editorconfig
   root = true

   [*]
   charset = utf-8
   end_of_line = lf
   indent_size = 4
   indent_style = space
   insert_final_newline = true
   trim_trailing_whitespace = true

   [*.md]
   trim_trailing_whitespace = false

   [*.{yml,yaml}]
   indent_size = 2
   ```

2. **Huruf besar-kecil pada nama file harus persis.** Windows dan macOS tidak membedakannya, tetapi server Linux membedakan. Nama kelas memakai PascalCase dan sama persis dengan nama file (`PesananController.php`). Folder dan file view memakai huruf kecil (`pesanan/index.blade.php`). Untuk mengganti huruf besar-kecil nama file, pakai `git mv`.
3. **Jalur file memakai helper Laravel:** `base_path()`, `storage_path()`, `public_path()`. Jangan menulis `\` atau `C:\...` di kode.
4. **File `.env` bersifat lokal.** Isinya boleh berbeda di tiap komputer (port, password, alamat). Setiap variabel baru langsung ditambahkan ke `.env.example` (tanpa nilai rahasia) dalam pull request yang sama.
5. **`composer.lock` ikut di-commit.** Pasang dengan `composer install`. Jangan menjalankan `composer update` tanpa kesepakatan. Paket baru: `composer require`, lalu commit `composer.json` dan `composer.lock`.
6. **Gunakan perintah yang jalan di kedua sistem,** misalnya `php vendor/bin/pint` dan `php artisan test`.
7. **Zona waktu aplikasi sama di kedua komputer** (`Asia/Jakarta`, di `config/app.php`). Jadwal dan timer ujian dihitung di server.
8. **Uji Midtrans.** Notifikasi pembayaran dari Midtrans butuh alamat publik sementara (misalnya ngrok). Kunci sandbox dibagikan lewat chat pribadi, bukan lewat repositori.

## 4. Alur Singkat

```mermaid
flowchart LR
  A[Issue dibuat] --> B[Buat branch dari main]
  B --> C[Kode dan commit]
  C --> D[Pull request ke main]
  D --> E{Review dan tes lolos?}
  E -- Ya --> F[Squash merge ke main]
  E -- Tidak --> C
  F --> G[Hapus branch]
```

## 5. Issue

Setiap tugas punya satu issue berisi:

- **Latar belakang**: apa yang dibutuhkan dan mengapa
- **Acuan SRS**: nomor kebutuhan (FR, BR, atau NFR)
- **Kriteria selesai**: daftar centang yang bisa diuji
- **Desain**: link Figma, jika ada

### Label

| Kelompok | Label |
| --- | --- |
| Tipe | `tipe: fitur`, `tipe: bug`, `tipe: desain`, `tipe: dokumentasi` |
| Prioritas | `prioritas: tinggi`, `prioritas: sedang`, `prioritas: rendah` |
| Area | `area: peserta`, `area: pembayaran`, `area: ujian`, `area: penilaian`, `area: admin`, `area: monitoring` |

Papan proyek memakai kolom: **Backlog, Dikerjakan, Review, Selesai**. Satu orang paling banyak mengerjakan 2 issue sekaligus.

## 6. Branch

| Branch | Fungsi | Aturan |
| --- | --- | --- |
| `main` | Versi yang dipakai peserta | Hanya menerima pull request |
| `tipe/nomor-deskripsi` | Pekerjaan satu issue | Dibuat dari `main`, dihapus setelah merge |

Contoh:

```text
feat/12-halaman-ujian
fix/34-timer-tidak-sinkron
docs/40-update-readme
design/21-komponen-kartu-lomba
hotfix/57-token-tidak-valid
```

Aktifkan proteksi branch `main` di pengaturan repositori: wajib pull request, minimal 1 persetujuan, dan force push dilarang. Jika fitur itu tidak tersedia di akun kalian (misalnya pada repositori privat), jadikan ini kesepakatan: tidak ada yang push langsung ke `main`.

## 7. Commit

Format: `tipe(area): ringkasan singkat`, huruf kecil dan kalimat perintah.

| Tipe | Dipakai untuk |
| --- | --- |
| `feat` | Fitur baru |
| `fix` | Perbaikan bug |
| `docs` | Dokumentasi |
| `style` | Format atau tampilan tanpa mengubah logika |
| `refactor` | Merapikan kode tanpa mengubah perilaku |
| `test` | Menambah atau memperbaiki tes |
| `chore` | Pekerjaan pendukung (dependensi, konfigurasi) |

Contoh:

```text
feat(ujian): tambah timer sisa waktu di halaman ujian
fix(pembayaran): perbaiki status invoice yang tidak berubah
docs(readme): tambah langkah instalasi
```

Satu commit membahas satu hal. Jangan memakai pesan seperti "update" atau "fix".

## 8. Pull Request

1. Tarik perubahan terbaru dari `main` ke branch kerja.
2. Jalankan `php artisan test` dan `php vendor/bin/pint` di komputer sendiri.
3. Buka pull request ke `main`, tulis `Closes #nomor-issue` di deskripsi.
4. Isi template pull request (bagian 16) dan tambahkan tangkapan layar untuk perubahan tampilan.
5. Minta review dari rekan satu tim.
6. Setelah disetujui, penulis melakukan *squash merge* lalu menghapus branch.

Ukuran ideal pull request: kurang dari 400 baris perubahan.

## 9. Code Review

- Peninjau menanggapi dalam **[1 hari]**.
- Yang diperiksa: sesuai kriteria issue dan SRS, logika benar, tidak ada celah keamanan, ada tes, tampilan sesuai desain, dan jalan di kedua komputer.
- Komentar sopan dan spesifik, dengan saran perbaikan.
- Penulis menjawab setiap komentar sebelum meminta review ulang.
- Jika berbeda pendapat, putuskan lewat diskusi singkat dan catat hasilnya di pull request.

## 10. Menghindari Konflik Berdua

- Bagi pekerjaan per area (bagian 2) supaya jarang menyentuh file yang sama.
- Kabari rekan sebelum mengubah file bersama: `routes/web.php`, layout Blade utama, file di `config/`, dan migrasi tabel yang sama.
- Satu perubahan tabel dikerjakan satu orang dalam satu waktu. Jangan mengubah migrasi yang sudah di-merge. Buat migrasi baru.
- Tarik `main` ke branch kerja minimal sekali sehari.
- Merge pull request secepat mungkin setelah disetujui.

## 11. Definition of Done

Sebuah issue dianggap selesai jika:

- [ ] Semua kriteria di issue terpenuhi
- [ ] Tes otomatis lolos (`php artisan test`)
- [ ] Kode rapi (`php vendor/bin/pint`)
- [ ] Tampilan sesuai desain di ponsel dan laptop
- [ ] Sudah direview rekan dan disetujui
- [ ] Dokumentasi dan `.env.example` diperbarui jika perlu
- [ ] Sudah di-merge ke `main`

## 12. Standar Kode (Laravel)

- Ikuti gaya kode Laravel dan rapikan dengan Pint sebelum commit.
- Setiap fitur penting punya tes.
- Validasi memakai Form Request. Hak akses memakai policy atau gate.
- Kunci jawaban tidak boleh dikirim ke browser peserta.
- Waktu ujian dihitung di server, bukan di browser.
- Tampilan memakai Blade dan Bootstrap 5 lewat CDN. Tidak memakai Node.js dan npm.
- Template PDF (DomPDF) memakai tata letak sederhana dan gambar lokal.

## 13. Rilis dan Hari Lomba

- Rilis berarti versi di `main` dipasang ke server, lalu diberi tag: `v1.0.0`, `v1.1.0`, dan seterusnya.
- **Code freeze**: [H-3] sebelum hari lomba. Hanya perbaikan bug yang boleh masuk.
- Sebelum rilis, uji alur lengkap (daftar, bayar, ujian, skor PDF) dengan data fiktif.
- Uji beban untuk target 1.000 peserta bersamaan dilakukan sebelum code freeze.
- Perbaikan darurat memakai branch `hotfix/...` dari `main`, tetap lewat pull request (review dipercepat).
- Buat backup database sebelum dan sesudah jadwal ujian.
- Saat lomba berlangsung, satu orang siaga memantau dashboard dan satu orang siaga untuk perbaikan.

## 14. Komunikasi dan Ritme Kerja

| Kegiatan | Jadwal | Sarana |
| --- | --- | --- |
| Sinkron singkat (apa yang selesai, apa kendalanya) | [2–3 kali seminggu] | [Meet / tatap muka] |
| Kabar harian | Setiap hari | [Chat berdua] |
| Diskusi teknis dan bug | Kapan saja | GitHub Issues |

Kendala yang menghambat lebih dari 1 hari segera dikabarkan ke rekan.

## 15. Perintah Git yang Sering Dipakai

Mulai tugas baru:

```bash
git checkout main
git pull origin main
git checkout -b feat/12-halaman-ujian
```

Simpan dan kirim pekerjaan:

```bash
git add .
git commit -m "feat(ujian): tambah timer sisa waktu"
git push -u origin feat/12-halaman-ujian
```

Ambil perubahan terbaru `main` ke branch kerja:

```bash
git fetch origin
git merge origin/main
```

Jika terjadi konflik, buka file yang bertanda konflik, pilih isi yang benar, lalu:

```bash
git add [nama-file]
git commit
```

Jangan menimpa pekerjaan rekan dengan `git push --force`.

## 16. Keamanan dan Data

- File `.env` dan kunci Midtrans **tidak boleh** di-commit. Jika terlanjur, segera ganti kuncinya dan kabari rekan.
- Peserta adalah anak-anak. Jangan memasukkan data peserta asli ke repositori, tangkapan layar, atau issue. Gunakan data fiktif.
- Seeder hanya berisi data contoh.

## 17. Template Pull Request

Simpan sebagai `.github/pull_request_template.md`:

```markdown
## Ringkasan
[Apa yang diubah dan mengapa]

Closes #[nomor-issue]
Acuan SRS: [FR-xx / BR-xx]

## Cara menguji
1. [Langkah]
2. [Hasil yang diharapkan]

## Tangkapan layar
[Untuk perubahan tampilan]

## Daftar periksa
- [ ] Tes lolos
- [ ] Sudah dirapikan dengan Pint
- [ ] Sesuai desain
- [ ] Jalan di Windows dan macOS
- [ ] `.env.example` dan dokumentasi diperbarui jika perlu
```