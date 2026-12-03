@extends('layouts.app')

@section('title', 'Detail Arsip ' . $arsip->kode_berkas)
@section('breadcrumb', 'Arsip Laporan / ' . $arsip->kode_berkas)

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $arsip->kode_berkas }}</p>
            <h1 class="page-title mt-1">{{ $arsip->judul }}</h1>
            <p class="mt-1 text-xs text-[#475569] font-code break-all">{{ $arsip->file_name_sistem }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('arsip.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
            @if($fileReady)
                <a href="{{ route('arsip.download', $arsip) }}" class="btn btn-primary">Unduh Berkas</a>
            @endif
            @can('delete', $arsip)
                <form method="POST" action="{{ route('arsip.destroy', $arsip) }}" onsubmit="return confirm('Pindahkan berkas arsip ini ke tempat sampah?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline">Hapus Arsip</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-5 panel p-5 space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#475569]">Metadata Berkas</h2>
            <dl class="divide-y divide-[#E2E8F0] text-sm">
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Kategori</dt>
                    <dd class="font-medium text-right">{{ $arsip->kategori?->fullLabel() }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Periode</dt>
                    <dd class="font-code text-right">{{ str_pad((string) $arsip->bulan, 2, '0', STR_PAD_LEFT) }}/{{ $arsip->tahun }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Pengunggah</dt>
                    <dd class="font-medium text-right">{{ $arsip->user?->name }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Nama File Asli</dt>
                    <dd class="text-right break-all text-xs text-[#334155]">{{ $arsip->file_name_original }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Ukuran &amp; Tipe</dt>
                    <dd class="font-code text-xs text-right">{{ strtoupper($arsip->extension()) }} · {{ $arsip->formattedSize() }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Jumlah Unduhan</dt>
                    <dd class="font-code text-right">{{ $arsip->download_count }} kali</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Tanggal Diarsipkan</dt>
                    <dd class="font-code text-xs text-right">{{ $arsip->created_at->format('d/m/Y H:i') }}</dd>
                </div>
            </dl>

            @if($arsip->deskripsi)
                <div class="pt-3 border-t border-[#E2E8F0]">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#475569] mb-1">Deskripsi</h3>
                    <p class="text-sm text-[#334155] whitespace-pre-line">{{ $arsip->deskripsi }}</p>
                </div>
            @endif

            @if($arsip->laporan)
                <div class="pt-3 border-t border-[#E2E8F0]">
                    <p class="text-xs text-[#475569]">Terkait Laporan Resmi:</p>
                    <a href="{{ route('laporan.show', $arsip->laporan) }}" class="link-action text-sm">
                        {{ $arsip->laporan->kode_laporan }} ({{ $arsip->laporan->judul }})
                    </a>
                </div>
            @endif
        </section>

        <section class="lg:col-span-7 panel overflow-hidden flex flex-col">
            <div class="px-5 py-3.5 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-[#0F172A]">Pratinjau Dokumen</h2>
                @if($fileReady && $arsip->isPdf())
                    <a href="{{ route('arsip.preview', $arsip) }}" target="_blank" rel="noopener" class="text-xs link-action">Buka di tab baru</a>
                @endif
            </div>

            @if(! $fileReady)
                <div class="p-8 text-center text-sm text-[#991B1B]">
                    Berkas fisik tidak ditemukan di direktori penyimpanan privat. Hubungi administrator.
                </div>
            @elseif($arsip->isPdf())
                <iframe src="{{ route('arsip.preview', $arsip) }}"
                        title="Pratinjau PDF {{ $arsip->judul }}"
                        width="100%"
                        height="640"
                        class="w-full h-[640px] border-0 bg-[#F1F5F9]"></iframe>
            @else
                <div class="p-8 text-center space-y-3">
                    <p class="text-sm text-[#334155]">Pratinjau langsung hanya tersedia untuk format PDF. Gunakan tombol di bawah untuk mengunduh berkas {{ strtoupper($arsip->extension()) }}.</p>
                    <a href="{{ route('arsip.download', $arsip) }}" class="btn btn-primary">Unduh {{ $arsip->file_name_sistem }}</a>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
