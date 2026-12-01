# BPMP Arsip & Laporan

Sistem pengelolaan berkas dan laporan internal Balai Penjaminan Mutu Pendidikan (BPMP) berbasis Laravel 12, Blade, Tailwind CSS v4, Alpine.js, DomPDF, dan MySQL.

## Fitur Utama

- **Akses Tertutup Internal:** Seluruh halaman arsip, panduan, laporan, dan persetujuan mewajibkan login. Akun dikelola oleh administrator dengan email wajib dan unik.
- **Manajemen Arsip Terpusat:** Pencarian cepat (FULLTEXT + filter kategori, tahun, bulan, tipe file), kode berkas otomatis (`BPMP/ARK/2026/12/001`), penamaan file standar, pratinjau PDF, penyimpanan privat, dan audit log unduhan.
- **Panduan Pra-Kegiatan & Verifikasi Kasubag:** Pegawai mengunggah panduan sebelum kegiatan dimulai, Kasubag memverifikasi (`Disetujui`, `Revisi`, atau `Tolak`), dan panduan yang disetujui otomatis masuk sebagai lampiran laporan akhir.
- **Laporan Terstandar & Lembar Pengesahan PDF:** Form isian terstruktur dengan autosave 60 detik dan PDF otomatis yang selalu diawali halaman **Lembar Pengesahan** 4 pihak beserta QR verifikasi.
- **Lampiran Lengkap:** Panduan kegiatan otomatis, Berita Acara Rapat Rutin dan Tidak Rutin, Monitoring & Evaluasi (Monev), **Link Biodata Peserta Eksternal** bertoken write-only (`/isi-biodata/{token}`) dengan QR Code dan verifikasi pembuat, serta **Upload Dokumen Pendukung** (SPD, SPT, undangan, daftar hadir, dokumentasi).
- **Persetujuan 4 Tahap & Checklist Instrumen SPI:** `Pembuat -> SPI (Checklist Instrumen Wajib) -> Kasubag -> Kepala BPMP -> Arsip Resmi Otomatis`.
- **Panel Admin Lengkap:** Manajemen pegawai, kategori bertingkat, master instrumen review SPI, kelola seluruh arsip (termasuk soft delete dan restore), monitoring laporan, konfigurasi kop surat dan PDF, serta audit log.

## Akun Bawaan Hasil Seeder (Pengembangan Lokal)

Kata sandi default seluruh akun seeder adalah `password`:

| Peran | Email |
|-------|-------|
| Administrator | `admin@bpmp.go.id` |
| Kepala BPMP | `kepala@bpmp.go.id` |
| Kasubag | `kasubag@bpmp.go.id` |
| SPI | `spi@bpmp.go.id` |
| Staf Pembuat Laporan | `staf@bpmp.go.id` |

## Menjalankan Proyek

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Untuk menjalankan pengujian otomatis:

```bash
php artisan test
```
