# Software Requirements Specification (SRS): Website Ujian Lomba Akademik

Versi 1.6 · 17 Desember 2026 ·

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Deskripsi Umum](#2-deskripsi-umum)
3. [Use Case](#3-use-case)
4. [Kebutuhan Fungsional](#4-kebutuhan-fungsional)
5. [Aturan Bisnis](#5-aturan-bisnis)
6. [Kebutuhan Non-Fungsional](#6-kebutuhan-non-fungsional)
7. [Antarmuka Sistem](#7-antarmuka-sistem)
8. [Kebutuhan Data](#8-kebutuhan-data)
9. [Kriteria Penerimaan](#9-kriteria-penerimaan)
10. [Struktur Folder Proyek](#10-struktur-folder-proyek)

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menjelaskan kebutuhan perangkat lunak untuk website ujian lomba akademik. Dokumen menjadi acuan bersama bagi stakeholder, pengembang, dan penguji.

### 1.2 Ruang Lingkup

Lomba ditujukan untuk siswa SD. Sistem mencakup pendaftaran peserta, pemilihan kategori lomba, pembayaran, pemberian token, grup WhatsApp dan jadwal, ujian online dengan pengawasan, penilaian, skor dalam PDF, serta monitoring untuk stakeholder. Kategori lomba meliputi IPAS, Matematika, Bahasa Inggris, dan kategori lain yang dapat ditambahkan.

Di luar lingkup versi 1.0: aplikasi mobile native, pengawasan lewat webcam atau AI, serta pengelolaan hadiah.

### 1.3 Definisi

| Istilah | Arti |
| --- | --- |
| Peserta | Siswa SD yang mendaftar dan mengikuti lomba |
| Kategori | Bidang yang dilombakan, misalnya Matematika |
| Paket | Gabungan beberapa kategori dengan harga diskon |
| Token | Kode unik untuk membuka ujian |
| Sesi ujian | Satu pengerjaan oleh satu peserta pada satu kategori |
| Audit log | Catatan aktivitas peserta selama ujian |
| PG | Pilihan ganda dengan satu jawaban benar |
| PG kompleks | Pilihan ganda dengan lebih dari satu jawaban benar |

## 2. Deskripsi Umum

### 2.1 Pengguna Sistem

| Aktor | Peran |
| --- | --- |
| Peserta | Mendaftar, membayar, mengerjakan ujian, mengunduh skor |
| Admin/Panitia | Mengelola kategori, jadwal, peserta, pembayaran, dan token |
| Pembuat soal dan korektor | Mengelola bank soal dan menilai esai |
| Stakeholder | Memantau dashboard dan laporan, serta mengatur harga, paket, dan diskon |

**Catatan penting:** Stakeholder dan Admin/Panitia bisa jadi orang yang sama. Karena itu, satu akun dapat memiliki kedua peran sekaligus dan mendapat gabungan hak akses keduanya.

### 2.2 Lingkungan Operasi

- Ujian dapat dikerjakan di semua perangkat: ponsel, tablet, laptop, dan PC.
- Browser yang didukung: Chrome, Edge, Firefox, dan Safari versi terbaru.
- Server web menggunakan HTTPS dan basis data relasional.

### 2.3 Batasan Teknis

- Website biasa tidak dapat memblokir tab atau aplikasi lain. Sistem hanya mendeteksi dan mencatatnya.
- Di ponsel, telepon masuk atau membuka notifikasi dapat ikut tercatat sebagai pelanggaran.
- Penggunaan perangkat kedua, misalnya ponsel lain, tidak dapat dideteksi.

### 2.4 Asumsi dan Ketergantungan

- Pembayaran memakai payment gateway, misalnya Midtrans.
- Grup WhatsApp untuk orang tua/wali dibuat oleh panitia; sistem hanya menampilkan tautan undangannya.
- Email dan nomor WhatsApp yang didaftarkan adalah milik orang tua/wali.
- Peserta memiliki koneksi internet yang cukup stabil.

## 3. Use Case

```mermaid
flowchart LR
    Peserta(["Peserta"])
    GW(["Payment Gateway"])
    PS(["Pembuat soal"])
    KR(["Korektor"])
    AD(["Admin / Panitia"])
    SH(["Stakeholder"])

    subgraph SYS["Website Ujian Lomba Akademik"]
        UC01("UC-01 Registrasi dan login")
        UC02("UC-02 Mendaftar lomba dan membayar")
        UC03("UC-03 Melihat token, grup WA, dan jadwal")
        UC04("UC-04 Mengerjakan ujian")
        UC05("UC-05 Mengunduh skor PDF")
        UC07("UC-07 Mengelola soal")
        UC08("UC-08 Menilai esai")
        UC06("UC-06 Mengelola kategori dan jadwal")
        UC09("UC-09 Memantau lomba")
        UC10("UC-10 Mengatur harga dan paket")
    end

    Peserta --- UC01 & UC02 & UC03 & UC04 & UC05
    UC02 --- GW
    UC07 --- PS
    UC08 --- KR
    UC06 --- AD
    UC09 --- AD
    UC09 --- SH
    UC10 --- SH
```

Payment Gateway adalah sistem luar yang terlibat saat peserta membayar (UC-02). Aktor Stakeholder dan Admin/Panitia bisa jadi orang yang sama.

| ID | Use case | Aktor |
| --- | --- | --- |
| UC-01 | Registrasi dan login | Peserta |
| UC-02 | Mendaftar lomba dan membayar | Peserta |
| UC-03 | Melihat token, grup WA, dan jadwal | Peserta |
| UC-04 | Mengerjakan ujian | Peserta |
| UC-05 | Mengunduh skor PDF | Peserta |
| UC-06 | Mengelola kategori dan jadwal | Admin |
| UC-07 | Mengelola soal | Pembuat soal |
| UC-08 | Menilai esai | Korektor |
| UC-09 | Memantau lomba | Stakeholder, Admin |
| UC-10 | Mengatur harga dan paket | Stakeholder |

### 3.1 UC-02: Mendaftar Lomba dan Membayar

**Prasyarat:** peserta sudah login dan pendaftaran masih dibuka.

1. Peserta memilih satu, beberapa, atau semua kategori.
2. Sistem menampilkan jadwal, harga per kategori, diskon paket, dan total bayar.
3. Sistem membuat invoice.
4. Peserta membayar lewat QRIS, virtual account, atau e-wallet.
5. Payment gateway mengirim notifikasi ke sistem.
6. Sistem mengubah status menjadi Lunas dan membuat token.
7. Peserta menerima token dan jadwal; orang tua/wali menerima tautan grup WA.

**Alternatif:** jika pembayaran gagal atau melewati batas waktu, invoice ditutup dan peserta dapat membuat invoice baru.

### 3.2 UC-04: Mengerjakan Ujian

**Prasyarat:** pembayaran lunas, token tersedia, dan jadwal sedang berlangsung.

1. Peserta membuka halaman persiapan dan melihat durasi, jumlah soal, serta aturan.
2. Peserta memasukkan token dan menekan tombol Mulai.
3. Sistem menampilkan soal dan menjalankan timer.
4. Peserta menjawab soal; jawaban tersimpan otomatis.
5. Peserta menekan Kumpulkan, atau sistem mengumpulkan otomatis saat waktu habis.

**Alternatif:**

- Peserta pindah tab atau aplikasi: kejadian dicatat di audit log, dan ujian tetap berjalan.
- Koneksi terputus: peserta dapat melanjutkan selama waktu masih ada. Timer tetap berjalan.

### 3.3 Flowchart Ujian

```mermaid
flowchart TD
    A(["Mulai"]) --> B["Buka halaman persiapan<br/>durasi, jumlah soal, aturan pencatatan"]
    B --> C["Masukkan token, tekan Mulai"]
    C --> D{"Token dan jadwal valid?"}
    D -- Tidak --> E["Tolak, beri pesan"]
    E --> C
    D -- Ya --> F["Soal tampil, timer server berjalan"]
    F --> G["Jawab soal, tersimpan otomatis"]
    G --> H{"Pindah tab/aplikasi?"}
    H -- Ya --> I["Catat di audit log"]
    I --> J
    H -- Tidak --> J
    J{"Kumpulkan/waktu habis?"}
    J -- Belum --> G
    J -- Ya --> K["PG dan PG kompleks dinilai otomatis"]
    K --> L["Korektor menilai esai"]
    L --> M["Panitia mempublikasikan hasil"]
    M --> N(["Unduh skor PDF"])
```

Pindah tab atau aplikasi tidak menghentikan ujian; kejadiannya hanya masuk audit log.

## 4. Kebutuhan Fungsional

Prioritas: **Wajib** (harus ada), **Penting** (sebaiknya ada), **Opsional** (jika waktu cukup).

### 4.1 Akun dan Pendaftaran

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-01 | Registrasi berisi nama, tanggal lahir, asal SD, kelas, serta data, email, nomor WA, dan persetujuan orang tua/wali | Wajib |
| FR-02 | Verifikasi email, login, logout, dan reset password | Wajib |
| FR-03 | Menampilkan kategori beserta kelas, biaya, jadwal, durasi, dan jumlah soal | Wajib |
| FR-04 | Peserta dapat memilih satu, beberapa, atau semua kategori | Wajib |
| FR-05 | Mencegah pendaftaran ganda pada kategori yang sama | Wajib |
| FR-06 | Memberi peringatan jika jadwal antarkategori bentrok | Penting |

### 4.2 Pembayaran

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-07 | Membuat invoice berisi kategori yang dipilih, harga asli, diskon, dan total bayar | Wajib |
| FR-08 | Menyediakan QRIS, virtual account, dan e-wallet | Wajib |
| FR-09 | Memperbarui status otomatis lewat webhook yang tanda tangannya diverifikasi | Wajib |
| FR-10 | Status pembayaran: Menunggu, Lunas, Kedaluwarsa, Gagal | Wajib |
| FR-11 | Invoice kedaluwarsa setelah batas waktu (usulan: 24 jam) | Penting |
| FR-12 | Admin dapat memeriksa transaksi bermasalah, dan tindakannya tercatat | Penting |
| FR-51 | Stakeholder mengatur harga per kategori, isi paket, dan besar diskon | Wajib |
| FR-52 | Menerapkan diskon otomatis saat syarat paket terpenuhi | Wajib |

### 4.3 Token, Grup WhatsApp, dan Jadwal

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-13 | Membuat token unik per peserta per kategori setelah pembayaran lunas | Wajib |
| FR-14 | Dashboard menampilkan token, jadwal, dan tautan grup WA orang tua/wali | Wajib |
| FR-15 | Mengirim informasi tersebut ke email orang tua/wali | Penting |
| FR-16 | Admin dapat membuat ulang token; token lama tidak berlaku | Penting |

### 4.4 Kategori dan Soal

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-17 | Admin dapat menambah, mengubah, dan menonaktifkan kategori tanpa mengubah kode | Wajib |
| FR-18 | Mengatur kelas, jadwal, durasi, jumlah soal, dan tautan grup per kategori | Wajib |
| FR-19 | Membuat soal PG, PG kompleks, dan esai, dengan gambar dan rumus matematika | Wajib |
| FR-20 | Mengatur kunci jawaban, poin, dan rubrik esai | Wajib |
| FR-21 | Mengacak urutan soal dan pilihan jawaban | Penting |
| FR-22 | Mengimpor soal dari Excel | Opsional |

### 4.5 Pelaksanaan Ujian

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-23 | Halaman persiapan menampilkan durasi, jumlah soal, tipe soal, dan aturan | Wajib |
| FR-24 | Token hanya berlaku untuk satu akun pada satu kategori, sesuai jadwalnya, dan tidak dapat membuka ujian kategori lain | Wajib |
| FR-25 | Hanya satu sesi aktif per peserta | Wajib |
| FR-26 | Waktu ujian dihitung di server | Wajib |
| FR-27 | Navigasi soal dengan penanda dijawab, belum dijawab, dan ragu-ragu | Penting |
| FR-28 | Menyimpan jawaban otomatis setiap kali berubah | Wajib |
| FR-29 | Peserta dapat melanjutkan sesi setelah koneksi terputus | Wajib |
| FR-30 | Konfirmasi sebelum mengumpulkan; otomatis terkumpul saat waktu habis | Wajib |

### 4.6 Pengawasan dan Audit Log

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-31 | Ujian tampil di halaman biasa tanpa mewajibkan layar penuh | Wajib |
| FR-32 | Mendeteksi pindah tab, minimize, dan pindah jendela atau aplikasi | Wajib |
| FR-33 | Mencatat peserta, kategori, jenis kejadian, waktu server, lama di luar halaman, IP, perangkat, dan browser | Wajib |
| FR-34 | Memberi tahu di halaman persiapan bahwa pindah tab atau aplikasi akan dicatat | Wajib |
| FR-35 | Pelanggaran hanya menjadi catatan: tanpa potongan skor, diskualifikasi, atau pengumpulan otomatis | Wajib |
| FR-36 | Membatasi klik kanan, salin, dan tempel pada halaman ujian | Opsional |
| FR-37 | Audit log tidak dapat diubah atau dihapus dari aplikasi | Wajib |

### 4.7 Penilaian dan Hasil

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-38 | Menilai PG dan PG kompleks secara otomatis | Wajib |
| FR-39 | Korektor menilai esai berdasarkan rubrik tanpa melihat nama peserta | Wajib |
| FR-40 | Hasil berstatus Menunggu penilaian sampai semua esai dinilai | Wajib |
| FR-41 | Panitia mempublikasikan hasil per kategori | Wajib |
| FR-42 | Peserta mengunduh PDF berisi identitas, kategori, tanggal, rincian skor, dan skor akhir | Wajib |
| FR-43 | Membuat peringkat per kategori dan kelas | Penting |
| FR-44 | PDF memiliki kode QR untuk verifikasi keaslian | Opsional |

### 4.8 Monitoring Stakeholder

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-45 | Ringkasan jumlah pendaftar, peserta lunas, dan total pembayaran per kategori | Wajib |
| FR-46 | Memantau peserta yang belum mulai, sedang mengerjakan, dan selesai, diperbarui maksimal tiap 10 detik | Wajib |
| FR-47 | Melihat jumlah pelanggaran dan audit log per peserta | Wajib |
| FR-48 | Melihat rekap nilai dan peringkat | Wajib |
| FR-49 | Mengekspor laporan ke PDF atau Excel | Penting |
| FR-50 | Satu akun dapat berperan sebagai stakeholder dan admin. Peran stakeholder sendiri hanya dapat mengubah harga, paket, dan diskon. | Wajib |

### 4.9 Halaman Publik

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-53 | Beranda profil lomba dengan navbar, pengenalan lomba, daftar kategori, cara mendaftar, dan kontak panitia, serta tombol Daftar dan Masuk | Wajib |

## 5. Aturan Bisnis

| ID | Aturan |
| --- | --- |
| BR-01 | Token, grup WA, dan jadwal pengerjaan hanya diberikan setelah pembayaran lunas |
| BR-02 | Total bayar adalah jumlah harga kategori yang dipilih, dikurangi diskon paket jika syaratnya terpenuhi |
| BR-03 | Setiap kategori hanya dapat dikerjakan satu kali |
| BR-04 | Ujian berakhir saat durasi habis atau jadwal ditutup, mana yang lebih dulu |
| BR-05 | PG kompleks mendapat poin penuh hanya jika pilihannya tepat semua; jika ada yang salah atau kurang, nilainya 0 (tanpa nilai sebagian) |
| BR-06 | Soal kosong atau salah bernilai 0, tanpa pengurangan nilai |
| BR-07 | Jika skor sama, peserta dengan waktu pengerjaan lebih singkat berada di peringkat atas |
| BR-08 | Pelanggaran hanya menjadi catatan dan tidak memengaruhi skor atau status peserta |
| BR-09 | Perubahan harga atau diskon tidak mengubah invoice yang sudah dibuat |
| BR-10 | Setiap token hanya terhubung ke satu pendaftaran, yaitu satu peserta pada satu kategori. Token tidak dapat membuka ujian kategori lain |
| BR-11 | Jumlah token seorang peserta sama dengan jumlah kategori yang diikutinya dan sudah lunas. Peserta yang mengikuti 2 lomba mendapat tepat 2 token |

## 6. Kebutuhan Non-Fungsional

| ID | Aspek | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Performa | Halaman terbuka kurang dari 3 detik pada koneksi normal |
| NFR-02 | Kapasitas | Mendukung target 1.000 peserta ujian bersamaan |
| NFR-03 | Ketersediaan | Minimal 99% selama periode lomba, tanpa pemeliharaan saat jadwal ujian |
| NFR-04 | Keandalan | Jawaban yang sudah tersimpan tidak hilang saat halaman dimuat ulang |
| NFR-05 | Keamanan | HTTPS, password di-hash, hak akses per peran, perlindungan SQL injection, XSS, dan CSRF |
| NFR-06 | Keamanan soal | Kunci jawaban tidak pernah dikirim ke browser peserta |
| NFR-07 | Privasi | Mengikuti UU Pelindungan Data Pribadi, termasuk persetujuan orang tua/wali untuk setiap peserta |
| NFR-08 | Backup | Backup harian serta sebelum dan sesudah jadwal ujian |
| NFR-09 | Kemudahan pakai | Berbahasa Indonesia, responsif dari ponsel sampai PC, dengan teks dan tombol besar untuk anak SD |

## 7. Antarmuka Sistem

**Halaman utama:**

- Publik: beranda, daftar, login.
- Peserta: pilih lomba, pembayaran, dashboard, persiapan ujian, ujian, hasil.
- Admin dan korektor: kategori, soal, peserta, pembayaran, koreksi esai, publikasi hasil.
- Stakeholder: dashboard monitoring, laporan, serta pengaturan harga dan paket.

**Layanan eksternal:** payment gateway, layanan email, dan tautan undangan grup WhatsApp.

## 8. Kebutuhan Data

```mermaid
erDiagram
    pengguna ||--o| peserta : "memiliki profil"
    pengguna ||--|{ pengguna_peran : "memiliki"
    peserta ||--o{ invoice : "membuat"
    peserta ||--o{ pendaftaran : "mengikuti"
    paket |o--o{ invoice : "diterapkan pada"
    paket ||--|{ paket_kategori : "berisi"
    kategori ||--o{ paket_kategori : "masuk dalam"
    invoice ||--|{ pendaftaran : "memuat"
    kategori ||--o{ pendaftaran : "dipilih pada"
    kategori ||--o{ soal : "memiliki"
    soal ||--o{ opsi : "memiliki"
    pendaftaran ||--o| sesi_ujian : "dikerjakan dalam"
    sesi_ujian ||--o{ jawaban : "berisi"
    soal ||--o{ jawaban : "dijawab pada"
    sesi_ujian ||--o{ audit_log : "mencatat"
```

Setiap pendaftaran paling banyak memiliki satu sesi ujian.

| Entitas | Atribut utama |
| --- | --- |
| pengguna | id, nama, email, password_hash |
| peserta | id, pengguna_id, tanggal_lahir, sekolah, kelas, no_wa, nama_wali, persetujuan_wali |
| kategori | id, nama, kelas, biaya, mulai, selesai, durasi, link_grup |
| paket | id, nama, diskon |
| paket_kategori | paket_id, kategori_id |
| invoice | id, peserta_id, paket_id, subtotal, diskon, total, status, metode, waktu_bayar |
| pendaftaran | id, invoice_id, peserta_id, kategori_id, token |
| soal | id, kategori_id, tipe, isi, poin, rubrik |
| opsi | id, soal_id, isi, benar |
| sesi_ujian | id, pendaftaran_id, mulai, selesai, status |
| jawaban | id, sesi_id, soal_id, isi, skor |
| audit_log | id, sesi_id, kejadian, waktu, durasi, ip, perangkat, browser |
| pengguna_peran | pengguna_id, peran |

**Aturan token dan keunikan data:**

- Satu baris `pendaftaran` mewakili satu peserta pada satu kategori. Token disimpan di baris itu, sehingga satu pendaftaran hanya punya satu token.
- Peserta yang mengikuti 2 lomba memiliki tepat 2 pendaftaran dan 2 token. Tidak ada token lain yang dapat dibuat.
- Pasangan `peserta_id` dan `kategori_id` di tabel `pendaftaran` harus unik. Karena itu `peserta_id` tetap disimpan di `pendaftaran`, walau juga ada di `invoice`.
- `token` harus unik di seluruh sistem dan baru terisi setelah invoice berstatus Lunas.
- `pendaftaran_id` di `sesi_ujian` harus unik, sehingga satu pendaftaran hanya punya satu sesi ujian.
- Saat peserta memasukkan token, sistem mencari pendaftarannya, lalu memeriksa bahwa pendaftaran itu milik akun yang login, jadwalnya sedang berlangsung, dan invoice-nya Lunas.
- Soal yang dimuat hanya soal dari `kategori_id` pada pendaftaran itu, sehingga token tidak dapat membuka ujian kategori lain.
- Jika invoice Kedaluwarsa atau Gagal, pendaftaran yang terhubung dengan invoice itu dibatalkan agar peserta dapat mendaftar lagi.

## 9. Kriteria Penerimaan

1. Peserta yang belum lunas tidak dapat melihat token, grup WA, dan jadwal pengerjaan.
2. Setelah pembayaran berhasil, status dan token muncul dalam waktu maksimal 1 menit.
3. Peserta dapat mendaftar satu atau semua kategori.
4. Diskon paket diterapkan otomatis dan tercantum di invoice.
5. Pindah tab atau aplikasi tercatat di audit log tanpa menghentikan ujian atau mengubah skor.
6. Memuat ulang halaman tidak menghapus jawaban atau mengulang waktu.
7. Ujian dapat diselesaikan di ponsel Android, iPhone, tablet, laptop, dan PC.
8. Uji beban 1.000 peserta bersamaan berjalan tanpa jawaban yang hilang.
9. PDF skor dapat diunduh setelah hasil dipublikasikan.
10. Akun yang hanya berperan stakeholder dapat mengubah harga, paket, dan diskon, tetapi tidak data lain. Akun dengan dua peran mendapat hak keduanya.
11. Peserta yang mengikuti 2 lomba mendapat tepat 2 token, dan setiap token hanya dapat membuka ujian kategorinya sendiri.
12. Beranda profil lomba dapat dibuka tanpa login dan menampilkan pengenalan, kategori, cara mendaftar, dan kontak panitia.

## 10. Struktur Folder Proyek

Proyek memakai Laravel 13 dengan Blade dan Bootstrap 5. Controller dan view dikelompokkan per peran, dan logika bisnis ditaruh di folder `Services`.

```text
lumina-kids/
├── .github/
│   ├── pull_request_template.md
│   └── ISSUE_TEMPLATE/
│       ├── fitur.md
│       └── bug.md
├── docs/
│   ├── SRS.md
│   ├── PROMPT_DESAINER.md
│   ├── ALUR_KERJA.md
│   └── desain/
│       ├── README.md                  ← link Figma dan link mockup
│       └── aset/                      ← logo asli dan hasil ekspor desain
├── app/
│   ├── Enums/                         ← Peran, StatusPembayaran, TipeSoal
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Publik/                ← BerandaController
│   │   │   ├── Auth/                  ← registrasi, login
│   │   │   ├── Peserta/               ← PendaftaranController, PembayaranController,
│   │   │   │                            DashboardController, SkorController
│   │   │   ├── Ujian/                 ← PersiapanController, UjianController, AuditLogController
│   │   │   ├── Admin/                 ← KategoriController, SoalController,
│   │   │   │                            PembayaranController, KoreksiController, HasilController
│   │   │   ├── Monitoring/            ← DashboardController, HargaPaketController
│   │   │   └── Webhook/               ← MidtransController
│   │   ├── Middleware/                ← CekPeran, CekSesiUjian
│   │   └── Requests/                  ← Form Request, satu subfolder per area
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   └── Services/
│       ├── Pembayaran/                ← MidtransService, HargaService
│       ├── Ujian/                     ← TokenService, SesiUjianService, PenilaianService
│       └── Pdf/                       ← SkorPdfService
├── bootstrap/                         ← bawaan Laravel, jangan diubah
├── config/                            ← bawaan Laravel
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/                       ← hanya data contoh, bukan data peserta asli
├── public/
│   ├── css/
│   │   └── app.css                    ← warna dan gaya Lumina Kids di atas Bootstrap
│   ├── js/
│   │   ├── ujian.js                   ← timer, simpan otomatis, deteksi pindah tab
│   │   └── pembayaran.js              ← pemanggilan Midtrans Snap
│   └── images/
│       └── logo-lumina-kids.png
├── resources/
│   └── views/
│       ├── layouts/                   ← app, ujian, admin, pdf
│       ├── components/                ← kartu-lomba, chip-status, nomor-soal, timer
│       ├── partials/                  ← navbar, footer, pesan-notifikasi
│       ├── publik/                    ← beranda
│       ├── auth/
│       ├── peserta/                   ← pilih-lomba, pembayaran, dashboard, hasil
│       ├── ujian/                     ← persiapan, soal
│       ├── admin/                     ← kategori, soal, pembayaran, koreksi
│       ├── monitoring/                ← dashboard, harga-paket
│       └── pdf/                       ← skor.blade.php (template DomPDF)
├── routes/
│   ├── web.php
│   └── console.php
├── storage/                           ← bawaan Laravel
├── tests/
│   ├── Feature/                       ← tes alur: daftar, bayar, ujian, skor
│   └── Unit/                          ← tes hitungan harga, penilaian PG kompleks
├── .editorconfig
├── .env.example
├── .gitattributes
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── phpunit.xml
└── README.md
```

### 10.1 Letak Fitur

| Fitur | Controller | Service | View |
| --- | --- | --- | --- |
| Beranda profil lomba (FR-53) | `Publik/BerandaController` | tidak ada | `publik/beranda` |
| Registrasi dan login (UC-01) | `Auth/` | tidak ada | `auth/` |
| Pilih lomba dan bayar (UC-02) | `Peserta/PendaftaranController`, `Peserta/PembayaranController` | `HargaService`, `MidtransService` | `peserta/pilih-lomba`, `peserta/pembayaran` |
| Notifikasi Midtrans | `Webhook/MidtransController` | `MidtransService` | tidak ada |
| Token, jadwal, grup WA (UC-03) | `Peserta/DashboardController` | `TokenService` | `peserta/dashboard` |
| Ujian (UC-04) | `Ujian/` | `SesiUjianService` | `ujian/` |
| Skor PDF (UC-05) | `Peserta/SkorController` | `SkorPdfService` | `pdf/skor` |
| Kategori dan jadwal (UC-06) | `Admin/KategoriController` | tidak ada | `admin/kategori` |
| Soal (UC-07) | `Admin/SoalController` | tidak ada | `admin/soal` |
| Koreksi esai (UC-08) | `Admin/KoreksiController` | `PenilaianService` | `admin/koreksi` |
| Monitoring (UC-09) | `Monitoring/DashboardController` | tidak ada | `monitoring/` |
| Harga dan paket (UC-10) | `Monitoring/HargaPaketController` | `HargaService` | `monitoring/harga-paket` |

### 10.2 Aturan Struktur

- **Controller tipis.** Hitungan harga, pembuatan token, penilaian, dan pemanggilan Midtrans ditaruh di `Services`, supaya mudah dites dan dipakai ulang.
- **Satu folder per peran** di `Controllers` dan `views`, jadi folder `peserta`, `admin`, dan `monitoring` tidak tercampur.
- **`Enums`** berisi daftar pilihan tetap (peran, status pembayaran, tipe soal) dalam satu kelas PHP, supaya tidak ada salah ketik teks seperti `lunas` atau `Lunas` di banyak tempat.
- **CSS dan JS langsung di folder `public`** karena proyek tidak memakai Node.js. Bootstrap tetap dari CDN, dan hanya gaya sendiri yang ada di `app.css`.
- **Penamaan:** kelas memakai PascalCase sesuai nama file, sedangkan folder dan file view memakai huruf kecil dengan tanda hubung.
- **Nama tabel:** tabel di bagian 8 memakai bahasa Indonesia tunggal. Laravel secara bawaan mencari nama jamak bahasa Inggris, jadi setiap model perlu mendeklarasikan nama tabelnya. Tabel `pengguna` memakai `users` dan model `User` bawaan Laravel.