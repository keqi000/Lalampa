<?php

namespace Database\Seeders;

use App\Models\InstrumenReview;
use Illuminate\Database\Seeder;

class InstrumenReviewSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'kode' => 'INS-01',
                'pertanyaan_instrumen' => 'Kesesuaian format judul, identitas kegiatan, dan tanggal laporan',
                'deskripsi' => 'Memastikan judul kegiatan, jenis laporan, kategori, serta tanggal penandatanganan konsisten dan lengkap.',
                'wajib' => true,
                'urutan' => 1,
            ],
            [
                'kode' => 'INS-02',
                'pertanyaan_instrumen' => 'Kelengkapan dasar hukum dan kesesuaian regulasi',
                'deskripsi' => 'Dasar hukum mencantumkan surat tugas, DIPA, atau regulasi resmi yang relevan dengan pelaksanaan kegiatan.',
                'wajib' => true,
                'urutan' => 2,
            ],
            [
                'kode' => 'INS-03',
                'pertanyaan_instrumen' => 'Kejelasan tujuan, pelaksanaan, hasil, dan rekomendasi kegiatan',
                'deskripsi' => 'Uraian pendahuluan, tujuan, pelaksanaan, hasil, kesimpulan, dan saran tersusun sistematis dan faktual.',
                'wajib' => true,
                'urutan' => 3,
            ],
            [
                'kode' => 'INS-04',
                'pertanyaan_instrumen' => 'Kelengkapan Lembar Pengesahan beserta identitas pembuat laporan',
                'deskripsi' => 'Nama lengkap, NIP, jabatan, dan unit kerja pembuat laporan sudah sesuai untuk dicetak pada Lembar Pengesahan.',
                'wajib' => true,
                'urutan' => 4,
            ],
            [
                'kode' => 'INS-05',
                'pertanyaan_instrumen' => 'Kelengkapan lampiran Panduan Kegiatan yang telah diverifikasi Kasubag',
                'deskripsi' => 'Dokumen panduan pra-kegiatan tertaut dan berstatus disetujui oleh Kepala Subbagian.',
                'wajib' => true,
                'urutan' => 5,
            ],
            [
                'kode' => 'INS-06',
                'pertanyaan_instrumen' => 'Kelengkapan lampiran Rapat Rutin / Rapat Tidak Rutin',
                'deskripsi' => 'Berita acara rapat memuat agenda, notulen, daftar peserta inti, dan tindak lanjut apabila kegiatan menyertakan rapat.',
                'wajib' => false,
                'urutan' => 6,
            ],
            [
                'kode' => 'INS-07',
                'pertanyaan_instrumen' => 'Kelengkapan lampiran Monitoring & Evaluasi (Monev)',
                'deskripsi' => 'Tabel indikator target vs realisasi, analisis capaian, kendala, dan rekomendasi tersedia bila relevan.',
                'wajib' => false,
                'urutan' => 7,
            ],
            [
                'kode' => 'INS-08',
                'pertanyaan_instrumen' => 'Kelengkapan & status verifikasi biodata peserta kegiatan',
                'deskripsi' => 'Tidak terdapat isian biodata peserta eksternal yang masih menggantung pada status menunggu verifikasi.',
                'wajib' => true,
                'urutan' => 8,
            ],
            [
                'kode' => 'INS-09',
                'pertanyaan_instrumen' => 'Kelengkapan dokumen pendukung lampiran (SPD, SPT, daftar hadir, dokumentasi)',
                'deskripsi' => 'Dokumen scan SPD, SPT, undangan, daftar hadir, atau dokumentasi telah diunggah dengan nama dan kualitas terbaca.',
                'wajib' => false,
                'urutan' => 9,
            ],
        ];

        foreach ($items as $item) {
            InstrumenReview::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'pertanyaan_instrumen' => $item['pertanyaan_instrumen'],
                    'deskripsi' => $item['deskripsi'],
                    'wajib' => $item['wajib'],
                    'urutan' => $item['urutan'],
                    'is_active' => true,
                ]
            );
        }
    }
}
