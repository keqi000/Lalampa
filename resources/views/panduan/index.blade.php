@extends('layouts.app')

@section('title', 'Panduan Kegiatan Pra-Kegiatan')
@section('breadcrumb', 'Panduan Kegiatan')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Panduan Pra-Kegiatan</h1>
            <p class="mt-1 text-sm text-[#475569]">Unggah panduan sebelum kegiatan dimulai. Panduan yang disetujui Kasubag otomatis tersedia sebagai lampiran laporan.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            @if(auth()->user()->role === 'kasubag')
                <a href="{{ route('panduan.verifikasi.index') }}" class="btn btn-secondary">Antrian Verifikasi Kasubag</a>
            @endif
            @if(auth()->user()->role === 'pembuat')
                <a href="{{ route('panduan.create') }}" class="btn btn-primary">Unggah Panduan Baru</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('panduan.index') }}" data-ajax-filter="panduans" class="panel p-4 flex flex-col md:flex-row gap-3 items-stretch md:items-end">
        <div class="flex-1">
            <label for="q" class="block text-xs font-medium text-[#475569] mb-1">Cari Panduan</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Judul kegiatan atau kode panduan..." class="input-field">
        </div>
        <div class="w-full md:w-48">
            <label for="status" class="block text-xs font-medium text-[#475569] mb-1">Status Verifikasi</label>
            <select id="status" name="status" class="input-field">
                <option value="">Semua Status</option>
                <option value="menunggu_kasubag" @selected($status === 'menunggu_kasubag')>Menunggu Kasubag</option>
                <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                <option value="revisi" @selected($status === 'revisi')>Perlu Revisi</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
            </select>
        </div>
        <div class="w-full md:w-44">
            <label for="scope" class="block text-xs font-medium text-[#475569] mb-1">Cakupan</label>
            <select id="scope" name="scope" class="input-field">
                <option value="saya" @selected($scope === 'saya')>Panduan Saya</option>
                <option value="semua" @selected($scope === 'semua')>Semua Pegawai</option>
            </select>
        </div>
        <a href="{{ route('panduan.index') }}" data-filter-reset="panduans" class="btn btn-secondary">Reset Filter</a>
    </form>

    <div data-ajax-list="panduans" class="space-y-4">
    @if($panduans->isEmpty())
        <x-ui.empty-state
            title="Belum ada panduan kegiatan"
            description="Mulai tahapan pra-kegiatan dengan mengunggah dokumen panduan untuk diverifikasi oleh Kasubag."
            :actionLabel="auth()->user()->role === 'pembuat' ? 'Unggah Panduan Pertama' : null"
            :actionUrl="auth()->user()->role === 'pembuat' ? route('panduan.create') : null"
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Panduan</th>
                            <th>Judul Kegiatan</th>
                            <th>Jadwal Pelaksanaan</th>
                            <th>Pengaju</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($panduans as $panduan)
                            <tr>
                                <td class="font-code text-xs text-[#1B4F72] font-medium whitespace-nowrap">{{ $panduan->kode_panduan }}</td>
                                <td class="min-w-[230px]">
                                    <a href="{{ route('panduan.show', $panduan) }}" class="font-medium text-sm text-[#0F172A] hover:text-[#1D6396] hover:underline">
                                        {{ $panduan->judul_kegiatan }}
                                    </a>
                                    <p class="text-xs text-[#475569] mt-0.5">{{ $panduan->kategori?->nama }} · {{ $panduan->formattedSize() }}</p>
                                </td>
                                <td class="font-code text-xs text-[#334155] whitespace-nowrap">
                                    {{ $panduan->tanggal_mulai->format('d/m/Y') }} s.d. {{ $panduan->tanggal_selesai->format('d/m/Y') }}
                                </td>
                                <td class="text-xs text-[#334155]">{{ $panduan->pembuat?->name }}</td>
                                <td><x-laporan.status-badge :status="$panduan->status" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('panduan.show', $panduan) }}" class="btn btn-secondary btn-sm">Detail</a>
                                        @if($panduan->status === 'disetujui')
                                            <a href="{{ route('laporan.create', ['panduan_id' => $panduan->id]) }}" class="btn btn-primary btn-sm">
                                                Buat Laporan
                                            </a>
                                        @elseif(auth()->user()->can('update', $panduan))
                                            <a href="{{ route('panduan.edit', $panduan) }}" class="btn btn-secondary btn-sm">Perbarui</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <x-ui.pagination :paginator="$panduans" />
    </div>
</div>
@endsection
