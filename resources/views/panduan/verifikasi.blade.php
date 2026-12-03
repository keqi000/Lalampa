@extends('layouts.app')

@section('title', 'Verifikasi Panduan Kasubag')
@section('breadcrumb', 'Persetujuan / Verifikasi Panduan')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule">
        <p class="text-xs font-semibold uppercase tracking-wider text-[#1B4F72]">Khusus Kepala Subbagian</p>
        <h1 class="page-title mt-1">Antrian Verifikasi Panduan Pra-Kegiatan</h1>
        <p class="mt-1 text-sm text-[#475569]">Setujui panduan agar dapat digunakan sebagai lampiran otomatis pada laporan pasca-kegiatan.</p>
    </div>

    <div class="flex items-center gap-2 border-b border-[#E2E8F0]">
        <a href="{{ route('panduan.verifikasi.index', ['tab' => 'menunggu']) }}"
           data-ajax-filter-link="panduan-verifikasi" data-filter-tab-group="verifikasi-panduan" data-filter-tab-query="tab" data-filter-tab-default="menunggu" data-filter-tab-value="menunggu"
           class="px-4 py-2.5 text-sm font-medium border-b-2 {{ $tab === 'menunggu' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]' }}">
            Menunggu Verifikasi ({{ $menungguCount }})
        </a>
        <a href="{{ route('panduan.verifikasi.index', ['tab' => 'riwayat']) }}"
           data-ajax-filter-link="panduan-verifikasi" data-filter-tab-group="verifikasi-panduan" data-filter-tab-query="tab" data-filter-tab-default="menunggu" data-filter-tab-value="riwayat"
           class="px-4 py-2.5 text-sm font-medium border-b-2 {{ $tab !== 'menunggu' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]' }}">
            Riwayat Verifikasi ({{ $riwayatCount }})
        </a>
    </div>

    <div data-ajax-list="panduan-verifikasi" class="space-y-4">
    @if($panduans->isEmpty())
        <x-ui.empty-state
            :title="$tab === 'menunggu' ? 'Tidak ada panduan yang menunggu verifikasi' : 'Belum ada riwayat verifikasi panduan'"
            description="Panduan baru yang diunggah pegawai akan otomatis muncul pada antrian ini."
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Panduan</th>
                            <th>Judul Kegiatan</th>
                            <th>Jadwal</th>
                            <th>Pengaju</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($panduans as $panduan)
                            <tr>
                                <td class="font-code text-xs text-[#1B4F72] font-medium whitespace-nowrap">{{ $panduan->kode_panduan }}</td>
                                <td>
                                    <p class="font-medium text-sm text-[#0F172A]">{{ $panduan->judul_kegiatan }}</p>
                                    <p class="text-xs text-[#475569]">{{ $panduan->kategori?->nama }}</p>
                                </td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">
                                    {{ $panduan->tanggal_mulai->format('d/m/Y') }} s.d. {{ $panduan->tanggal_selesai->format('d/m/Y') }}
                                </td>
                                <td class="text-sm text-[#334155]">{{ $panduan->pembuat?->name }}</td>
                                <td><x-laporan.status-badge :status="$panduan->status" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('panduan.show', $panduan) }}" class="btn {{ $panduan->status === 'menunggu_kasubag' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                                        {{ $panduan->status === 'menunggu_kasubag' ? 'Periksa & Verifikasi' : 'Lihat Detail' }}
                                    </a>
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
