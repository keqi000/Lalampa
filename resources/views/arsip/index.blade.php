@extends('layouts.app')

@section('title', 'Arsip Berkas')
@section('breadcrumb', 'Arsip Berkas')

@section('content')
@php
    $bulanNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Repositori Arsip Berkas BPMP</h1>
            <p class="mt-1 text-sm text-[#475569]">Pencarian terstruktur berkas internal dan laporan resmi dengan kode penamaan standar.</p>
        </div>
        <a href="{{ route('arsip.create') }}" class="btn btn-primary shrink-0">Unggah Berkas Arsip</a>
    </div>

    <form method="GET" action="{{ route('arsip.index') }}" class="panel p-4 space-y-3" aria-label="Pencarian dan filter arsip">
        <div class="flex flex-col sm:flex-row gap-2.5">
            <div class="flex-1">
                <label for="q" class="sr-only">Kata kunci arsip</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari judul, kode berkas, deskripsi, atau nama file sistem..." class="input-field">
            </div>
            <button type="submit" class="btn btn-primary">Cari Arsip</button>
            @if(array_filter($filters))
                <a href="{{ route('arsip.index') }}" class="btn btn-secondary">Reset Filter</a>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <div>
                <label for="kategori_id" class="block text-xs font-medium text-[#475569] mb-1">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="input-field text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected((string) ($filters['kategori_id'] ?? '') === (string) $kat->id)>
                            {{ $kat->parent ? '  ' . $kat->parent->nama . ' / ' : '' }}{{ $kat->nama }} ({{ $kat->kode }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tahun" class="block text-xs font-medium text-[#475569] mb-1">Tahun</label>
                <select id="tahun" name="tahun" class="input-field text-sm">
                    <option value="">Semua Tahun</option>
                    @foreach($tahunOptions as $thn)
                        <option value="{{ $thn }}" @selected((string) ($filters['tahun'] ?? '') === (string) $thn)>{{ $thn }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bulan" class="block text-xs font-medium text-[#475569] mb-1">Bulan</label>
                <select id="bulan" name="bulan" class="input-field text-sm">
                    <option value="">Semua Bulan</option>
                    @foreach($bulanNames as $num => $label)
                        <option value="{{ $num }}" @selected((string) ($filters['bulan'] ?? '') === (string) $num)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ext" class="block text-xs font-medium text-[#475569] mb-1">Tipe Berkas</label>
                <select id="ext" name="ext" class="input-field text-sm">
                    <option value="">Semua Tipe</option>
                    @foreach(['pdf' => 'PDF', 'docx' => 'DOCX', 'xlsx' => 'XLSX', 'pptx' => 'PPTX'] as $extVal => $extLabel)
                        <option value="{{ $extVal }}" @selected(($filters['ext'] ?? '') === $extVal)>{{ $extLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="sort" class="block text-xs font-medium text-[#475569] mb-1">Urutkan</label>
                <select id="sort" name="sort" class="input-field text-sm">
                    <option value="terbaru" @selected(($filters['sort'] ?? 'terbaru') === 'terbaru')>Terbaru Diarsipkan</option>
                    <option value="nama_asc" @selected(($filters['sort'] ?? '') === 'nama_asc')>Judul A sampai Z</option>
                    <option value="populer" @selected(($filters['sort'] ?? '') === 'populer')>Paling Sering Diunduh</option>
                </select>
            </div>
        </div>
    </form>

    @if($arsips->isEmpty())
        @if(array_filter($filters))
            <x-ui.empty-state
                title="Tidak ada arsip yang sesuai filter"
                description="Coba ubah kata kunci pencarian atau bersihkan filter kategori dan periode untuk menampilkan seluruh berkas."
                actionLabel="Reset Semua Filter"
                :actionUrl="route('arsip.index')"
            />
        @else
            <x-ui.empty-state
                title="Repositori arsip masih kosong"
                description="Unggah berkas surat, dokumen administrasi, atau sahkan laporan kegiatan agar tersimpan terstruktur di sini."
                actionLabel="Unggah Berkas Pertama"
                :actionUrl="route('arsip.create')"
            />
        @endif
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Berkas</th>
                            <th>Judul &amp; Nama Sistem</th>
                            <th>Kategori</th>
                            <th>Periode</th>
                            <th>Ukuran</th>
                            <th>Unduhan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($arsips as $arsip)
                            <tr>
                                <td class="font-code text-xs whitespace-nowrap text-[#1B4F72] font-medium">
                                    {{ $arsip->kode_berkas }}
                                </td>
                                <td class="min-w-[240px]">
                                    <a href="{{ route('arsip.show', $arsip) }}" class="font-medium text-sm text-[#0F172A] hover:text-[#1D6396] hover:underline">
                                        {{ $arsip->judul }}
                                    </a>
                                    <p class="font-code text-xs text-[#475569] mt-0.5 break-all">{{ $arsip->file_name_sistem }}</p>
                                    @if($arsip->laporan_id)
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded-[4px] bg-[#F0FDF4] border border-[#BBF7D0] text-[11px] font-medium text-[#166534]">
                                            Arsip Resmi Laporan
                                        </span>
                                    @endif
                                </td>
                                <td class="text-xs text-[#334155] whitespace-nowrap">{{ $arsip->kategori?->nama }}</td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">
                                    {{ str_pad((string) $arsip->bulan, 2, '0', STR_PAD_LEFT) }}/{{ $arsip->tahun }}
                                </td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">
                                    {{ strtoupper($arsip->extension()) }} · {{ $arsip->formattedSize() }}
                                </td>
                                <td class="font-code text-xs text-[#475569]">{{ $arsip->download_count }}x</td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('arsip.show', $arsip) }}" class="btn btn-secondary btn-sm">Detail</a>
                                        <a href="{{ route('arsip.download', $arsip) }}" class="btn btn-primary btn-sm">Unduh</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $arsips->links() }}</div>
    @endif
</div>
@endsection
