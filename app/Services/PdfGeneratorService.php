<?php

namespace App\Services;

use App\Models\Konfigurasi;
use App\Models\LampiranType;
use App\Models\Laporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\Storage;

class PdfGeneratorService
{
    public function __construct(
        private NamaBerkasService $namaBerkasService,
        private BiodataLinkService $biodataLinkService
    ) {}

    public function build(Laporan $laporan): DomPdfInstance
    {
        $laporan->loadMissing([
            'pembuat',
            'kategori.parent',
            'panduan.verifikator',
            'lampiranRapats',
            'lampiranMonevs',
            'lampiranBiodataDisetujui',
            'lampiranDokumens',
            'lampiranEntries.type',
            'persetujuans.reviewer',
        ]);
        $biodataType = LampiranType::where('slug', 'biodata')->firstOrFail();

        $konfig = [
            'kementerian' => Konfigurasi::getValue('instansi_kementerian', 'KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH'),
            'instansi' => Konfigurasi::getValue('instansi_nama', config('bpmp.nama_instansi')),
            'alamat' => Konfigurasi::getValue('instansi_alamat', ''),
            'kontak' => Konfigurasi::getValue('instansi_kontak', ''),
            'kota' => Konfigurasi::getValue('instansi_kota', 'Indonesia'),
            'pengesahan_judul' => Konfigurasi::getValue('pengesahan_judul', 'LEMBAR PENGESAHAN LAPORAN KEGIATAN'),
            'pengesahan_catatan' => Konfigurasi::getValue('pengesahan_catatan', ''),
            'margin_top' => Konfigurasi::getValue('pdf_margin_top', config('bpmp.pdf.margin_top')),
            'margin_right' => Konfigurasi::getValue('pdf_margin_right', config('bpmp.pdf.margin_right')),
            'margin_bottom' => Konfigurasi::getValue('pdf_margin_bottom', config('bpmp.pdf.margin_bottom')),
            'margin_left' => Konfigurasi::getValue('pdf_margin_left', config('bpmp.pdf.margin_left')),
            'font_size' => Konfigurasi::getValue('pdf_font_size', config('bpmp.pdf.font_size')),
        ];

        $approvalSpi = $laporan->latestApprovalByStage(1);
        $approvalKasubag = $laporan->latestApprovalByStage(2);
        $approvalKepala = $laporan->latestApprovalByStage(3);

        $verifyText = sprintf(
            'BPMP|%s|%s|%s',
            $laporan->kode_laporan,
            $laporan->status,
            $laporan->verificationCode()
        );
        $qrSvgBase64 = base64_encode($this->biodataLinkService->makeQrSvg($verifyText, 92));

        return Pdf::loadView('layouts.pdf', [
            'laporan' => $laporan,
            'biodataType' => $biodataType,
            'konfig' => $konfig,
            'approvalSpi' => $approvalSpi,
            'approvalKasubag' => $approvalKasubag,
            'approvalKepala' => $approvalKepala,
            'qrSvgBase64' => $qrSvgBase64,
        ])->setPaper(config('bpmp.pdf.paper', 'a4'), config('bpmp.pdf.orientation', 'portrait'));
    }

    public function storeFinalPdf(Laporan $laporan): array
    {
        $pdf = $this->build($laporan);
        $bytes = $pdf->output();
        $fileName = $this->namaBerkasService->generateLaporanPdfFileName($laporan);
        $relativePath = sprintf('%04d/%02d/%s', $laporan->tahun, $laporan->bulan, $fileName);

        Storage::disk('laporan_resmi')->put($relativePath, $bytes);

        return [
            'path' => $relativePath,
            'file_name' => $fileName,
            'bytes' => $bytes,
            'size' => strlen($bytes),
        ];
    }
}
