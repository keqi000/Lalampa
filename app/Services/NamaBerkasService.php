<?php

namespace App\Services;

use App\Models\Arsip;
use App\Models\Kategori;
use App\Models\Konfigurasi;
use App\Models\LampiranDokumen;
use App\Models\LampiranMonev;
use App\Models\LampiranRapat;
use App\Models\Laporan;
use App\Models\Panduan;
use Illuminate\Support\Str;

class NamaBerkasService
{
    public function instansiKode(): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) Konfigurasi::getValue('instansi_kode', config('bpmp.kode_instansi', 'BPMP')))) ?: 'BPMP';
    }

    public function formatJudulSingkat(string $judul): string
    {
        $clean = preg_replace('/[^A-Za-z0-9\s]/', ' ', Str::ascii($judul)) ?? '';
        $words = preg_split('/\s+/', trim($clean)) ?: [];
        $pascal = implode('', array_map(fn (string $w) => ucfirst(strtolower($w)), array_slice($words, 0, 5)));

        return substr($pascal !== '' ? $pascal : 'Dokumen', 0, 36);
    }

    public function generateArsipNaming(Kategori $kategori, string $judul, int $tahun, int $bulan, string $extension): array
    {
        $bulanPad = str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        $count = Arsip::withTrashed()
            ->where('kategori_id', $kategori->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->count() + 1;

        do {
            $urut = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $kode = $this->applyKodePattern($kategori->kode, $tahun, $bulanPad, $urut);
            $count++;
        } while (Arsip::withTrashed()->where('kode_berkas', $kode)->exists());

        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension)) ?: 'pdf';
        $fileName = $this->applyFilePattern($kategori->kode, $judul, $tahun, $bulanPad, $urut, $ext);

        return [
            'kode_berkas' => $kode,
            'file_name_sistem' => $fileName,
        ];
    }

    public function generatePanduanNaming(string $judulKegiatan, int $tahun, int $bulan, string $extension): array
    {
        $bulanPad = str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        $count = Panduan::withTrashed()
            ->whereYear('created_at', $tahun)
            ->whereMonth('created_at', $bulan)
            ->count() + 1;

        do {
            $urut = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $kode = $this->applyKodePattern('PND', $tahun, $bulanPad, $urut);
            $count++;
        } while (Panduan::withTrashed()->where('kode_panduan', $kode)->exists());

        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension)) ?: 'pdf';
        $fileName = $this->applyFilePattern('PND', $judulKegiatan, $tahun, $bulanPad, $urut, $ext);

        return [
            'kode_panduan' => $kode,
            'file_name_sistem' => $fileName,
        ];
    }

    public function generateKodeLaporan(Kategori $kategori, int $tahun, int $bulan): string
    {
        $bulanPad = str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        $count = Laporan::withTrashed()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->count() + 1;

        do {
            $urut = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $kode = $this->applyKodePattern($kategori->kode ?: 'LAP', $tahun, $bulanPad, $urut);
            $count++;
        } while (Laporan::withTrashed()->where('kode_laporan', $kode)->exists());

        return $kode;
    }

    public function generateLaporanPdfFileName(Laporan $laporan): string
    {
        $bulanPad = str_pad((string) $laporan->bulan, 2, '0', STR_PAD_LEFT);
        $parts = explode('/', $laporan->kode_laporan);
        $urut = end($parts) ?: str_pad((string) $laporan->id, 3, '0', STR_PAD_LEFT);
        $katKode = $laporan->kategori?->kode ?: 'LAP';

        return $this->applyFilePattern($katKode, $laporan->judul, $laporan->tahun, $bulanPad, $urut, 'pdf');
    }

    public function generateLampiranRapatKode(Laporan $laporan, string $jenis): string
    {
        $prefix = $jenis === 'rutin' ? 'RR' : 'RTR';
        $count = LampiranRapat::where('laporan_id', $laporan->id)->where('jenis', $jenis)->count() + 1;

        return sprintf('%s/%s-%02d', $laporan->kode_laporan, $prefix, $count);
    }

    public function generateLampiranMonevKode(Laporan $laporan): string
    {
        $count = LampiranMonev::where('laporan_id', $laporan->id)->count() + 1;

        return sprintf('%s/MNV-%02d', $laporan->kode_laporan, $count);
    }

    public function generateLampiranDokumenFileName(Laporan $laporan, string $jenisDokumen, string $judulDokumen, string $extension): string
    {
        $instansi = $this->instansiKode();
        $jenisKode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $jenisDokumen)) ?: 'DOK';
        $judulSingkat = $this->formatJudulSingkat($judulDokumen);
        $bulanPad = str_pad((string) $laporan->bulan, 2, '0', STR_PAD_LEFT);
        $count = LampiranDokumen::withTrashed()->where('laporan_id', $laporan->id)->count() + 1;
        $urut = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $extension)) ?: 'pdf';

        return "{$instansi}_LAMP_{$jenisKode}_{$judulSingkat}_{$laporan->tahun}-{$bulanPad}_{$urut}.{$ext}";
    }

    private function applyKodePattern(string $kategoriKode, int $tahun, string $bulanPad, string $urut): string
    {
        $pattern = Konfigurasi::getValue('pola_kode_berkas', '{INSTANSI}/{KATEGORI}/{TAHUN}/{BULAN}/{URUT}')
            ?: '{INSTANSI}/{KATEGORI}/{TAHUN}/{BULAN}/{URUT}';

        return strtr($pattern, [
            '{INSTANSI}' => $this->instansiKode(),
            '{KATEGORI}' => strtoupper($kategoriKode),
            '{TAHUN}' => (string) $tahun,
            '{BULAN}' => $bulanPad,
            '{URUT}' => $urut,
        ]);
    }

    private function applyFilePattern(string $kategoriKode, string $judul, int $tahun, string $bulanPad, string $urut, string $ext): string
    {
        $pattern = Konfigurasi::getValue('pola_nama_file', '{INSTANSI}_{KATEGORI}_{JUDUL}_{TAHUN}-{BULAN}_{URUT}')
            ?: '{INSTANSI}_{KATEGORI}_{JUDUL}_{TAHUN}-{BULAN}_{URUT}';

        $base = strtr($pattern, [
            '{INSTANSI}' => $this->instansiKode(),
            '{KATEGORI}' => strtoupper($kategoriKode),
            '{JUDUL}' => $this->formatJudulSingkat($judul),
            '{TAHUN}' => (string) $tahun,
            '{BULAN}' => $bulanPad,
            '{URUT}' => $urut,
        ]);

        return "{$base}.{$ext}";
    }
}
