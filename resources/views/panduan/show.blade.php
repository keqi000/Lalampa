@extends('layouts.app')

@section('title', 'Detail Panduan ' . $panduan->kode_panduan)
@section('breadcrumb', 'Panduan Kegiatan / ' . $panduan->kode_panduan)

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="font-code text-xs font-semibold text-[#1B4F72]">{{ $panduan->kode_panduan }}</span>
                <x-laporan.status-badge :status="$panduan->status" />
            </div>
            <h1 class="page-title mt-1.5">{{ $panduan->judul_kegiatan }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('panduan.index') }}" class="btn btn-secondary">Daftar Panduan</a>
            @if($fileReady)
                <a href="{{ route('panduan.download', $panduan) }}" class="btn btn-secondary">Unduh File</a>
            @endif
            @if($panduan->status === 'disetujui')
                <a href="{{ route('laporan.create', ['panduan_id' => $panduan->id]) }}" class="btn btn-primary">
                    Buat Laporan dari Panduan Ini
                </a>
            @endif
            @can('update', $panduan)
                <a href="{{ route('panduan.edit', $panduan) }}" class="btn btn-primary">Perbarui Panduan</a>
            @endcan
        </div>
    </div>

    @can('verify', $panduan)
        <section class="panel p-5 sm:p-6 border-[#1B4F72]" x-data="{ aksi: 'setuju' }">
            <h2 class="text-base font-semibold text-[#0F172A]">Panel Verifikasi Kasubag</h2>
            <p class="text-xs text-[#475569] mt-0.5">Periksa dokumen panduan di bawah, lalu tentukan hasil verifikasi pra-kegiatan.</p>

            <form method="POST" action="{{ route('panduan.verifikasi.process', $panduan) }}" class="mt-4 space-y-4">
                @csrf
                <div class="flex flex-wrap gap-3">
                    <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium">
                        <input type="radio" name="aksi" value="setuju" x-model="aksi" class="text-[#166534]">
                        <span>Setujui Panduan</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium">
                        <input type="radio" name="aksi" value="revisi" x-model="aksi" class="text-[#92400E]">
                        <span>Minta Revisi</span>
                    </label>
                    <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium">
                        <input type="radio" name="aksi" value="tolak" x-model="aksi" class="text-[#991B1B]">
                        <span>Tolak Panduan</span>
                    </label>
                </div>

                <div>
                    <label for="catatan_kasubag" class="block text-sm font-medium text-[#0F172A] mb-1.5">
                        Catatan Kasubag <span x-show="aksi !== 'setuju'" class="text-[#991B1B]">(Wajib diisi)</span>
                    </label>
                    <textarea id="catatan_kasubag" name="catatan_kasubag" rows="3" :required="aksi !== 'setuju'" placeholder="Tuliskan catatan pemeriksaan atau poin perbaikan panduan..." class="input-field">{{ old('catatan_kasubag') }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Simpan Keputusan Verifikasi</button>
                </div>
            </form>
        </section>
    @endcan

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-5 panel p-5 space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#475569]">Informasi Pra-Kegiatan</h2>
            <dl class="divide-y divide-[#E2E8F0] text-sm">
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Kategori</dt>
                    <dd class="font-medium text-right">{{ $panduan->kategori?->fullLabel() }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Jadwal Kegiatan</dt>
                    <dd class="font-code text-xs text-right">{{ $panduan->tanggal_mulai->format('d/m/Y') }} s.d. {{ $panduan->tanggal_selesai->format('d/m/Y') }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Pengaju</dt>
                    <dd class="font-medium text-right">{{ $panduan->pembuat?->name }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Nama File Sistem</dt>
                    <dd class="font-code text-xs text-right break-all">{{ $panduan->file_name_sistem }}</dd>
                </div>
                <div class="py-2.5 flex justify-between gap-4">
                    <dt class="text-[#475569]">Verifikator Kasubag</dt>
                    <dd class="text-right">{{ $panduan->verifikator?->name ?: 'Belum diverifikasi' }}</dd>
                </div>
                @if($panduan->verified_at)
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-[#475569]">Tanggal Verifikasi</dt>
                        <dd class="font-code text-xs text-right">{{ $panduan->verified_at->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
            </dl>

            @if($panduan->deskripsi)
                <div class="pt-3 border-t border-[#E2E8F0]">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#475569] mb-1">Ringkasan</h3>
                    <p class="text-sm text-[#334155] whitespace-pre-line">{{ $panduan->deskripsi }}</p>
                </div>
            @endif

            @if($panduan->catatan_kasubag)
                <div class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3.5 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#475569]">Catatan Kasubag</p>
                    <p class="mt-1 text-[#0F172A]">{{ $panduan->catatan_kasubag }}</p>
                </div>
            @endif

            @if($panduan->laporans->isNotEmpty())
                <div class="pt-3 border-t border-[#E2E8F0]">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#475569] mb-2">Laporan Terkait</h3>
                    <ul class="space-y-1.5 text-sm">
                        @foreach($panduan->laporans as $lap)
                            <li>
                                <a href="{{ route('laporan.show', $lap) }}" class="link-action">
                                    {{ $lap->kode_laporan }}: {{ $lap->judul }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <section class="lg:col-span-7 panel overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-[#0F172A]">Pratinjau Dokumen Panduan</h2>
                @if($fileReady && $panduan->isPdf())
                    <a href="{{ route('panduan.preview', $panduan) }}" target="_blank" rel="noopener" class="text-xs link-action">Buka di tab baru</a>
                @endif
            </div>
            @if(! $fileReady)
                <div class="p-8 text-center text-sm text-[#991B1B]">File panduan tidak ditemukan di penyimpanan privat.</div>
            @elseif($panduan->isPdf())
                <iframe src="{{ route('panduan.preview', $panduan) }}" title="Pratinjau Panduan {{ $panduan->judul_kegiatan }}" width="100%" height="620" class="w-full h-[620px] border-0 bg-[#F1F5F9]"></iframe>
            @else
                <div class="p-8 text-center space-y-3">
                    <p class="text-sm text-[#334155]">Berkas panduan berformat Word. Unduh berkas untuk meninjau isinya.</p>
                    <a href="{{ route('panduan.download', $panduan) }}" class="btn btn-primary">Unduh Panduan</a>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
