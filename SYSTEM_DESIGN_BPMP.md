# System Design — Web Pengelolaan Berkas BPMP

> **Versi:** 1.3.0 · **Diperbarui:** Desember 2026  
> **Stack:** Laravel 11 · PHP 8.3 · Blade · Tailwind CSS v4 · MySQL

---

## Daftar Isi

1. [Gambaran Sistem](#1-gambaran-sistem)
2. [System Architecture](#2-system-architecture)
3. [Folder Structure](#3-folder-structure)
4. [Database Schema](#4-database-schema)
5. [Application Modules](#5-application-modules)
6. [Page Design](#6-page-design)
7. [Design System](#7-design-system)
8. [Security](#8-security)
9. [Alur Bisnis Utama](#9-alur-bisnis-utama)

---

## 1. Gambaran Sistem

**BPMP Arsip & Laporan** adalah sistem pengelolaan berkas **khusus internal** berbasis web untuk Balai Penjaminan Mutu Pendidikan (BPMP). Sistem ini menggantikan penggunaan Google Drive yang tidak terstruktur dengan platform terpusat yang memiliki dua fungsi inti:

### Fungsi Inti

| # | Modul | Deskripsi |
|---|-------|-----------|
| 1 | **Manajemen Arsip** | Penyimpanan, pencarian cepat, dan pengelolaan berkas dengan kode arsip serta penamaan file standar yang otomatis dihasilkan oleh sistem |
| 2 | **Panduan Pra-Kegiatan** | Menu awal sebelum kegiatan dimulai: pembuat mengunggah dokumen **Panduan Kegiatan**, lalu diverifikasi oleh **Kasubag** sebelum kegiatan dilaksanakan dan otomatis masuk ke lampiran laporan akhir |
| 3 | **Pembuatan Laporan & Lampiran Terstandar** | Formulir isian laporan terstruktur dengan **Lembar Pengesahan** di awal dokumen dan PDF otomatis yang seragam (margin, spasi, tipografi terkunci), dilengkapi lampiran otomatis (Panduan terverifikasi Kasubag, Rapat Rutin, Rapat Tidak Rutin, Monev, **Link Biodata Peserta Eksternal**, serta **Upload Dokumen Pendukung Lampiran** seperti SPD/SPT) |

### Kebijakan Akses

- **Akses Tertutup (Internal Only):** Tidak ada halaman berkas, arsip, atau laporan yang bersifat publik. Seluruh pengguna wajib login untuk mengakses sistem.
- **Pengecualian Terbatas — Form Biodata Peserta Eksternal:** Peserta kegiatan/rapat dari luar sistem dapat mengisi biodata melalui **link khusus bertoken** (`/isi-biodata/{token}`) yang dibuat dan dikontrol (buka/tutup/kedaluwarsa) oleh pembuat laporan. Link ini bersifat *write-only* (peserta tidak dapat melihat berkas maupun data peserta lain), dan setiap data yang masuk **wajib diverifikasi oleh pembuat laporan** sebelum masuk ke lampiran resmi.
- **Akun Dikelola Admin:** Tidak ada registrasi mandiri. Admin mendaftarkan setiap pegawai dengan **email wajib** yang digunakan untuk autentikasi, pemulihan kata sandi, dan pengiriman notifikasi email otomatis.

### Alur Pra-Kegiatan & Persetujuan Laporan

**Tahap Pra-Kegiatan (Sebelum Kegiatan Dimulai):**
```
Pembuat Upload Panduan → Verifikasi Kasubag (Setuju / Revisi / Tolak) → Panduan Siap & Terikat ke Kegiatan
```

**Tahap Pasca-Kegiatan (Laporan 4 Tahap):**
```
Pembuat Isi Laporan (Panduan Terverifikasi Otomatis Masuk Lampiran) → SPI (Checklist Instrumen) → Kasubag → Kepala BPMP → Laporan Final (Arsip Resmi)
```

- Dokumen **Panduan Kegiatan** yang sudah disetujui Kasubag otomatis muncul pada bagian lampiran laporan ketika pembuat menautkan kegiatan atau membuat laporan dari panduan tersebut (tanpa perlu upload ulang).
- Pada tahap 1 review laporan (**SPI**), pemeriksa wajib mengisi **checklist instrumen kelengkapan** sebelum memilih keputusan review.
- Setiap tahap verifikasi/review memiliki aksi: **Setujui**, **Minta Revisi** (wajib catatan), atau **Tolak** (wajib catatan). Seluruh perubahan status memicu **notifikasi in-app dan email** kepada pihak terkait.

### Jenis Pengguna (Internal Roles)

| Role | Deskripsi & Hak Akses |
|------|-----------------------|
| `pembuat` | Pegawai/staf yang mengunggah **Panduan Kegiatan** sebelum kegiatan dimulai, membuat laporan terstandar setelah kegiatan selesai, mengelola link biodata peserta & memverifikasi isiannya, mengunggah dokumen lampiran pendukung (SPD/SPT), mengunduh PDF hasil sistem, serta mengunggah dan mencari berkas arsip umum |
| `spi` | Satuan Pengawas Internal — memeriksa kelengkapan laporan menggunakan **checklist instrumen** & menyetujui laporan tahap 1 sebelum diteruskan ke Kasubag |
| `kasubag` | Kepala Subbagian — memverifikasi **Panduan Kegiatan** pada tahap pra-kegiatan serta mereview & menyetujui laporan tahap 2 sebelum diteruskan ke Kepala BPMP |
| `kepala_bpmp` | Kepala BPMP — persetujuan akhir (tahap 3); pengesahan otomatis mengisi **Lembar Pengesahan** dan memasukkan laporan ke Arsip Resmi |
| `admin` | Mengelola seluruh sistem: manajemen pengguna (termasuk email wajib), kategori, master instrumen review SPI, seluruh arsip, monitoring laporan, konfigurasi sistem, dan audit log |

---

## 2. System Architecture

### 2.1 Arsitektur Umum

Aplikasi menggunakan arsitektur **Monolith Server-Side Rendering (Laravel MVC + Service Layer)** dengan Blade sebagai template engine dan Tailwind CSS untuk styling. Tidak menggunakan arsitektur SPA + REST API terpisah karena seluruh interaksi antarmuka dapat dilayani secara langsung, aman, dan cepat melalui routing web Laravel.

```
Browser (Internal User / Admin / Peserta Eksternal via Token Link)
  │
  │  HTTP Request (GET / POST / PUT / DELETE)
  ▼
┌────────────────────────────────────────────────────────────────┐
│                          Laravel App                           │
│                                                                │
│  ┌────────────┐    ┌───────────────┐    ┌───────────────────┐  │
│  │   Routes   │───▶│  Middleware   │───▶│    Controller     │  │
│  │  web.php   │    │Auth/Role/Token│    │  (Thin + Request) │  │
│  └────────────┘    └───────────────┘    └─────────┬─────────┘  │
│                                                   │            │
│                              ┌────────────────────┤            │
│                              ▼                    ▼            │
│                       ┌─────────────┐      ┌─────────────┐     │
│                       │   Service   │      │    Model    │     │
│                       │    Layer    │      │  (Eloquent) │     │
│                       └──────┬──────┘      └──────┬──────┘     │
│                              │                    │            │
│             ┌────────────────┼──────────┐         │            │
│             ▼                ▼          ▼         ▼            │
│      ┌────────────┐   ┌───────────┐  ┌──────────────────┐      │
│      │   DomPDF   │   │ Mail/Queue│  │  Database MySQL  │      │
│      │ (PDF Gen)  │   │  (SMTP)   │  │   & Storage      │      │
│      └────────────┘   └───────────┘  └──────────────────┘      │
│                                                                │
│  Controller ──▶ Blade View (resources/views)                   │
│                   │                                            │
│                   ▼                                            │
│              HTML Response ◀── Tailwind CSS + Alpine.js        │
└────────────────────────────────────────────────────────────────┘
```

### 2.2 Layer Responsibilities

- **Routes (`routes/web.php`):**  
  Dibagi menjadi empat grup tegas:
  1. `guest` (Auth only) — `/login`, `/forgot-password`, `/reset-password`. Akses ke `/` langsung diarahkan ke `/dashboard` (jika sudah login) atau `/login` (jika belum).
  2. `biodata_eksternal` (Tokenized & Throttled) — `/isi-biodata/{token}` untuk pengisian biodata peserta luar tanpa login, dengan validasi token aktif, belum kedaluwarsa, dan `throttle`.
  3. `auth` — seluruh fitur internal (`/dashboard`, `/arsip/*`, `/panduan/*`, `/laporan/*`, `/persetujuan/*`, `/notifikasi/*`, `/profil`).
  4. `auth` + `role:admin` — area administrasi (`/admin/*`).

- **Middleware:**  
  - `auth` — memblokir seluruh akses tanpa login ke halaman berkas/laporan.  
  - `active_user` — memastikan akun belum dinonaktifkan oleh admin.  
  - `role:...` — membatasi akses route sesuai role pengguna.  
  - `valid_biodata_token` — memastikan link biodata aktif, token valid, dan laporan masih terbuka untuk pengisian.  
  - `throttle` — rate limiting untuk login, reset password, dan form biodata eksternal.

- **Form Request (`app/Http/Requests/`):**  
  Validasi input, tipe file dokumen lampiran (SPD/SPT), checklist instrumen SPI, dan data biodata peserta dipisahkan dari Controller.

- **Controller (`app/Http/Controllers/`):**  
  Tipis (*thin controller*). Bertugas menerima request tervalidasi, memanggil Service yang relevan, dan mengembalikan Blade view atau redirect response.

- **Service Layer (`app/Services/`):**  
  Menampung seluruh logika bisnis: penomoran berkas otomatis, pengajuan & verifikasi panduan pra-kegiatan oleh Kasubag, generate PDF (termasuk Lembar Pengesahan di awal laporan), pengelolaan token & verifikasi biodata peserta, integrasi otomatis panduan ke lampiran laporan, pengelolaan upload lampiran pendukung, checklist instrumen SPI, state machine persetujuan 4 tahap, serta pengiriman notifikasi in-app dan email.

- **Model (`app/Models/`):**  
  Eloquent ORM untuk representasi tabel, relasi, scope pencarian, dan casting tipe data.

- **Blade Views (`resources/views/`):**  
  Murni presentasi UI dengan komponen reusable (`x-ui.*`, `x-form.*`) dan template khusus PDF (`views/pdf/*`).

### 2.3 Alur Request Tipikal

```
User klik "Buat Laporan"
  → GET /laporan/create
  → Middleware [auth, active_user]
  → LaporanController@create
  → return view('laporan.create', [...])

User submit form laporan
  → POST /laporan
  → StoreLaporanRequest (validasi field standar & panduan_id terverifikasi bila dipilih)
  → LaporanController@store
  → LaporanService->create($validated)
      → NamaBerkasService->generateKodeLaporan()
      → Tautkan panduan_id (Panduan terverifikasi Kasubag otomatis masuk sebagai lampiran)
      → Generate biodata_token unik untuk link peserta eksternal
      → Laporan::create(...)
  → redirect()->route('laporan.lampiran.rapat-rutin', $laporan)
```

### 2.4 PDF Generation Flow (Dengan Lembar Pengesahan Awal)

```
User klik "Preview PDF" atau "Unduh PDF"
  → GET /laporan/{id}/pdf
  → LaporanPolicy@view
  → LaporanController@downloadPdf
  → PdfGeneratorService->generate($laporan)
      → Ambil data Laporan, data Pembuat, Persetujuan 4 tahap (SPI, Kasubag, Kepala),
        Panduan Kegiatan terverifikasi Kasubag, Lampiran Rapat, Lampiran Monev, dan Biodata Peserta terverifikasi
      → Load Blade:
          1. views/pdf/lembar-pengesahan.blade.php  (Halaman awal wajib)
          2. views/pdf/laporan.blade.php            (Isi laporan terstandar)
          3. views/pdf/lampiran.blade.php           (Daftar Panduan Terverifikasi, Rapat, Monev, Tabel Biodata)
      → Render DomPDF dengan CSS terkunci (A4, margin, font, line-height)
      → (Opsional saat final) Gabungkan/sertakan lampiran PDF Panduan & dokumen pendukung (SPD/SPT)
  → Stream / Download response (application/pdf)
```

---

## 3. Folder Structure

```
bpmp-arsip/
│
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       └── CleanTempFiles.php
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── UserController.php
│   │   │   │   ├── KategoriController.php
│   │   │   │   ├── InstrumenReviewController.php  # Kelola master checklist SPI
│   │   │   │   ├── ArsipAdminController.php
│   │   │   │   ├── LaporanAdminController.php
│   │   │   │   ├── KonfigurasiController.php
│   │   │   │   └── AuditLogController.php
│   │   │   │
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   └── PasswordResetController.php
│   │   │   │
│   │   │   ├── Arsip/
│   │   │   │   ├── ArsipController.php
│   │   │   │   └── UnduhController.php
│   │   │   │
│   │   │   ├── Panduan/
│   │   │   │   ├── PanduanController.php          # Upload & kelola panduan pra-kegiatan
│   │   │   │   └── VerifikasiPanduanController.php # Verifikasi panduan oleh Kasubag
│   │   │   │
│   │   │   ├── Laporan/
│   │   │   │   ├── LaporanController.php
│   │   │   │   ├── LampiranController.php
│   │   │   │   ├── LampiranBiodataController.php  # Kelola link & verifikasi biodata
│   │   │   │   ├── LampiranDokumenController.php  # Upload & kelola SPD, SPT, dll.
│   │   │   │   └── PersetujuanController.php
│   │   │   │
│   │   │   ├── Eksternal/
│   │   │   │   └── BiodataEksternalController.php # Form luar via link bertoken
│   │   │   │
│   │   │   ├── DashboardController.php
│   │   │   ├── NotifikasiController.php
│   │   │   └── ProfilController.php
│   │   │
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php
│   │   │   ├── EnsureUserIsActive.php
│   │   │   ├── ValidateBiodataToken.php
│   │   │   └── LogActivity.php
│   │   │
│   │   └── Requests/
│   │       ├── Arsip/
│   │       │   ├── StoreArsipRequest.php
│   │       │   └── UpdateArsipRequest.php
│   │       ├── Panduan/
│   │       │   ├── StorePanduanRequest.php
│   │       │   └── VerifyPanduanRequest.php       # Validasi aksi verifikasi Kasubag
│   │       ├── Laporan/
│   │       │   ├── StoreLaporanRequest.php
│   │       │   ├── UpdateLaporanRequest.php
│   │       │   ├── StoreLampiranRapatRequest.php
│   │       │   ├── StoreLampiranMonevRequest.php
│   │       │   ├── StoreLampiranDokumenRequest.php  # Validasi SPD/SPT/lampiran upload
│   │       │   └── StoreBiodataEksternalRequest.php # Validasi form peserta luar
│   │       ├── Persetujuan/
│   │       │   └── ProcessPersetujuanRequest.php    # Validasi aksi + checklist SPI
│   │       └── Admin/
│   │           ├── StoreUserRequest.php             # Email wajib & unik
│   │           ├── UpdateUserRequest.php
│   │           ├── StoreKategoriRequest.php
│   │           └── StoreInstrumenRequest.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Arsip.php
│   │   ├── Kategori.php
│   │   ├── Panduan.php                              # Panduan pra-kegiatan + status Kasubag
│   │   ├── Laporan.php
│   │   ├── LampiranRapat.php
│   │   ├── LampiranMonev.php
│   │   ├── LampiranBiodata.php                      # Data biodata peserta dari link luar
│   │   ├── LampiranDokumen.php                      # Dokumen upload pendukung (SPD, SPT, dll.)
│   │   ├── InstrumenReview.php                      # Master checklist instrumen SPI
│   │   ├── Persetujuan.php
│   │   ├── PersetujuanInstrumen.php                 # Hasil centang SPI per laporan
│   │   ├── AuditLog.php
│   │   └── Konfigurasi.php
│   │
│   ├── Services/
│   │   ├── ArsipService.php          # Upload arsip, penamaan standar, pencarian
│   │   ├── PanduanService.php        # Upload panduan, verifikasi Kasubag, tautan ke laporan
│   │   ├── LaporanService.php        # CRUD & autosave laporan terstandar
│   │   ├── LampiranService.php       # Pengelolaan lampiran rapat, monev, dokumen upload
│   │   ├── BiodataLinkService.php    # Generate/toggle token link & verifikasi biodata luar
│   │   ├── ApprovalService.php       # Alur 4 tahap + checklist instrumen SPI + arsip otomatis
│   │   ├── PdfGeneratorService.php   # Generate Lembar Pengesahan + Laporan + Lampiran PDF
│   │   ├── NamaBerkasService.php     # Generate kode & nama file standar
│   │   └── NotifikasiService.php     # Dispatch notifikasi in-app & email
│   │
│   ├── Notifications/
│   │   ├── AkunBaruDibuat.php            # Kirim kredensial awal ke email wajib user
│   │   ├── PanduanMenungguVerifikasi.php # In-app + Email ke Kasubag saat panduan diunggah
│   │   ├── PanduanDiverifikasi.php       # In-app + Email ke pembuat (setuju / revisi / tolak)
│   │   ├── LaporanMenungguReview.php     # In-app + Email ke SPI / Kasubag / Kepala
│   │   ├── LaporanDisetujui.php          # In-app + Email ke pembuat
│   │   ├── LaporanDitolak.php            # In-app + Email ke pembuat (dengan catatan)
│   │   └── LaporanDirevisi.php           # In-app + Email ke pembuat (dengan catatan + instrumen)
│   │
│   ├── Policies/
│   │   ├── ArsipPolicy.php
│   │   ├── PanduanPolicy.php
│   │   ├── LaporanPolicy.php
│   │   └── UserPolicy.php
│   │
│   └── Providers/
│       └── AppServiceProvider.php
│
├── config/
│   ├── bpmp.php                      # Standar layout PDF, format kode berkas, dll.
│   ├── filesystems.php
│   └── mail.php
│
├── database/
│   ├── migrations/
│   │   ├── 2026_01_01_create_users_table.php
│   │   ├── 2026_01_02_create_kategoris_table.php
│   │   ├── 2026_01_03_create_arsips_table.php
│   │   ├── 2026_01_04_create_panduans_table.php
│   │   ├── 2026_01_05_create_laporans_table.php
│   │   ├── 2026_01_06_create_lampiran_rapats_table.php
│   │   ├── 2026_01_07_create_lampiran_monevs_table.php
│   │   ├── 2026_01_08_create_lampiran_biodatas_table.php
│   │   ├── 2026_01_09_create_lampiran_dokumens_table.php
│   │   ├── 2026_01_10_create_instrumen_reviews_table.php
│   │   ├── 2026_01_11_create_persetujuans_table.php
│   │   ├── 2026_01_12_create_persetujuan_instrumens_table.php
│   │   ├── 2026_01_13_create_notifications_table.php
│   │   ├── 2026_01_14_create_audit_logs_table.php
│   │   └── 2026_01_15_create_konfigurations_table.php
│   │
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── AdminUserSeeder.php
│       ├── KategoriSeeder.php
│       ├── InstrumenReviewSeeder.php # Dummy awal butir checklist kelengkapan SPI
│       └── KonfigurasiSeeder.php
│
├── resources/
│   ├── css/
│   │   └── app.css                   # Tailwind CSS v4 + CSS design tokens
│   │
│   ├── js/
│   │   └── app.js                    # Alpine.js & helper autosave / copy link
│   │
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php         # Layout utama pengguna internal
│       │   ├── admin.blade.php       # Layout panel admin
│       │   ├── guest.blade.php       # Layout halaman login, reset password & form biodata luar
│       │   └── pdf.blade.php         # Layout khusus cetak PDF (A4, margin terkunci)
│       │
│       ├── components/
│       │   ├── ui/
│       │   │   ├── button.blade.php
│       │   │   ├── badge.blade.php
│       │   │   ├── alert.blade.php
│       │   │   ├── modal.blade.php
│       │   │   ├── dropdown.blade.php
│       │   │   ├── pagination.blade.php
│       │   │   └── empty-state.blade.php
│       │   │
│       │   ├── form/
│       │   │   ├── input.blade.php
│       │   │   ├── textarea.blade.php
│       │   │   ├── select.blade.php
│       │   │   ├── file-upload.blade.php
│       │   │   └── error.blade.php
│       │   │
│       │   ├── arsip/
│       │   │   ├── row.blade.php
│       │   │   └── filter-bar.blade.php
│       │   │
│       │   └── laporan/
│       │       ├── status-badge.blade.php
│       │       ├── approval-timeline.blade.php
│       │       └── checklist-summary.blade.php
│       │
│       ├── auth/
│       │   ├── login.blade.php
│       │   ├── forgot-password.blade.php
│       │   └── reset-password.blade.php
│       │
│       ├── eksternal/
│       │   ├── biodata-form.blade.php     # Form pengisian biodata peserta via link token
│       │   ├── biodata-sukses.blade.php   # Halaman konfirmasi setelah submit
│       │   └── biodata-tutup.blade.php    # Halaman info bila link ditutup/kedaluwarsa
│       │
│       ├── dashboard/
│       │   └── index.blade.php
│       │
│       ├── arsip/
│       │   ├── index.blade.php       # Daftar & pencarian arsip
│       │   ├── show.blade.php        # Detail & preview berkas
│       │   └── create.blade.php      # Upload berkas arsip baru
│       │
│       ├── panduan/
│       │   ├── index.blade.php       # Daftar panduan pra-kegiatan & status verifikasi
│       │   ├── create.blade.php      # Upload panduan baru sebelum kegiatan
│       │   ├── show.blade.php        # Detail panduan, preview & tombol "Buat Laporan"
│       │   └── verifikasi.blade.php  # Antrian & form verifikasi panduan (Kasubag)
│       │
│       ├── laporan/
│       │   ├── index.blade.php       # Daftar laporan milik pengguna
│       │   ├── create.blade.php      # Form buat laporan terstandar
│       │   ├── edit.blade.php        # Edit laporan (draft / revisi)
│       │   ├── show.blade.php        # Detail laporan, timeline, checklist & unduh PDF
│       │   └── lampiran/
│       │       ├── rapat-rutin.blade.php
│       │       ├── rapat-tidak-rutin.blade.php
│       │       ├── monev.blade.php
│       │       ├── biodata.blade.php      # Kelola link luar & verifikasi biodata peserta
│       │       └── dokumen.blade.php      # Upload dokumen pendukung (SPD, SPT, dll.)
│       │
│       ├── persetujuan/
│       │   ├── index.blade.php       # Antrian review SPI / Kasubag / Kepala
│       │   └── show.blade.php        # Halaman telaah, checklist instrumen SPI & aksi
│       │
│       ├── notifikasi/
│       │   └── index.blade.php
│       │
│       ├── pdf/
│       │   ├── lembar-pengesahan.blade.php # Halaman Lembar Pengesahan di awal laporan
│       │   ├── laporan.blade.php           # Template PDF laporan utama
│       │   └── lampiran.blade.php          # Template PDF lampiran (rapat, monev, biodata)
│       │
│       ├── emails/
│       │   └── layout.blade.php      # Wrapper template email notifikasi BPMP
│       │
│       └── admin/
│           ├── dashboard/
│           │   └── index.blade.php
│           ├── users/
│           │   ├── index.blade.php
│           │   ├── create.blade.php
│           │   └── edit.blade.php
│           ├── kategori/
│           │   └── index.blade.php
│           ├── instrumen/
│           │   └── index.blade.php   # Kelola daftar instrumen checklist SPI
│           ├── arsip/
│           │   └── index.blade.php
│           ├── laporan/
│           │   └── index.blade.php
│           ├── audit-log/
│           │   └── index.blade.php
│           └── konfigurasi/
│               └── index.blade.php
│
├── routes/
│   ├── web.php
│   └── console.php
│
├── storage/
│   └── app/
│       ├── arsip/                    # Berkas arsip privat (di luar public/)
│       ├── panduan/                  # Dokumen panduan pra-kegiatan terverifikasi Kasubag
│       ├── lampiran-dokumen/         # Upload tambahan lampiran (SPD, SPT, undangan, dll.)
│       └── laporan-resmi/            # PDF laporan yang telah disahkan Kepala BPMP
│
├── tests/
│   ├── Feature/
│   │   ├── Auth/
│   │   ├── Arsip/
│   │   ├── Laporan/
│   │   ├── Eksternal/
│   │   └── Persetujuan/
│   └── Unit/
│       └── Services/
│
├── .env
├── .env.example
└── composer.json
```

---

## 4. Database Schema

### Tabel Utama

#### `users`
```sql
id, name VARCHAR(150), nip VARCHAR(30) UNIQUE NULLABLE,
email VARCHAR(150) NOT NULL UNIQUE,   -- Wajib diisi saat pembuatan akun
password VARCHAR(255) NOT NULL,
role ENUM('pembuat','spi','kasubag','kepala_bpmp','admin') NOT NULL DEFAULT 'pembuat',
unit_kerja VARCHAR(100), jabatan VARCHAR(100),
is_active BOOLEAN DEFAULT TRUE,
email_verified_at TIMESTAMP NULL,
remember_token, created_at, updated_at
```

#### `kategoris`
```sql
id, nama VARCHAR(100) NOT NULL, kode VARCHAR(10) NOT NULL UNIQUE,
slug VARCHAR(120) NOT NULL UNIQUE, deskripsi TEXT NULL,
parent_id BIGINT NULL,   -- Sub-kategori (self-referencing)
urutan INT DEFAULT 0,
created_at, updated_at
```

#### `arsips`
```sql
id, kode_berkas VARCHAR(50) NOT NULL UNIQUE,
judul VARCHAR(255) NOT NULL, deskripsi TEXT NULL,
kategori_id BIGINT NOT NULL, user_id BIGINT NOT NULL,
laporan_id BIGINT NULL,  -- Terisi otomatis jika arsip berasal dari laporan yang disahkan
file_path VARCHAR(255) NOT NULL,
file_name_original VARCHAR(255) NOT NULL,
file_name_sistem VARCHAR(255) NOT NULL,
mime_type VARCHAR(100) NOT NULL, file_size BIGINT NOT NULL,
tahun SMALLINT NOT NULL, bulan TINYINT NOT NULL,
download_count INT DEFAULT 0,
created_at, updated_at, deleted_at
```

- **Contoh `kode_berkas`:** `BPMP/ARK/2026/12/001`
- **Contoh `file_name_sistem`:** `BPMP_ARK_SuratEdaran_2026-12_001.pdf`
- **Index Pencarian:** `FULLTEXT(judul, deskripsi, file_name_sistem)` + composite index pada `(kategori_id, tahun, bulan)` untuk pencarian instan.

#### `panduans` *(Panduan Pra-Kegiatan + Verifikasi Kasubag)*
```sql
id, kode_panduan VARCHAR(50) NOT NULL UNIQUE,
judul_kegiatan VARCHAR(255) NOT NULL,
kategori_id BIGINT NOT NULL,
pembuat_id BIGINT NOT NULL,
tanggal_mulai DATE NOT NULL, tanggal_selesai DATE NOT NULL,
deskripsi TEXT NULL,
file_path VARCHAR(255) NOT NULL,
file_name_original VARCHAR(255) NOT NULL,
file_name_sistem VARCHAR(255) NOT NULL,
mime_type VARCHAR(100) NOT NULL, file_size BIGINT NOT NULL,
status ENUM('menunggu_kasubag','disetujui','revisi','ditolak') DEFAULT 'menunggu_kasubag',
catatan_kasubag TEXT NULL,
verified_by BIGINT NULL,
verified_at TIMESTAMP NULL,
created_at, updated_at, deleted_at
```

#### `laporans`
```sql
id, kode_laporan VARCHAR(50) NOT NULL UNIQUE,
panduan_id BIGINT NULL,               -- FK ke panduans (status = 'disetujui'); otomatis masuk lampiran
judul VARCHAR(255) NOT NULL, jenis_laporan VARCHAR(100) NOT NULL,
kategori_id BIGINT NOT NULL, pembuat_id BIGINT NOT NULL,

-- Konten laporan utama terstandar (diisi melalui form agar format seragam)
dasar_hukum TEXT NULL,
pendahuluan TEXT NOT NULL,
tujuan TEXT NOT NULL,
pelaksanaan TEXT NOT NULL,
hasil TEXT NOT NULL,
kesimpulan TEXT NOT NULL,
saran TEXT NULL,

-- Link khusus pengisian biodata peserta eksternal
biodata_token VARCHAR(64) UNIQUE NULL,
biodata_link_active BOOLEAN DEFAULT FALSE,
biodata_link_expires_at TIMESTAMP NULL,

-- Metadata, Lembar Pengesahan & status persetujuan
tanggal_laporan DATE NOT NULL, tahun SMALLINT NOT NULL, bulan TINYINT NOT NULL,
status ENUM('draft','menunggu_spi','menunggu_kasubag','menunggu_kepala','disetujui','ditolak','revisi') DEFAULT 'draft',
tahap_saat_ini TINYINT DEFAULT 1,
generated_pdf_path VARCHAR(255) NULL,  -- Diisi sistem saat laporan disahkan final
submitted_at TIMESTAMP NULL,
approved_at TIMESTAMP NULL,

created_at, updated_at, deleted_at
```

#### `lampiran_rapats`
```sql
id, laporan_id BIGINT NOT NULL,
jenis ENUM('rutin','tidak_rutin') NOT NULL,
kode_lampiran VARCHAR(50) NOT NULL,
tanggal DATE NOT NULL,
waktu VARCHAR(50) NULL,
tempat VARCHAR(150) NOT NULL,
pimpinan_rapat VARCHAR(150) NOT NULL,
agenda TEXT NOT NULL,
peserta JSON NOT NULL,              -- Daftar ringkas peserta internal/notulen
notulen TEXT NOT NULL,
kesimpulan TEXT NOT NULL,
tindak_lanjut TEXT NULL,
created_at, updated_at
```

#### `lampiran_monevs`
```sql
id, laporan_id BIGINT NOT NULL,
kode_lampiran VARCHAR(50) NOT NULL,
periode_mulai DATE NOT NULL, periode_selesai DATE NOT NULL,
indikator JSON NOT NULL,            -- Array: [{indikator, target, realisasi, persentase, status}]
analisis TEXT NOT NULL,
kendala TEXT NULL,
rekomendasi TEXT NOT NULL,
created_at, updated_at
```

#### `lampiran_biodatas` *(Isian Peserta Eksternal + Verifikasi Pembuat)*
```sql
id, laporan_id BIGINT NOT NULL,
nama_lengkap VARCHAR(150) NOT NULL,
nip_nik VARCHAR(50) NULL,
jabatan VARCHAR(150) NOT NULL,
pangkat_golongan VARCHAR(100) NULL,
unit_kerja_instansi VARCHAR(200) NOT NULL,
no_hp VARCHAR(30) NULL,
email VARCHAR(150) NULL,
alamat_instansi TEXT NULL,
peran_kegiatan VARCHAR(100) NULL,   -- Misal: Peserta, Narasumber, Panitia
status_verifikasi ENUM('menunggu_verifikasi','disetujui','ditolak') DEFAULT 'menunggu_verifikasi',
catatan_verifikasi TEXT NULL,
verified_by BIGINT NULL,
verified_at TIMESTAMP NULL,
submitted_ip VARCHAR(45) NULL,
created_at, updated_at
```

#### `lampiran_dokumens` *(Upload Tambahan Lampiran: SPD, SPT, dll.)*
```sql
id, laporan_id BIGINT NOT NULL,
uploaded_by BIGINT NOT NULL,
jenis_dokumen ENUM('spd','spt','undangan','daftar_hadir','dokumentasi','lainnya') NOT NULL,
judul_dokumen VARCHAR(255) NOT NULL,
keterangan TEXT NULL,
file_path VARCHAR(255) NOT NULL,
file_name_original VARCHAR(255) NOT NULL,
file_name_sistem VARCHAR(255) NOT NULL,
mime_type VARCHAR(100) NOT NULL,
file_size BIGINT NOT NULL,
urutan INT DEFAULT 0,
created_at, updated_at, deleted_at
```

#### `instrumen_reviews` *(Master Checklist Kelengkapan untuk SPI)*
```sql
id, kode VARCHAR(30) NOT NULL UNIQUE,
pertanyaan_instrumen VARCHAR(255) NOT NULL,
deskripsi TEXT NULL,
wajib BOOLEAN DEFAULT TRUE,         -- Menandakan item wajib lengkap sebelum disetujui
urutan INT DEFAULT 0,
is_active BOOLEAN DEFAULT TRUE,
created_at, updated_at
```

> **Data Dummy Awal (`InstrumenReviewSeeder`):**
> 1. `INS-01` — Kesesuaian format judul, identitas kegiatan, dan tanggal laporan
> 2. `INS-02` — Kelengkapan dasar hukum dan kesesuaian regulasi
> 3. `INS-03` — Kejelasan tujuan, pelaksanaan, hasil, dan rekomendasi kegiatan
> 4. `INS-04` — Kelengkapan Lembar Pengesahan beserta identitas pembuat laporan
> 5. `INS-05` — Kelengkapan lampiran Panduan Kegiatan yang telah diverifikasi Kasubag
> 6. `INS-06` — Kelengkapan lampiran Rapat Rutin / Rapat Tidak Rutin
> 7. `INS-07` — Kelengkapan lampiran Monitoring & Evaluasi (Monev)
> 8. `INS-08` — Kelengkapan & status verifikasi biodata peserta kegiatan
> 9. `INS-09` — Kelengkapan dokumen pendukung lampiran (SPD, SPT, daftar hadir, dokumentasi)

#### `persetujuans`
```sql
id, laporan_id BIGINT NOT NULL,
tahap TINYINT NOT NULL,             -- 1 = SPI, 2 = Kasubag, 3 = Kepala BPMP
reviewer_id BIGINT NOT NULL,
aksi ENUM('setuju','tolak','revisi') NOT NULL,
catatan TEXT NULL,
reviewed_at TIMESTAMP NOT NULL,
created_at, updated_at
```

#### `persetujuan_instrumens` *(Hasil Centang SPI per Pengajuan Review)*
```sql
id, persetujuan_id BIGINT NOT NULL,
instrumen_review_id BIGINT NOT NULL,
is_lengkap BOOLEAN NOT NULL,        -- TRUE = Lengkap (tercentang), FALSE = Tidak Lengkap
catatan_item VARCHAR(255) NULL,
created_at, updated_at
```

#### `notifications`
Menggunakan tabel standar bawaan Laravel (`id UUID`, `type`, `notifiable`, `data JSON`, `read_at`, `created_at`, `updated_at`) untuk menyimpan riwayat notifikasi in-app yang sinkron dengan notifikasi email.

#### `audit_logs`
```sql
id, user_id BIGINT NULL, action VARCHAR(100) NOT NULL,
subject_type VARCHAR(150) NULL, subject_id BIGINT NULL,
keterangan TEXT NULL, ip_address VARCHAR(45), user_agent TEXT,
created_at TIMESTAMP
```

#### `konfigurations`
```sql
id, key VARCHAR(100) NOT NULL UNIQUE, value TEXT NULL,
label VARCHAR(150) NOT NULL, grup VARCHAR(50) NOT NULL,
created_at, updated_at
```

### Relasi Utama

```
User ──< Arsip                      (one to many)
User ──< Panduan                    (one to many, pembuat & verifikator Kasubag)
User ──< Laporan                    (one to many, sebagai pembuat)
User ──< Persetujuan                (one to many, sebagai reviewer)
Kategori ──< Arsip                  (one to many)
Kategori ──< Panduan                (one to many)
Kategori ──< Laporan                (one to many)
Kategori >── Kategori               (self-referencing, parent_id)
Panduan ──o Laporan                 (one to one / one to many: otomatis terlampir di laporan)
Laporan ──< LampiranRapat           (one to many: rutin & tidak_rutin)
Laporan ──< LampiranMonev           (one to many)
Laporan ──< LampiranBiodata         (one to many: hasil form eksternal)
Laporan ──< LampiranDokumen         (one to many: upload SPD, SPT, dll.)
Laporan ──< Persetujuan             (one to many: per tahap 1..3)
Laporan ──o Arsip                   (one to one opsional saat disetujui final)
Persetujuan ──< PersetujuanInstrumen (one to many: hasil checklist SPI)
InstrumenReview ──< PersetujuanInstrumen
```

---

## 5. Application Modules

Seluruh modul berkas dan laporan hanya dapat diakses setelah pengguna internal login (kecuali form input biodata eksternal via token khusus yang dibatasi hanya untuk pengisian data).

### 5.1 Modul Pengguna Internal (Authenticated — Semua Role)

#### A. Arsip & Pencarian Berkas
- **Pencarian Terstruktur & Cepat:** Pencarian berdasarkan kata kunci (judul, deskripsi, kode berkas, nama file sistem) dilengkapi filter bertingkat (Kategori, Sub-kategori, Tahun, Bulan, Ekstensi File) serta pengurutan (Terbaru, Nama A–Z, Paling Sering Diunduh).
- **Upload Berkas Arsip Umum:** Mengunggah dokumen kantor ke arsip terpusat (pengganti Google Drive). Sistem otomatis men-generate `kode_berkas` dan `file_name_sistem` sesuai standar penamaan BPMP.
- **Preview & Unduh Aman:** Preview PDF langsung di browser dan unduh berkas melalui endpoint terproteksi yang mencatat aktivitas di audit log.

#### B. Pra-Kegiatan: Panduan Kegiatan & Verifikasi Kasubag
- **Upload Panduan Sebelum Kegiatan Dimulai:** Melalui menu khusus **Panduan Kegiatan** (`/panduan`), pembuat mengunggah dokumen panduan pelaksanaan kegiatan sebelum kegiatan berlangsung (mengisi Judul Kegiatan, Kategori, Rencana Tanggal Pelaksanaan, Deskripsi, dan file PDF/DOCX).
- **Verifikasi oleh Kasubag:** Panduan yang diunggah otomatis masuk ke antrian **Verifikasi Panduan** milik **Kasubag** (`menunggu_kasubag`). Kasubag menelaah file panduan lalu memilih **Setujui**, **Minta Revisi**, atau **Tolak** (beserta catatan).
- **Integrasi Otomatis ke Lampiran Laporan:** Setelah kegiatan selesai dan pembuat mengisi laporan akhir, pembuat cukup memilih Panduan yang sudah berstatus `disetujui` (atau menekan tombol *"Buat Laporan dari Panduan Ini"*). Dokumen panduan tersebut **otomatis muncul sebagai lampiran di laporan** tanpa perlu upload ulang.

#### C. Pembuatan Laporan Terstandar & Lembar Pengesahan
- **Form Laporan Utama Terstandar (Tanpa Upload File Utama):** Pembuat mengisi konten terstruktur (Panduan Terkait, Judul, Jenis Laporan, Kategori, Tanggal, Dasar Hukum, Pendahuluan, Tujuan, Pelaksanaan, Hasil, Kesimpulan, Saran). Format PDF dikunci penuh oleh sistem (tipografi, ukuran huruf, spasi, margin A4, dan kop surat).
- **Lembar Pengesahan Otomatis di Awal Laporan:** Setiap laporan yang dirender ke PDF otomatis diawali dengan halaman **Lembar Pengesahan** yang memuat identitas dokumen dan 4 kolom pengesahan (**Pembuat**, **SPI**, **Kasubag**, **Kepala BPMP**).
- **Autosave Draft:** Penyimpanan otomatis setiap 60 detik agar pekerjaan tidak hilang.

#### D. Modul Lampiran Lengkap (Panduan Otomatis + Form Terstandar + Link Eksternal + Upload Tambahan)
1. **Lampiran Panduan Kegiatan (Otomatis):** Dokumen panduan yang telah diverifikasi Kasubag sebelum kegiatan dimulai otomatis tampil, dapat dipratinjau/unduh di tab Lampiran, dan masuk dalam paket lampiran laporan.
2. **Lampiran Rapat Rutin & Rapat Tidak Rutin:** Form berita acara rapat terstandar.
3. **Lampiran Monitoring & Evaluasi (Monev):** Form periode, tabel indikator kinerja dinamis, analisis, kendala, dan rekomendasi.
4. **Link Khusus Biodata Peserta Eksternal & Verifikasi Pembuat:**
   - Pembuat mengaktifkan/membagikan link bertoken (`/isi-biodata/{token}`) kepada peserta dari luar aplikasi (dapat disalin sekali klik, ditutup sewaktu-waktu, atau diberi batas kedaluwarsa).
   - Peserta luar mengisi form biodata (Nama, NIP/NIK, Jabatan, Pangkat/Golongan, Unit Kerja/Instansi, No. HP, Email, Peran).
   - Data masuk ke antrian **Menunggu Verifikasi** pada halaman lampiran biodata milik pembuat.
   - Pembuat memeriksa, mengedit bila ada salah ketik, lalu menekan **Setujui** (masuk ke PDF lampiran) atau **Tolak** (tidak ikut dicetak).
5. **Upload Dokumen Pendukung Lampiran (SPD, SPT, dll.):**
   - Khusus untuk lampiran yang memang tidak perlu diketik ulang di form (seperti **SPD**, **SPT**, **Undangan**, **Daftar Hadir hasil scan**, dan **Dokumentasi**).
   - File diberi nama standar otomatis oleh `NamaBerkasService`, disimpan di `storage/app/lampiran-dokumen/`, dan tersusun rapi dalam tab Lampiran serta paket arsip laporan.

#### E. Persetujuan 4 Tahap & Checklist Instrumen SPI
- **Tahap 1 — SPI (dengan Checklist Instrumen Kelengkapan):**
  - Sebelum menekan keputusan review, SPI mengisi **checklist instrumen kelengkapan** (`Lengkap` / `Tidak Lengkap` + catatan per item jika belum lengkap).
  - Daftar instrumen diambil dari tabel `instrumen_reviews` (tersedia daftar dummy standar awal yang dapat disesuaikan Admin nanti).
  - Jika ada instrumen wajib yang ditandai `Tidak Lengkap`, sistem membantu SPI mengarahkan status ke **Minta Revisi** dan melampirkan butir yang kurang ke catatan untuk Pembuat.
- **Tahap 2 — Kasubag:** Memeriksa laporan yang telah lolos verifikasi instrumen SPI (`menunggu_kasubag`).
- **Tahap 3 — Kepala BPMP:** Persetujuan akhir (`menunggu_kepala`).
- **Pengarsipan Otomatis:** Saat disetujui oleh Kepala BPMP, **Lembar Pengesahan** terisi final beserta tanggal & kode verifikasi, PDF resmi digenerate & disimpan permanen, lalu otomatis terdaftar di modul **Arsip**.

#### F. Notifikasi (In-App & Email Wajib)
- **Notifikasi In-App:** Indikator lonceng dengan jumlah belum dibaca pada topbar + halaman riwayat notifikasi.
- **Notifikasi Email (Queued via SMTP):** Dikirim otomatis ke alamat email wajib setiap user saat akun dibuat, panduan baru diajukan ke Kasubag, panduan diverifikasi Kasubag, ada antrian review laporan baru, laporan disetujui per tahap, diminta revisi (beserta rincian instrumen SPI yang belum lengkap), ditolak, atau resmi disahkan.

---

### 5.2 Modul Eksternal Terbatas (Link Biodata Peserta)

| Fitur | Kemampuan |
|-------|-----------|
| **Form Pengisian Biodata** | Halaman ringan berlayout `guest.blade.php` yang menampilkan judul kegiatan/laporan, tanggal, serta formulir biodata peserta tanpa sidebar dan tanpa menu internal apa pun |
| **Proteksi Privasi** | Peserta hanya dapat mengirim biodatanya sendiri (*write-only*); daftar peserta lain yang sudah mengisi sama sekali tidak ditampilkan |

---

### 5.3 Modul Admin

| Sub-modul | Kemampuan |
|-----------|-----------|
| **Admin Dashboard** | Ringkasan metrik sistem: total berkas arsip, grafik laporan per bulan & status, pengguna aktif, serta feed aktivitas terbaru |
| **Manajemen Pengguna** | Tambah, ubah, dan aktif/nonaktifkan akun pegawai. **Email wajib & unik**, NIP, Nama, Role (`pembuat`, `spi`, `kasubag`, `kepala_bpmp`, `admin`), Unit Kerja, Jabatan |
| **Manajemen Kategori** | CRUD kategori dan sub-kategori arsip/laporan, kode singkatan kategori (misal `ARK`, `LAP`, `MONEV`), dan urutan tampilan |
| **Master Instrumen Review SPI** | CRUD butir checklist kelengkapan laporan untuk SPI (mengelola item dummy awal agar mudah disesuaikan dengan SOP BPMP di masa depan), termasuk urutan & status wajib/opsional |
| **Kelola Semua Arsip** | Melihat, memperbaiki metadata, memindahkan kategori, atau melakukan soft-delete/restore pada seluruh berkas |
| **Monitor Semua Laporan** | Memantau posisi seluruh laporan di setiap tahap persetujuan, melihat hasil checklist SPI, dan melihat dokumen yang telah disahkan |
| **Konfigurasi Sistem** | Mengatur nama instansi, kop surat & format **Lembar Pengesahan** PDF, format penamaan file standar, margin/font PDF, dan pengaturan pengirim email |
| **Audit Log** | Melihat catatan lengkap aktivitas sistem (login, upload, unduhan, persetujuan, verifikasi biodata, perubahan user/instrumen/konfigurasi) |

---

## 6. Page Design

### 6.1 Layout Umum

Seluruh halaman internal menggunakan `layouts/app.blade.php` dengan struktur dua kolom yang bersih:

```
┌───────────────────────────────────────────────────────────┐
│  Topbar: Logo BPMP | Breadcrumb     [Notif] [Profil/Role] │
├──────────────┬────────────────────────────────────────────┤
│              │                                            │
│  Sidebar     │  Main Content Area                         │
│              │  (Max-width terukur, padding lega)         │
│  UTAMA       │                                            │
│  - Dashboard │                                            │
│  - Arsip     │                                            │
│  - Panduan   │  (Upload sebelum kegiatan dimulai)         │
│  - Laporan   │                                            │
│              │                                            │
│  PERSETUJUAN │  (hanya SPI / Kasubag / Kepala BPMP)       │
│  - Verifikasi Panduan  (khusus Kasubag)                   │
│  - Antrian Laporan                                        │
│              │                                            │
│  ADMIN       │  (hanya role admin)                        │
│  - Panel Admin                                            │
│              │                                            │
└──────────────┴────────────────────────────────────────────┘
```

### 6.2 Halaman Login, Reset Password & Form Biodata Eksternal

- **Login & Reset (`/login`, `/forgot-password`, `/reset-password/{token}`):**
  - Layout `layouts/guest.blade.php`: satu kolom terpusat di latar belakang `--color-neutral-050`.
  - Logo resmi BPMP, input **Email**, **Password**, checkbox *Ingat saya*, dan tautan *Lupa password?*. Tanpa registrasi publik.
- **Form Biodata Peserta Eksternal (`/isi-biodata/{token}`):**
  - Menggunakan `layouts/guest.blade.php` dengan header resmi nama kegiatan/laporan BPMP.
  - Form bersih: Nama Lengkap, NIP/NIK, Jabatan, Pangkat/Golongan, Unit Kerja/Instansi, No. HP, Email, Peran dalam Kegiatan.
  - Menampilkan halaman konfirmasi setelah berhasil dikirim, atau halaman pemberitahuan jika link sudah ditutup/kedaluwarsa oleh pembuat laporan.

### 6.3 Halaman Dashboard Internal

**Path:** `/dashboard`

- **Ringkasan Angka (4 Kolom Sejajar):** Total Arsip, Laporan Saya (Draft/Proses), Menunggu Tindakan Anda (khusus reviewer), Laporan Disahkan Bulan Ini.
- **Antrian Review Prioritas** (tampil di atas bagi SPI, Kasubag, Kepala BPMP).
- **Biodata Menunggu Verifikasi** (indikator cepat untuk Pembuat jika ada peserta luar yang baru mengisi via link).
- **Berkas Terbaru & Aktivitas Terkini.**

### 6.4 Halaman Arsip — Daftar, Detail & Upload

- **Daftar & Pencarian (`/arsip`):** Search bar utama + Filter Bar Inline (Kategori bertingkat, Tahun, Bulan, Tipe File, Sort) + Tabel terstruktur dengan `kode_berkas` monospace dan tombol `Detail` / `Unduh`.
- **Detail (`/arsip/{kode}`):** Metadata 2 kolom, tombol `Unduh Berkas`, dan preview PDF tertanam (`iframe`).
- **Upload (`/arsip/create`):** Form sederhana dengan pratinjau nama file standar secara langsung sebelum diunggah.

### 6.5 Halaman Panduan Kegiatan (Pra-Kegiatan & Verifikasi Kasubag)

**Path:** `/panduan`, `/panduan/create`, `/panduan/{id}`, dan `/panduan/verifikasi` (Kasubag)

- **Daftar Panduan (`/panduan`):** Menampilkan semua panduan kegiatan yang diunggah pembuat beserta badge status (`Menunggu Kasubag`, `Disetujui`, `Revisi`, `Ditolak`), tanggal pelaksanaan kegiatan, dan tombol cepat **`+ Buat Laporan`** untuk panduan yang sudah berstatus `Disetujui`.
- **Upload Panduan (`/panduan/create`):** Diisi sebelum kegiatan berlangsung — Judul Kegiatan, Kategori, Tanggal Mulai–Selesai Kegiatan, Deskripsi singkat, dan unggah file Panduan (PDF/DOCX). Sistem memberi `kode_panduan` otomatis.
- **Detail & Verifikasi Kasubag (`/panduan/{id}` & `/panduan/verifikasi`):**
  - Menampilkan pratinjau dokumen panduan (PDF preview), metadata kegiatan, serta riwayat catatan.
  - Khusus role **Kasubag** saat status `menunggu_kasubag`: tersedia panel aksi `Setujui Panduan`, `Minta Revisi`, atau `Tolak` (wajib isi catatan bila revisi/tolak).

### 6.6 Halaman Buat & Edit Laporan Terstandar

**Path:** `/laporan/create` dan `/laporan/{id}/edit`

```
┌──────────────────────────────────────────────────────────┐
│  Buat Laporan Baru                                       │
│  Status: Draft · Tersimpan otomatis pukul 08:15          │
├──────────────────────────────────────────────────────────┤
│  1. INFORMASI DASAR (Untuk Cover & Lembar Pengesahan)    │
│  [Pilih Panduan Kegiatan Terverifikasi Kasubag        v] │
│   └─ Info: File Panduan otomatis masuk ke Lampiran       │
│  [Judul Laporan              ]  [Jenis Laporan        v] │
│  [Kategori                 v ]  [Tanggal Laporan       ] │
│                                                          │
│  2. KONTEN TERSTANDAR (Format PDF dikunci sistem)        │
│  Dasar Hukum        : [Textarea                      ]   │
│  Pendahuluan        : [Textarea                      ]   │
│  Tujuan             : [Textarea                      ]   │
│  Pelaksanaan        : [Textarea                      ]   │
│  Hasil Kegiatan     : [Textarea                      ]   │
│  Kesimpulan         : [Textarea                      ]   │
│  Saran              : [Textarea                      ]   │
│                                                          │
│  [Simpan Draft]   [Preview PDF]   [Lanjut ke Lampiran →] │
└──────────────────────────────────────────────────────────┘
```

- **Tautan Otomatis Panduan:** Jika pembuat masuk lewat tombol *"Buat Laporan"* dari halaman Panduan yang sudah disetujui Kasubag, field panduan langsung terisi otomatis (dan judul/kategori ikut terisi sebagai default yang bisa disesuaikan).
- **Preview PDF** langsung memperlihatkan **Lembar Pengesahan** di halaman awal diikuti isi laporan terstandar.

### 6.7 Halaman Lampiran (Panduan Otomatis, Rapat, Monev, Link Biodata & Upload Dokumen Tambahan)

**Path:** `/laporan/{id}/lampiran/...`

Navigasi step-bar di bagian atas:
`1. Laporan Utama ✓ → 2. Panduan (Otomatis) ✓ → 3. Rapat Rutin → 4. Rapat Tidak Rutin → 5. Monev → 6. Biodata Peserta → 7. Dokumen Upload (SPD/SPT) → 8. Kirim Review`

1. **Lampiran Panduan Kegiatan (Otomatis Terlampir):** Menampilkan banner informasi dokumen panduan yang sudah diverifikasi Kasubag (beserta nama file sistem, tanggal persetujuan Kasubag, dan tombol `Preview` / `Unduh`). Tidak perlu unggah ulang.
2. **Rapat Rutin & Rapat Tidak Rutin:** Form berita acara rapat terstandar (Tanggal, Waktu, Tempat, Pimpinan, Agenda, Daftar Peserta inti, Notulen, Kesimpulan, Tindak Lanjut).
3. **Lampiran Monev:** Periode Monitoring, Tabel Indikator Kinerja dinamis (Target, Realisasi, Persentase otomatis, Status), Analisis, Kendala, Rekomendasi.
4. **Biodata Peserta & Link Eksternal (`/laporan/{id}/lampiran/biodata`):**
   - **Panel Kontrol Link Eksternal:** Tombol aktifkan/nonaktifkan link, atur batas tanggal kedaluwarsa, tombol `Salin Link Peserta`, dan QR Code opsional untuk dipindai peserta di ruang rapat.
   - **Tabel Verifikasi Peserta:** Menampilkan peserta yang mengisi lewat link dengan badge (`Menunggu Verifikasi`, `Disetujui`, `Ditolak`). Pembuat dapat klik `Setujui`, `Edit`, atau `Tolak` (juga tersedia tombol `Setujui Semua yang Valid`). Hanya data berstatus `Disetujui` yang dicetak di lampiran PDF.
5. **Upload Dokumen Pendukung Lampiran (`/laporan/{id}/lampiran/dokumen`):**
   - Form upload khusus dokumen eksternal yang tidak diketik di form: pilih **Jenis Dokumen** (`SPD`, `SPT`, `Undangan`, `Daftar Hadir Scan`, `Dokumentasi`, `Lainnya`), isi Judul/Keterangan, dan pilih file (PDF/JPG/PNG).
   - Daftar file terunggah ditampilkan rapi dengan `file_name_sistem`, ukuran, aksi `Preview`, `Unduh`, ubah urutan, dan `Hapus`.

### 6.8 Halaman Detail Laporan & Telaah Persetujuan

**Path:** `/laporan/{id}` dan `/persetujuan/{id}`

- **Header:** Judul, `kode_laporan` (monospace), nama pembuat & tanggal, serta badge status saat ini.
- **Timeline Persetujuan (4 Tahap):** Visualisasi linear: `Pembuat` → `SPI` → `Kasubag` → `Kepala BPMP`, lengkap dengan tanggal verifikasi, nama pemeriksa, dan catatan reviewer.
- **Tab Konten:**
  - `Pratinjau Lembar Pengesahan & Isi Laporan`
  - `Lampiran (Panduan Terverifikasi, Rapat, Monev, Biodata Terverifikasi & Dokumen SPD/SPT)`
  - `Hasil Checklist Instrumen SPI`
  - `Riwayat Persetujuan`
- **Panel Review SPI (`/persetujuan/{id}` khusus tahap 1):**
  ```
  ┌──────────────────────────────────────────────────────────┐
  │  CHECKLIST INSTRUMEN KELENGKAPAN (SPI)                   │
  ├──────────────────────────────────────────────────────────┤
  │  [✓] Lengkap  [ ] Tidak  | INS-01 Format judul & identitas│
  │  [✓] Lengkap  [ ] Tidak  | INS-05 Panduan terverifikasi  │
  │  [ ] Lengkap  [✓] Tidak  | INS-08 Verifikasi biodata      │
  │      Catatan: Masih ada 3 biodata belum diverifikasi     │
  │  [✓] Lengkap  [ ] Tidak  | INS-09 Lampiran SPD & SPT      │
  ├──────────────────────────────────────────────────────────┤
  │  Catatan Umum Reviewer: [Textarea                      ] │
  │  [Setujui ke Kasubag]   [Minta Revisi]   [Tolak]         │
  └──────────────────────────────────────────────────────────┘
  ```
  - Tombol `Setujui ke Kasubag` hanya aktif apabila seluruh butir instrumen bertanda **wajib** telah dicentang `Lengkap`.

### 6.9 Halaman Admin

**Path:** `/admin/*` (menggunakan `layouts/admin.blade.php`)

- **Manajemen Pengguna (`/admin/users`):** Tabel pegawai; form tambah/edit mewajibkan **Email**, Nama, dan Role.
- **Master Instrumen Review (`/admin/instrumen`):** Mengelola butir checklist kelengkapan SPI (tambah, edit, atur wajib/opsional, aktif/nonaktif, ubah urutan).
- **Manajemen Kategori (`/admin/kategori`):** Hierarki kategori dan kode singkatan berkas.
- **Konfigurasi Sistem (`/admin/konfigurasi`):** Kop surat, format **Lembar Pengesahan**, margin & ukuran font PDF standar, pola penamaan berkas, serta konfigurasi SMTP email.
- **Audit Log (`/admin/audit-log`):** Catatan kronologis aktivitas seluruh pengguna.

---

## 7. Design System

### 7.1 Filosofi Desain: *Institutional Clarity*

Antarmuka dirancang menyerupai sistem administrasi dokumen resmi yang modern, tenang, dan fungsional — jauh dari estetika *template AI* yang dipenuhi kartu mengambang, gradien warna mencolok, bayangan tebal, dan sudut terlalu bulat.

Prinsip utama:
1. **Struktur & Ruang Napas:** Gunakan grid yang jelas, garis pemisah tipis (`1px`), dan *whitespace* yang konsisten.
2. **Tipografi Sebagai Hierarki:** Bedakan judul, isi dokumen, dan kode berkas menggunakan berat font dan jenis huruf, bukan warna-warni dekoratif.
3. **Warna Fungsional:** Warna aksen hanya dipakai untuk aksi utama, fokus input, dan status persetujuan.
4. **Kepadatan Terukur:** Tabel arsip, formulir laporan, dan checklist SPI dibuat nyaman dibaca dalam waktu lama tanpa terasa sesak.

### 7.2 Color Palette

```css
:root {
  /* --- Brand (Biru Institusional & Slate Netral) --- */
  --color-brand-primary:    #1B4F72;   /* Biru navy institusional (aksi utama, sidebar aktif) */
  --color-brand-hover:      #153E5A;   /* Hover tombol utama */
  --color-brand-secondary:  #2E86C1;   /* Link dan fokus elemen */

  /* --- Neutral --- */
  --color-neutral-950:      #0F172A;   /* Teks utama */
  --color-neutral-700:      #334155;   /* Teks sekunder */
  --color-neutral-500:      #64748B;   /* Label, metadata, placeholder */
  --color-neutral-300:      #CBD5E1;   /* Border input */
  --color-neutral-200:      #E2E8F0;   /* Divider tabel & panel */
  --color-neutral-100:      #F1F5F9;   /* Header tabel, hover netral */
  --color-neutral-050:      #F8FAFC;   /* Latar belakang halaman */

  /* --- Surface --- */
  --color-surface:          #FFFFFF;   /* Kontainer utama & form */

  /* --- Semantic Status --- */
  --color-success:          #166534;
  --color-success-bg:       #F0FDF4;
  --color-warning:          #92400E;
  --color-warning-bg:       #FFFBEB;
  --color-danger:           #991B1B;
  --color-danger-bg:        #FEF2F2;
  --color-info:             #1E40AF;
  --color-info-bg:          #EFF6FF;
}
```

### 7.3 Typography

- **UI & Navigasi:** `Inter` — tegas, netral, optimal untuk tabel dan kontrol aplikasi.
- **Pratinjau Isi Laporan, Lembar Pengesahan & PDF:** `Lora` / `Times New Roman` (khusus PDF resmi) — keterbacaan tinggi untuk dokumen resmi.
- **Kode Berkas, Kode Laporan & NIP:** `JetBrains Mono` — memastikan angka dan kode tidak tertukar.

```css
:root {
  --font-ui:   'Inter', system-ui, -apple-system, sans-serif;
  --font-doc:  'Lora', Georgia, serif;
  --font-mono: 'JetBrains Mono', ui-monospace, monospace;
}
```

| Token | Ukuran | Line-Height | Penggunaan |
|-------|--------|-------------|------------|
| `--text-xs` | `12px` | `16px` | Caption, kode metadata kecil, badge |
| `--text-sm` | `13px` | `18px` | Header tabel, label form, teks bantuan |
| `--text-base` | `14.5px` | `22px` | Body UI standar, sel tabel, input |
| `--text-lg` | `18px` | `26px` | Judul seksi form / panel |
| `--text-xl` | `22px` | `30px` | Judul halaman |

### 7.4 Spacing, Border & Radius

```css
:root {
  /* Skala Spacing (kelipatan 4px) */
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-6: 24px;
  --space-8: 32px;
  --space-10: 40px;

  /* Radius — tegas dan profesional, tidak membulat berlebihan */
  --radius-sm: 4px;
  --radius-md: 6px;
  --radius-lg: 8px;

  /* Shadow — sangat minimal; utamakan border 1px */
  --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.05);
  --shadow-modal: 0 10px 25px rgba(15, 23, 42, 0.12);
}
```

### 7.5 Komponen UI Inti

- **Tombol:** Tinggi konsisten (`38px` untuk `md`), radius `6px`, tanpa shadow tebal. Varian: `Primary` (`#1B4F72`), `Secondary` (putih dengan border `#CBD5E1`), `Ghost`, dan `Danger` (`#991B1B`).
- **Badge Status Laporan & Verifikasi Biodata:** Latar pastel lembut dan border tipis (`Draft`, `Menunggu SPI`, `Menunggu Kasubag`, `Menunggu Kepala`, `Disetujui`, `Revisi`, `Ditolak`, serta `Menunggu Verifikasi` pada biodata peserta).
- **Input & Textarea:** Label statis di atas input (bukan floating label), border `1px solid #CBD5E1`, fokus border `#2E86C1` dengan ring halus `2px`.
- **Tabel Data & Checklist:** Header latar `#F1F5F9` dengan teks `12px` uppercase semi-bold; pemisah antar baris `1px solid #E2E8F0` tanpa border vertikal penuh.

### 7.6 Responsivitas & Interaksi

- **Desktop (`> 1024px`):** Sidebar kiri tetap (`240px`), area konten utama fleksibel.
- **Tablet (`768px–1024px`):** Sidebar dapat dilipat menjadi mode ikon (`64px`).
- **Mobile (`< 768px`):** Sidebar berubah menjadi slide-over drawer; form biodata eksternal optimal dibuka langsung lewat browser ponsel peserta.
- **Interaksi Ringan:** Menggunakan **Alpine.js** untuk modal konfirmasi, dropdown notifikasi, tab detail laporan, baris dinamis lampiran, serta validasi interaktif checklist SPI. Transisi dibatasi `120ms–200ms ease`.

---

## 8. Security

### 8.1 Authentication & Akses Tertutup

- **Zero Public Access untuk Berkas & Laporan:** Seluruh route berkas, arsip, laporan, dan persetujuan berada di dalam middleware `auth` dan `active_user`. Pengguna yang belum login otomatis diarahkan ke `/login`.
- **Password & Akun:**
  - Password di-hash menggunakan `bcrypt` / `argon2id`.
  - Tidak ada form pendaftaran publik; seluruh akun dibuat oleh Admin dengan **email wajib** yang valid dan unik.
  - Reset password menggunakan mekanisme signed token Laravel yang dikirim ke email resmi pegawai.
- **Rate Limiting:** Endpoint login dan reset password dilindungi `throttle:5,1` untuk mencegah brute-force.

### 8.2 Keamanan Link Khusus Biodata Eksternal

Karena `/isi-biodata/{token}` dapat diakses oleh peserta luar tanpa akun, lapisan keamanan berikut wajib diterapkan:
- **Token Acak Berentropi Tinggi:** `biodata_token` menggunakan string acak kriptografis 64 karakter (`Str::random(64)`), tidak dapat ditebak secara berurutan (anti-enumeration).
- **Kontrol Status & Masa Berlaku:** Link hanya menerima request bila `biodata_link_active === true`, belum melewati `biodata_link_expires_at`, dan status laporan masih `draft` atau `revisi`.
- **Write-Only Isolation:** Halaman eksternal tidak pernah menampilkan daftar peserta lain, tidak menampilkan isi laporan, dan tidak memiliki tautan ke rute internal.
- **Rate Limit & Sanitasi:** Endpoint `POST /isi-biodata/{token}` dibatasi `throttle:10,1` per IP serta mencatat `submitted_ip`; data yang masuk wajib berstatus `menunggu_verifikasi` hingga disetujui secara eksplisit oleh pembuat laporan.

### 8.3 Authorization (RBAC + Policy)

Menggunakan kombinasi Middleware Role dan **Laravel Policies** untuk mencegah akses ilegal antar-role maupun IDOR (*Insecure Direct Object Reference*):

```php
// app/Policies/LaporanPolicy.php
public function update(User $user, Laporan $laporan): bool
{
    return $user->id === $laporan->pembuat_id
        && in_array($laporan->status, ['draft', 'revisi']);
}

public function verifyBiodata(User $user, Laporan $laporan): bool
{
    return $user->id === $laporan->pembuat_id
        && in_array($laporan->status, ['draft', 'revisi']);
}

public function review(User $user, Laporan $laporan): bool
{
    return match ($user->role) {
        'spi'         => $laporan->status === 'menunggu_spi',
        'kasubag'     => $laporan->status === 'menunggu_kasubag',
        'kepala_bpmp' => $laporan->status === 'menunggu_kepala',
        default       => false,
    };
}
```

```php
// app/Policies/PanduanPolicy.php
public function update(User $user, Panduan $panduan): bool
{
    return $user->id === $panduan->pembuat_id
        && in_array($panduan->status, ['menunggu_kasubag', 'revisi']);
}

public function verify(User $user, Panduan $panduan): bool
{
    return $user->role === 'kasubag'
        && $panduan->status === 'menunggu_kasubag';
}
```

- Panduan yang ditautkan ke laporan hanya valid bila berstatus `disetujui` oleh Kasubag (divalidasi di `StoreLaporanRequest` & `LaporanService`).

### 8.4 Validasi Input & Proteksi Serangan Umum

| Ancaman | Mitigasi di Aplikasi |
|---------|----------------------|
| **XSS (Cross-Site Scripting)** | Auto-escaping Blade `{{ $value }}` pada seluruh output (termasuk input biodata dari peserta luar); konten yang dirender ke PDF disanitasi sebelum dicetak |
| **SQL Injection** | Seluruh query menggunakan Eloquent ORM dan query binding; tidak ada interpolasi string SQL mentah |
| **CSRF** | Token `@csrf` wajib di setiap form (internal & eksternal) serta header `X-CSRF-TOKEN` untuk request autosave AJAX |
| **Mass Assignment** | Seluruh Model mendefinisikan `$fillable` secara eksplisit (tidak menggunakan `$guarded = []`) |
| **IDOR** | Semua route `/arsip/{kode}`, `/laporan/{id}`, `/lampiran-dokumen/{id}`, dan `/persetujuan/{id}` diverifikasi melalui Laravel Policy |
| **Session Hijacking** | Cookie session `HttpOnly`, `SameSite=Lax`, `Secure` (saat HTTPS aktif), serta regenerasi session ID saat login & logout |

### 8.5 Keamanan Penyimpanan File (Arsip, Panduan & Upload Lampiran SPD/SPT)

- Seluruh berkas arsip (`storage/app/arsip`), dokumen panduan pra-kegiatan (`storage/app/panduan`), upload tambahan lampiran (`storage/app/lampiran-dokumen`), dan PDF laporan resmi (`storage/app/laporan-resmi`) disimpan di disk privat **di luar** direktori `public/`.
- Pengunduhan hanya dapat dilakukan melalui controller terproteksi (`UnduhController` / `PanduanController` / `LampiranDokumenController`) yang memeriksa autentikasi, otorisasi Policy, serta mencatat audit log.
- Validasi **MIME type aktual** (`pdf`, `docx`, `xlsx` untuk arsip; `pdf`, `docx` untuk panduan; `pdf`, `jpg`, `jpeg`, `png` untuk lampiran SPD/SPT/dokumentasi) dan batas ukuran file (`max:10240` / 10 MB), serta penamaan ulang file fisik via `NamaBerkasService` untuk mencegah *path traversal*.

### 8.6 Keamanan Area Admin & Audit Trail

- Seluruh route `/admin/*` dilindungi middleware `role:admin`.
- Admin tidak dapat menonaktifkan atau menghapus akunnya sendiri.
- Entitas utama (`arsips`, `panduans`, `laporans`, `lampiran_dokumens`) menggunakan **Soft Delete**.
- **Audit Log** mencatat secara otomatis login, logout, upload arsip, pengunduhan berkas, pengajuan & verifikasi panduan oleh Kasubag, aktivasi/penutupan link biodata, verifikasi biodata, upload lampiran dokumen, aksi persetujuan + checklist SPI, serta perubahan pengguna/instrumen/konfigurasi.

---

## 9. Alur Bisnis Utama

### 9.1 Alur Pra-Kegiatan: Pengajuan & Verifikasi Panduan Kegiatan

```
1. Sebelum kegiatan dimulai, Pegawai (pembuat) membuka menu /panduan/create
2. Mengisi Judul Kegiatan, Kategori, Tanggal Mulai–Selesai, Deskripsi, dan upload file Panduan
3. Sistem men-generate kode_panduan & file_name_sistem → status: menunggu_kasubag
   → Notifikasi in-app + email dikirim ke Kasubag

4. Kasubag membuka menu Verifikasi Panduan (/panduan/verifikasi)
5. Menelaah isi dokumen panduan, lalu memilih:
   - [Setujui]      → status: disetujui (+ notif in-app & email ke Pembuat)
   - [Minta Revisi] → status: revisi (+ catatan wajib, Pembuat perbaiki & unggah ulang)
   - [Tolak]        → status: ditolak (+ catatan wajib)

6. Kegiatan dilaksanakan sesuai panduan yang telah disahkan Kasubag
```

### 9.2 Alur Pembuatan, Verifikasi Lampiran & Pengesahan Laporan

```
1. Setelah kegiatan selesai, Pembuat membuka /laporan/create
   (atau klik "Buat Laporan" langsung dari detail Panduan yang sudah disetujui Kasubag)
2. Memilih Panduan Kegiatan terverifikasi → file Panduan OTOMATIS terikat ke Lampiran Laporan
3. Mengisi form laporan utama terstandar (autosave ke draft tiap 60 detik)
4. Mengisi & melengkapi Lampiran lainnya:
   a. Panduan Kegiatan (sudah otomatis muncul di tab Lampiran tanpa upload ulang)
   b. Rapat Rutin / Rapat Tidak Rutin / Monev
   c. Mengaktifkan Link Biodata Eksternal (/isi-biodata/{token}) dan membagikannya ke peserta
      → Peserta luar mengisi biodata → masuk status "menunggu_verifikasi"
      → Pembuat mereview/memverifikasi biodata peserta (Setujui / Edit / Tolak)
   d. Mengunggah Dokumen Pendukung Lampiran bila ada (SPD, SPT, Undangan, Daftar Hadir, Foto)
5. Klik "Preview PDF" → sistem merender:
   - Halaman 1: Lembar Pengesahan (status pratinjau)
   - Isi Laporan Terstandar (margin, font, spasi seragam)
   - Lampiran (Info/Lampiran Panduan Terverifikasi, Rapat, Monev, Tabel Biodata Terverifikasi)
6. Klik "Kirim ke Review" → status: menunggu_spi
   → Sistem mengirim notifikasi in-app + email ke seluruh akun role SPI

7. SPI membuka /persetujuan/{id}:
   - Mengisi Checklist Instrumen Kelengkapan (termasuk verifikasi kelengkapan Panduan & Lampiran)
   - Jika seluruh instrumen wajib lengkap → [Setujui] → status: menunggu_kasubag (+ notif email)
   - Jika ada yang kurang → [Minta Revisi] → status: revisi (+ daftar instrumen kurang & catatan via email ke Pembuat)
   - [Tolak] → status: ditolak (+ catatan wajib via email ke Pembuat)

8. Jika revisi: Pembuat memperbaiki laporan/lampiran/verifikasi biodata, lalu kirim ulang ke SPI
9. Kasubag menelaah tahap 2 → [Setujui] → status: menunggu_kepala (+ notif email ke Kepala BPMP)
10. Kepala BPMP menelaah tahap 3 → [Setujui] → status: disetujui
11. Sistem otomatis:
    - Mengisi Lembar Pengesahan final (tanggal & identitas 4 pihak pengesah + kode verifikasi)
    - Meng-generate PDF Final Resmi (Laporan + Lampiran Terstandar)
    - Menyimpannya ke storage/app/laporan-resmi/ bersama paket lampiran (Panduan, SPD/SPT)
    - Mendaftarkan dokumen ke tabel arsips dengan kode berkas standar
    - Mengirim notifikasi in-app & email pengesahan ke Pembuat
```

### 9.3 Alur Pengarsipan Berkas Umum (Pengganti Google Drive)

```
1. Pengguna internal membuka /arsip/create
2. Mengisi Judul, Kategori, Tahun/Bulan, Deskripsi, dan memilih file
3. Sistem memvalidasi tipe MIME & ukuran file
4. NamaBerkasService otomatis membuat kode_berkas dan file_name_sistem
5. File disimpan di storage privat; metadata terindeks di database
6. Pengguna lain yang login dapat mencari berkas secara instan di /arsip dan mengunduhnya
```

### 9.4 Standar Penamaan File & Kode Berkas

- **Format Kode Berkas:** `[INSTANSI]/[KODE_KATEGORI]/[TAHUN]/[BULAN]/[NOMOR_URUT]`  
  Contoh: `BPMP/PND/2026/12/001`, `BPMP/LAP/2026/12/001`, `BPMP/ARK/2026/12/014`
- **Format Nama File Sistem:** `[INSTANSI]_[KODE_KATEGORI]_[JUDUL_SINGKAT]_[TAHUN]-[BULAN]_[NOMOR_URUT].[EXT]`  
  Contoh:
  - `BPMP_PND_RapatKoordinasiMutu_2026-12_001.pdf`
  - `BPMP_LAP_RapatRutinBulanan_2026-12_001.pdf`
  - `BPMP_LAMP_SPD_RapatRutinBulanan_2026-12_001.pdf`
  - `BPMP_ARK_SuratEdaranEvaluasi_2026-12_014.pdf`

Format pola dan kode kategori disimpan di tabel `konfigurations` dan `kategoris`, sehingga Admin dapat menyesuaikannya tanpa mengubah kode program.

---

## Catatan Implementasi

> [!TIP]
> **Urutan Pengembangan yang Disarankan:**
> 1. Setup Laravel 11, Tailwind CSS v4, Alpine.js, autentikasi internal, dan middleware role (`EnsureUserIsActive`, `CheckRole`).
> 2. Setup SMTP Mail + Queue (`database` queue driver) serta CRUD Admin Pengguna dengan validasi email wajib.
> 3. Bangun Modul Arsip (upload privat, `NamaBerkasService`, pencarian full-text & filter, unduh terproteksi + audit log).
> 4. Bangun Modul **Panduan Kegiatan Pra-Kegiatan** (upload pembuat + verifikasi Kasubag + notifikasi email).
> 5. Bangun Modul Laporan Terstandar (form isian + tautan otomatis Panduan terverifikasi, autosave, `PdfGeneratorService` lengkap dengan **Lembar Pengesahan** di halaman awal).
> 6. Bangun Modul Lampiran: Panduan Otomatis, Rapat Rutin/Tidak Rutin, Monev, **Link Biodata Peserta Eksternal + Verifikasi Pembuat**, serta **Upload Dokumen Pendukung (SPD/SPT)**.
> 7. Implementasikan Alur Persetujuan 4 tahap + **Checklist Instrumen Kelengkapan SPI** (dengan seeder dummy awal + CRUD Admin), notifikasi in-app + email, dan arsip otomatis laporan final.
> 8. Lengkapi Dashboard role-spesifik, Audit Log viewer, dan Feature Tests.

> [!NOTE]
> **Package PHP / JS yang Disarankan:**
> - `barryvdh/laravel-dompdf` — render Blade template (Lembar Pengesahan, Laporan, Lampiran) menjadi PDF standar yang konsisten.
> - `setasign/fpdi` *(opsional)* — bila lampiran PDF upload tambahan (seperti SPD/SPT hasil scan) ingin digabung langsung menjadi satu file PDF utuh saat pengunduhan paket final.
> - `simplesoftwareio/simple-qrcode` *(opsional)* — QR code verifikasi pada Lembar Pengesahan & QR code link pengisian biodata peserta.
> - `alpinejs` — interaksi UI ringan (modal, tab, dropdown, baris dinamis lampiran, checklist SPI).
> - `chart.js` — visualisasi statistik ringkas di Admin Dashboard.
