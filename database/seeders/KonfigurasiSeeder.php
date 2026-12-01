<?php

namespace Database\Seeders;

use App\Models\Konfigurasi;
use Illuminate\Database\Seeder;

class KonfigurasiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['key' => 'instansi_kementerian', 'value' => 'KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH', 'label' => 'Nama Kementerian (Kop Surat Baris 1)', 'grup' => 'instansi'],
            ['key' => 'instansi_nama', 'value' => 'BALAI PENJAMINAN MUTU PENDIDIKAN (BPMP)', 'label' => 'Nama Instansi (Kop Surat Baris 2)', 'grup' => 'instansi'],
            ['key' => 'instansi_kode', 'value' => 'BPMP', 'label' => 'Kode Singkatan Instansi', 'grup' => 'instansi'],
            ['key' => 'instansi_alamat', 'value' => 'Jl. Pendidikan No. 1, Kompleks Perkantoran Pemerintah Provinsi', 'label' => 'Alamat Instansi', 'grup' => 'instansi'],
            ['key' => 'instansi_kontak', 'value' => 'Telepon (0435) 821000 | Laman: bpmp.kemdikbud.go.id | Pos-el: bpmp@kemdikbud.go.id', 'label' => 'Kontak & Laman Instansi', 'grup' => 'instansi'],
            ['key' => 'instansi_kota', 'value' => 'Kota Tempat Kedudukan', 'label' => 'Kota Penandatanganan Laporan', 'grup' => 'instansi'],

            ['key' => 'pengesahan_judul', 'value' => 'LEMBAR PENGESAHAN LAPORAN KEGIATAN', 'label' => 'Judul Halaman Lembar Pengesahan', 'grup' => 'pdf'],
            ['key' => 'pengesahan_catatan', 'value' => 'Dokumen ini telah diperiksa secara berjenjang melalui Sistem Pengelolaan Berkas BPMP.', 'label' => 'Catatan Bawah Lembar Pengesahan', 'grup' => 'pdf'],
            ['key' => 'pdf_margin_top', 'value' => '25mm', 'label' => 'Margin Atas PDF', 'grup' => 'pdf'],
            ['key' => 'pdf_margin_right', 'value' => '25mm', 'label' => 'Margin Kanan PDF', 'grup' => 'pdf'],
            ['key' => 'pdf_margin_bottom', 'value' => '25mm', 'label' => 'Margin Bawah PDF', 'grup' => 'pdf'],
            ['key' => 'pdf_margin_left', 'value' => '30mm', 'label' => 'Margin Kiri PDF', 'grup' => 'pdf'],
            ['key' => 'pdf_font_size', 'value' => '11pt', 'label' => 'Ukuran Huruf Isi PDF', 'grup' => 'pdf'],

            ['key' => 'pola_kode_berkas', 'value' => '{INSTANSI}/{KATEGORI}/{TAHUN}/{BULAN}/{URUT}', 'label' => 'Pola Kode Berkas Otomatis', 'grup' => 'penamaan'],
            ['key' => 'pola_nama_file', 'value' => '{INSTANSI}_{KATEGORI}_{JUDUL}_{TAHUN}-{BULAN}_{URUT}', 'label' => 'Pola Nama File Sistem', 'grup' => 'penamaan'],

            ['key' => 'mail_sender_name', 'value' => 'BPMP Arsip & Laporan', 'label' => 'Nama Pengirim Email Notifikasi', 'grup' => 'email'],
            ['key' => 'mail_sender_address', 'value' => 'noreply@bpmp.go.id', 'label' => 'Alamat Email Pengirim', 'grup' => 'email'],
        ];

        foreach ($items as $item) {
            Konfigurasi::updateOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'label' => $item['label'],
                    'grup' => $item['grup'],
                ]
            );
        }

        Konfigurasi::clearCache();
    }
}
