# Panduan dan Prompt untuk Desainer

Dokumen ini menjelaskan apa yang perlu didesain untuk website ujian lomba akademik **Lumina Kids**, beserta prompt siap pakai.

## 1. Tentang Proyek

Website ujian online untuk lomba akademik siswa SD. Peserta mendaftar, membayar, lalu mengerjakan ujian IPAS, Matematika, Bahasa Inggris, dan kategori lain yang ditambahkan panitia. Kebutuhan lengkap ada di SRS (`docs/SRS.md`).

Website dibangun dengan **Laravel (Blade) dan Bootstrap 5**, jadi desain harus bisa diwujudkan dengan Bootstrap 5.

## 2. Pengguna

| Pengguna | Kebutuhan utama |
| --- | --- |
| Siswa SD (kelas 1–6) | Mengerjakan ujian dengan mudah dan tidak bingung |
| Orang tua/wali | Mendaftar, membayar, menerima token, jadwal, dan grup WhatsApp |
| Panitia (admin) | Mengelola kategori, soal, pembayaran, dan koreksi esai |
| Stakeholder | Memantau lomba dan mengatur harga, paket, dan diskon |

Stakeholder dan admin bisa jadi orang yang sama.

## 3. Identitas Visual

| Elemen | Nilai |
| --- | --- |
| Logo | Logo Lumina Kids (file terlampir) |
| Navy | `#172A86` |
| Biru utama | `#1E5EE0` |
| Kuning | `#F5C530` |
| Teks | `#14213D` |
| Teks sekunder | `#55607A` |
| Latar | `#F4F7FF` |
| Garis | `#DCE3F2` |
| Sukses | `#17794F` (latar `#DDF5E8`) |
| Peringatan | `#6B4E00` (latar `#FFF1C2`) |
| Font | Nunito (400, 600, 800) |
| Ikon | Bootstrap Icons atau SVG sederhana berkontur |
| Bentuk | Sudut membulat 12–20 px, bayangan tipis |

Warna di atas diambil dari logo dan mockup awal. Boleh disempurnakan, tetapi tetap dekat dengan logo.

## 4. Batasan Teknis untuk Desain

### Bootstrap 5

| Ukuran | Lebar contoh | Breakpoint Bootstrap |
| --- | --- | --- |
| Ponsel | 360 px | di bawah 576 px |
| Tablet | 768 px | md (768 px ke atas) |
| Laptop | 1280 px | xl (1200 px ke atas) |

- Gunakan grid 12 kolom dengan jarak antarkolom 24 px.
- Lebar konten maksimal 1140 px pada layar 1200 px ke atas.
- Jarak memakai skala Bootstrap: 4, 8, 16, 24, 48 px.
- Rancang dengan komponen standar Bootstrap yang diberi gaya sendiri: navbar, card, button, badge, form, table, modal, dan progress bar.
- Hindari animasi berat dan gambar besar. Peserta ujian bisa mencapai 1.000 orang bersamaan.

### Template PDF skor (DomPDF)

- Ukuran A4 dengan tata letak sederhana berbasis tabel atau blok. Hindari flexbox dan grid.
- Logo berupa file lokal (PNG atau SVG).
- Nunito tidak otomatis tersedia di PDF. Gunakan font bawaan PDF, atau minta developer memasang font Nunito.

## 5. Daftar Layar

Kolom "Mockup" menandai layar yang sudah punya mockup awal. Mockup itu hanya referensi dan boleh diubah. Link: [-----].

| No | Layar | Pengguna | Isi utama | Mockup |
| --- | --- | --- | --- | --- |
| 1 | Beranda profil lomba | Semua | Navbar, pengenalan, kategori, cara daftar, kontak | Ada |
| 2 | Daftar dan masuk | Orang tua/wali | Data anak, data wali, persetujuan wali, verifikasi email | Belum |
| 3 | Pilih lomba dan paket | Orang tua/wali | Kartu kategori, diskon paket otomatis, ringkasan pesanan | Ada |
| 4 | Pembayaran | Orang tua/wali | Rincian harga, diskon, total, metode bayar, status | Belum |
| 5 | Dashboard peserta | Peserta, wali | Status lomba, token, jadwal, grup WA, unduh skor | Ada |
| 6 | Persiapan ujian | Peserta | Durasi, jumlah soal, jenis soal, aturan, input token | Belum |
| 7 | Halaman ujian | Peserta | Soal, timer, nomor soal, ragu-ragu, kumpulkan | Ada |
| 8 | Hasil dan skor | Peserta, wali | Status penilaian, skor, tombol unduh PDF | Belum |
| 9 | Template PDF skor | Peserta | Identitas, kategori, rincian skor, logo | Belum |
| 10 | Dashboard monitoring | Stakeholder | Statistik, peserta live, audit log, atur harga dan paket | Ada |
| 11 | Panel admin | Admin, pembuat soal, korektor | Kategori, bank soal, koreksi esai, pembayaran | Belum |

## 6. Kondisi yang Harus Didesain

- Semua layar: memuat (loading), kosong, dan error.
- Token: salah, sudah dipakai, jadwal belum dibuka, jadwal sudah lewat.
- Pembayaran: menunggu, lunas, kedaluwarsa, gagal.
- Ujian: sisa waktu 5 menit terakhir, koneksi terputus lalu tersambung kembali (jawaban tetap tersimpan), konfirmasi sebelum mengumpulkan, waktu habis lalu terkumpul otomatis, sudah dikumpulkan.
- Jenis soal: pilihan ganda, pilihan ganda kompleks (pilih semua yang benar), dan esai.
- Hasil: menunggu penilaian esai, hasil belum dipublikasikan, hasil tersedia.

## 7. Aturan Desain

- Tombol dan area sentuh minimal 44 px. Teks soal minimal 20 px.
- Kontras teks minimal 4,5:1. Status tidak boleh dibedakan hanya lewat warna.
- Bahasa sederhana yang mudah dipahami anak SD.
- Halaman ujian tidak memakai layar penuh dan tidak memakai peringatan yang menakutkan. Pindah tab hanya dicatat; peserta diberi tahu di halaman persiapan.
- Token, jadwal, dan tautan grup WhatsApp hanya tampil setelah pembayaran lunas.
- Harga, diskon, dan tanggal yang belum pasti ditulis sebagai placeholder: `[HARGA]`, `[DISKON]`, `[TANGGAL]`.
- Jangan memakai karakter, gambar, atau font berhak cipta tanpa izin.

## 8. Yang Diserahkan

| Hasil | Format |
| --- | --- |
| Desain tiap layar di 3 ukuran | File Figma, satu halaman per alur |
| Komponen yang bisa dipakai ulang | Tombol, kartu lomba, chip status, input, tabel, timer, nomor soal, dipetakan ke komponen Bootstrap |
| Design tokens | Warna, tipografi, jarak, radius |
| Prototipe klik | Alur utama: daftar, pilih lomba, bayar, ujian, skor |
| Aset | Logo dan ikon dalam SVG atau PNG |
| Template PDF skor | A4, tata letak sederhana sesuai bagian 4 |
| Catatan serah terima | Keadaan hover, fokus, nonaktif, dan error tiap komponen |

Penamaan layer: `layar/komponen/keadaan`, misalnya `ujian/nomor-soal/dijawab`.

## 9. Prompt Siap Pakai

Tempel prompt ini ke alat desain AI atau berikan ke desainer sebagai ringkasan tugas.

```text
Peran: Kamu adalah UI/UX designer untuk website ujian lomba akademik
siswa SD bernama "Lumina Kids".

Tujuan: Rancang antarmuka web responsif (ponsel 360 px, tablet 768 px,
laptop 1280 px) untuk alur berikut: beranda profil lomba, daftar/login,
pilih lomba dan paket, pembayaran, dashboard peserta, persiapan ujian,
halaman ujian, dan skor PDF. Tambahkan dashboard monitoring untuk
stakeholder dan panel admin.

Pengguna: siswa SD kelas 1-6 (mengerjakan ujian), orang tua/wali
(mendaftar dan membayar), panitia, dan stakeholder.

Gaya: ramah anak, bersih, ceria tetapi tidak ramai. Sudut membulat
(12-20 px), font Nunito, ikon sederhana berkontur. Warna: navy #172A86,
biru #1E5EE0, kuning #F5C530, teks #14213D, teks sekunder #55607A,
latar #F4F7FF, garis #DCE3F2, sukses #17794F.

Batasan teknis:
- Dibangun dengan Bootstrap 5: grid 12 kolom (jarak 24 px), breakpoint
  576/768/992/1200 px, konten maksimal 1140 px. Gunakan komponen
  standar Bootstrap (navbar, card, button, badge, form, table, modal)
  yang diberi gaya sendiri.
- Template PDF skor: A4, tata letak sederhana berbasis tabel atau blok
  (tanpa flexbox/grid), logo sebagai gambar lokal.

Aturan wajib:
- Tombol dan area sentuh minimal 44 px; teks soal minimal 20 px.
- Kontras teks minimal 4,5:1; status tidak hanya dibedakan lewat warna.
- Halaman ujian tidak memakai layar penuh dan tidak memakai peringatan
  yang menakutkan. Pindah tab hanya dicatat; beri tahu di halaman
  persiapan.
- Token, jadwal, dan tautan grup WhatsApp hanya tampil setelah
  pembayaran lunas.
- Soal ada tiga jenis: pilihan ganda, pilihan ganda kompleks (pilih
  semua yang benar), dan esai.
- Jangan memakai karakter atau gambar berhak cipta.

Keluaran: desain tiap layar di 3 ukuran, komponen yang bisa dipakai
ulang, design tokens, dan prototipe klik untuk alur utama. Gunakan teks
contoh bahasa Indonesia dan placeholder [HARGA], [DISKON], [TANGGAL]
untuk data yang belum pasti.
```

## 10. Alur Kerja Berdua

Tim terdiri dari 2 orang, jadi serah terima dibuat ringan:

- Desain dibagikan lewat link Figma dengan akses komentar: [LINK FIGMA].
- Satu orang memegang desain ([Nama A]) dan satu orang menerjemahkannya ke Blade dan Bootstrap ([Nama B]). Boleh bertukar peran per fitur.
- Revisi dikumpulkan dalam satu daftar, maksimal [2] putaran per layar.
- Pertanyaan dan status tugas dicatat di GitHub Issues. Aturan lengkapnya ada di `docs/ALUR_KERJA.md`.