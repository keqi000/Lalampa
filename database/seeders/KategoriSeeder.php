<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $parents = [
            ['nama' => 'Arsip Umum & Persuratan', 'kode' => 'ARK', 'slug' => 'arsip-umum-persuratan', 'deskripsi' => 'Surat masuk, surat keluar, surat edaran, dan arsip administrasi umum.', 'urutan' => 1, 'untuk_laporan' => false],
            ['nama' => 'Panduan Kegiatan', 'kode' => 'PND', 'slug' => 'panduan-kegiatan', 'deskripsi' => 'Dokumen panduan pelaksanaan kegiatan sebelum acara dimulai.', 'urutan' => 2, 'untuk_laporan' => false],
            ['nama' => 'Laporan Kegiatan', 'kode' => 'LAP', 'slug' => 'laporan-kegiatan', 'deskripsi' => 'Laporan resmi pelaksanaan kegiatan, bimbingan teknis, dan workshop.', 'urutan' => 3, 'untuk_laporan' => true],
            ['nama' => 'Monitoring & Evaluasi', 'kode' => 'MONEV', 'slug' => 'monitoring-evaluasi', 'deskripsi' => 'Dokumen pemantauan dan evaluasi penjaminan mutu pendidikan.', 'urutan' => 4, 'untuk_laporan' => true],
            ['nama' => 'Rapat & Koordinasi', 'kode' => 'RPT', 'slug' => 'rapat-koordinasi', 'deskripsi' => 'Berita acara rapat rutin, rapat pimpinan, dan koordinasi lintas unit.', 'urutan' => 5, 'untuk_laporan' => true],
            ['nama' => 'Keuangan & Perjalanan Dinas', 'kode' => 'KEU', 'slug' => 'keuangan-perjalanan-dinas', 'deskripsi' => 'Dokumen SPD, SPT, dan pertanggungjawaban perjalanan dinas.', 'urutan' => 6, 'untuk_laporan' => false],
        ];

        $map = [];
        foreach ($parents as $item) {
            $kategori = Kategori::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'slug' => $item['slug'],
                    'deskripsi' => $item['deskripsi'],
                    'parent_id' => null,
                    'urutan' => $item['urutan'],
                    'untuk_laporan' => $item['untuk_laporan'],
                ]
            );
            $map[$item['kode']] = $kategori->id;
        }

        $children = [
            ['nama' => 'Surat Edaran', 'kode' => 'ARK-SE', 'slug' => 'surat-edaran', 'parent' => 'ARK', 'urutan' => 1],
            ['nama' => 'Surat Keputusan', 'kode' => 'ARK-SK', 'slug' => 'surat-keputusan', 'parent' => 'ARK', 'urutan' => 2],
            ['nama' => 'Laporan Bimbingan Teknis', 'kode' => 'LAP-BT', 'slug' => 'laporan-bimtek', 'parent' => 'LAP', 'urutan' => 1],
            ['nama' => 'Laporan Pendampingan Satuan Pendidikan', 'kode' => 'LAP-SP', 'slug' => 'laporan-pendampingan-sp', 'parent' => 'LAP', 'urutan' => 2],
            ['nama' => 'Monev Mutu Daerah', 'kode' => 'MNV-MD', 'slug' => 'monev-mutu-daerah', 'parent' => 'MONEV', 'urutan' => 1],
        ];

        foreach ($children as $child) {
            Kategori::updateOrCreate(
                ['kode' => $child['kode']],
                [
                    'nama' => $child['nama'],
                    'slug' => $child['slug'],
                    'deskripsi' => null,
                    'parent_id' => $map[$child['parent']],
                    'urutan' => $child['urutan'],
                    'untuk_laporan' => in_array($child['parent'], ['LAP', 'MONEV', 'RPT'], true),
                ]
            );
        }
    }
}
