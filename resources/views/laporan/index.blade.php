@extends('layouts.app')

@section('title', 'Daftar Laporan')
@section('breadcrumb', 'Laporan')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Laporan Terstandar BPMP</h1>
            <p class="mt-1 text-sm text-[#475569]">Susun laporan kegiatan melalui formulir terstruktur agar Lembar Pengesahan dan format PDF seragam.</p>
        </div>
        @if(auth()->user()->role === 'pembuat')
            <a href="{{ route('laporan.create') }}" class="btn btn-primary shrink-0">Buat Laporan Baru</a>
        @endif
    </div>

    <form method="GET" action="{{ route('laporan.index') }}" data-ajax-filter="laporans" class="panel p-4 flex flex-col md:flex-row gap-3 items-stretch md:items-end">
        <div class="flex-1">
            <label for="q" class="block text-xs font-medium text-[#475569] mb-1">Cari Laporan</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Judul atau kode laporan..." class="input-field">
        </div>
        <div class="w-full md:w-52">
            <label for="status" class="block text-xs font-medium text-[#475569] mb-1">Status Persetujuan</label>
            <select id="status" name="status" class="input-field">
                <option value="">Semua Status</option>
                <option value="draft" @selected($status === 'draft')>Draft</option>
                <option value="revisi" @selected($status === 'revisi')>Perlu Revisi</option>
                <option value="menunggu_spi" @selected($status === 'menunggu_spi')>Menunggu SPI</option>
                <option value="menunggu_kasubag" @selected($status === 'menunggu_kasubag')>Menunggu Kasubag</option>
                <option value="menunggu_kepala" @selected($status === 'menunggu_kepala')>Menunggu Kepala BPMP</option>
                <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
            </select>
        </div>
        @if(auth()->user()->role !== 'pembuat')
            <div class="w-full md:w-44">
                <label for="scope" class="block text-xs font-medium text-[#475569] mb-1">Cakupan</label>
                <select id="scope" name="scope" class="input-field">
                    <option value="saya" @selected($scope === 'saya')>Laporan Saya</option>
                    <option value="semua" @selected($scope === 'semua')>Semua Pegawai</option>
                </select>
            </div>
        @endif
        <a href="{{ route('laporan.index') }}" data-filter-reset="laporans" class="btn btn-secondary">Reset Filter</a>
    </form>

    <div data-ajax-list="laporans" class="space-y-4">
    @if($laporans->isEmpty())
        <x-ui.empty-state
            title="Belum ada laporan yang tercatat"
            description="Buat laporan baru secara langsung atau pilih dari Panduan Kegiatan yang telah disetujui Kasubag."
            :actionLabel="auth()->user()->role === 'pembuat' ? 'Buat Laporan Pertama' : null"
            :actionUrl="auth()->user()->role === 'pembuat' ? route('laporan.create') : null"
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Laporan</th>
                            <th>Judul &amp; Panduan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporans as $lap)
                            <tr>
                                <td class="font-code text-xs text-[#1B4F72] font-medium whitespace-nowrap">{{ $lap->kode_laporan }}</td>
                                <td class="min-w-[240px]">
                                    <a href="{{ route('laporan.show', $lap) }}" class="font-medium text-sm text-[#0F172A] hover:text-[#1D6396] hover:underline">
                                        {{ $lap->judul }}
                                    </a>
                                    <p class="text-xs text-[#475569] mt-0.5">
                                        {{ $lap->jenis_laporan }} · {{ $lap->kategori?->nama }}
                                        @if($lap->panduan)
                                            · Panduan <span class="font-code">{{ $lap->panduan->kode_panduan }}</span>
                                        @endif
                                    </p>
                                    @if($lap->pending_biodata_count > 0)
                                        <a href="{{ route('laporan.lampiran.biodata', $lap) }}" class="inline-block mt-1 text-xs font-medium text-[#92400E] underline">
                                            {{ $lap->pending_biodata_count }} biodata peserta menunggu verifikasi
                                        </a>
                                    @endif
                                </td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">{{ $lap->tanggal_laporan->format('d/m/Y') }}</td>
                                <td><x-laporan.status-badge :status="$lap->status" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('laporan.show', $lap) }}" class="btn btn-secondary btn-sm">Detail</a>
                                        @can('update', $lap)
                                            <a href="{{ route('laporan.edit', $lap) }}" class="btn btn-primary btn-sm">Sunting</a>
                                        @else
                                            <a href="{{ route('laporan.pdf.download', $lap) }}" class="btn btn-secondary btn-sm">PDF</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <x-ui.pagination :paginator="$laporans" />
    </div>
</div>
@endsection
