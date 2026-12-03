@extends('layouts.admin')

@section('title', 'Monitor Semua Laporan')
@section('breadcrumb', 'Monitor Laporan')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Pemantauan Seluruh Laporan</h1>
        <p class="mt-1 text-sm text-[#475569]">Pantau posisi setiap laporan di tahap Draft, SPI, Kasubag, Kepala BPMP, hingga pengesahan final.</p>
    </div>

    <form method="GET" action="{{ route('admin.laporan.index') }}" data-ajax-filter="admin-laporans" class="panel p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
        <div class="flex-1">
            <label for="q" class="block text-xs font-medium text-[#475569] mb-1">Cari Laporan</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Kode atau judul laporan..." class="input-field">
        </div>
        <div class="w-full sm:w-52">
            <label for="status" class="block text-xs font-medium text-[#475569] mb-1">Status</label>
            <select id="status" name="status" class="input-field">
                <option value="">Semua Status</option>
                @foreach(['draft' => 'Draft', 'menunggu_spi' => 'Menunggu SPI', 'menunggu_kasubag' => 'Menunggu Kasubag', 'menunggu_kepala' => 'Menunggu Kepala BPMP', 'disetujui' => 'Disetujui', 'revisi' => 'Perlu Revisi', 'ditolak' => 'Ditolak'] as $k => $v)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <a href="{{ route('admin.laporan.index') }}" data-filter-reset="admin-laporans" class="btn btn-secondary">Reset Filter</a>
    </form>

    <div data-ajax-list="admin-laporans" class="space-y-4">
    @if($laporans->isEmpty())
        <x-ui.empty-state
            title="Tidak ada data laporan"
            description="Laporan yang dibuat oleh pegawai akan muncul pada daftar monitoring ini."
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Laporan</th>
                            <th>Judul &amp; Pembuat</th>
                            <th>Checklist SPI</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporans as $lap)
                            @php
                                $spi = $lap->persetujuans->where('tahap', 1)->sortByDesc('reviewed_at')->first();
                                $spiTotal = $spi ? $spi->instrumenResults->count() : 0;
                                $spiPass = $spi ? $spi->instrumenResults->where('is_lengkap', true)->count() : 0;
                            @endphp
                            <tr>
                                <td class="font-code text-xs text-[#1B4F72] whitespace-nowrap">{{ $lap->kode_laporan }}</td>
                                <td>
                                    <p class="text-sm font-medium text-[#0F172A]">{{ $lap->judul }}</p>
                                    <p class="text-xs text-[#475569]">{{ $lap->pembuat?->name }} · {{ $lap->kategori?->nama }}</p>
                                </td>
                                <td class="font-code text-xs text-[#334155] whitespace-nowrap">
                                    {{ $spiTotal > 0 ? "{$spiPass}/{$spiTotal} lengkap" : 'Belum dinilai' }}
                                </td>
                                <td><x-laporan.status-badge :status="$lap->status" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('laporan.show', $lap) }}" class="btn btn-secondary btn-sm">Detail</a>
                                    <a href="{{ route('laporan.pdf.preview', $lap) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">PDF</a>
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
