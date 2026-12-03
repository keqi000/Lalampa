<?php

return [
    'kode_instansi' => env('BPMP_KODE_INSTANSI', 'BPMP'),
    'nama_instansi' => env('BPMP_NAMA_INSTANSI', 'Balai Penjaminan Mutu Pendidikan'),

    'max_upload_kb' => 10240,

    'roles' => [
        'pembuat' => 'Pembuat Laporan / Staf',
        'spi' => 'Satuan Pengawas Internal (SPI)',
        'kasubag' => 'Kepala Subbagian (Kasubag)',
        'kepala_bpmp' => 'Kepala BPMP',
        'admin' => 'Administrator Sistem',
    ],

    'jenis_laporan' => [
        'Laporan Kegiatan',
        'Laporan Rapat Koordinasi',
        'Laporan Monitoring dan Evaluasi',
        'Laporan Bimbingan Teknis',
        'Laporan Perjalanan Dinas',
        'Laporan Lainnya',
    ],

    'jenis_lampiran_laporan' => [
        'rapat_rutin' => 'Lampiran Rapat Rutin',
        'rapat_tidak_rutin' => 'Lampiran Rapat Tidak Rutin',
        'monev' => 'Lampiran Monev',
        'biodata' => 'Lampiran Biodata Peserta',
        'dokumen' => 'Lampiran Dokumen Upload',
    ],

    'jenis_dokumen_lampiran' => [
        'spd' => 'Surat Perjalanan Dinas (SPD)',
        'spt' => 'Surat Perintah Tugas (SPT)',
        'undangan' => 'Surat Undangan',
        'daftar_hadir' => 'Daftar Hadir (Hasil Scan)',
        'dokumentasi' => 'Dokumentasi Kegiatan',
        'lainnya' => 'Dokumen Pendukung Lainnya',
    ],

    'pdf' => [
        'paper' => 'a4',
        'orientation' => 'portrait',
        'margin_top' => '25mm',
        'margin_right' => '25mm',
        'margin_bottom' => '25mm',
        'margin_left' => '30mm',
        'font_family' => 'DejaVu Serif',
        'font_size' => '11pt',
        'line_height' => '1.5',
    ],
];
