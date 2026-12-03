@extends('layouts.app')

@section('title', 'Antrian Persetujuan Laporan')
@section('breadcrumb', 'Persetujuan / Antrian Laporan')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule">
        <p class="text-xs font-semibold uppercase tracking-wider text-[#1B4F72]">{{ auth()->user()->roleLabel() }}</p>
        <h1 class="page-title mt-1">Antrian Telaah &amp; Persetujuan Laporan</h1>
        <p class="mt-1 text-sm text-[#475569]">Periksa kelengkapan isi laporan, lampiran, dan status verifikasi secara berjenjang.</p>
    </div>

    <div class="flex items-center gap-2 border-b border-[#E2E8F0]">
        <a href="{{ route('persetujuan.index', ['tab' => 'antrian']) }}"
           data-ajax-filter-link="persetujuan-laporans" data-filter-tab-group="persetujuan" data-filter-tab-query="tab" data-filter-tab-default="antrian" data-filter-tab-value="antrian"
           class="px-4 py-2.5 text-sm font-medium border-b-2 {{ $tab === 'antrian' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]' }}">
            Menunggu Review ({{ $antrianCount }})
        </a>
        <a href="{{ route('persetujuan.index', ['tab' => 'riwayat']) }}"
           data-ajax-filter-link="persetujuan-laporans" data-filter-tab-group="persetujuan" data-filter-tab-query="tab" data-filter-tab-default="antrian" data-filter-tab-value="riwayat"
           class="px-4 py-2.5 text-sm font-medium border-b-2 {{ $tab !== 'antrian' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]' }}">
            Riwayat Telaah Saya
        </a>
    </div>

    <div data-ajax-list="persetujuan-laporans" class="space-y-4">
    @if($laporans->isEmpty())
        <x-ui.empty-state
            :title="$tab === 'antrian' ? 'Tidak ada laporan menunggu review Anda' : 'Belum ada riwayat telaah'"
            description="Laporan yang masuk ke tahap persetujuan peran Anda akan tampil secara kronologis pada tabel ini."
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Laporan</th>
                            <th>Judul &amp; Kategori</th>
                            <th>Pembuat</th>
                            <th>Tanggal Kirim</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporans as $lap)
                            <tr>
                                <td class="font-code text-xs text-[#1B4F72] font-medium whitespace-nowrap">{{ $lap->kode_laporan }}</td>
                                <td class="min-w-[230px]">
                                    <p class="font-medium text-sm text-[#0F172A]">{{ $lap->judul }}</p>
                                    <p class="text-xs text-[#475569]">{{ $lap->kategori?->nama }} · {{ $lap->lampiran_dokumens_count }} dokumen pendukung</p>
                                </td>
                                <td class="text-sm text-[#334155]">{{ $lap->pembuat?->name }}</td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">{{ $lap->submitted_at?->format('d/m/Y H:i') ?: '-' }}</td>
                                <td><x-laporan.status-badge :status="$lap->status" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('persetujuan.show', $lap) }}" class="btn {{ auth()->user()->can('review', $lap) ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                                        {{ auth()->user()->can('review', $lap) ? 'Telaah Laporan' : 'Lihat Detail' }}
                                    </a>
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
