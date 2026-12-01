@extends('layouts.app')

@section('title', 'Upload Dokumen Pendukung | ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / Dokumen Pendukung Lampiran')

@section('content')
<div class="max-w-5xl space-y-6">
    <div class="pb-4 kop-rule">
        <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</p>
        <h1 class="page-title mt-1">Upload Dokumen Pendukung Lampiran</h1>
        <p class="mt-1 text-sm text-[#475569]">Unggah berkas pendukung yang tidak diketik ulang di formulir seperti SPD, SPT, surat undangan, daftar hadir scan, atau dokumentasi.</p>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="dokumen" />

    <form method="POST" action="{{ route('laporan.lampiran.dokumen.store', $laporan) }}" enctype="multipart/form-data" class="panel p-5 sm:p-6 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf
        <h2 class="text-base font-semibold text-[#0F172A]">Unggah Dokumen Baru</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="jenis_dokumen" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jenis Dokumen <span class="text-[#991B1B]">*</span></label>
                <select id="jenis_dokumen" name="jenis_dokumen" required class="input-field">
                    @foreach(config('bpmp.jenis_dokumen_lampiran') as $key => $label)
                        <option value="{{ $key }}" @selected(old('jenis_dokumen') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="judul_dokumen" class="block text-sm font-medium text-[#0F172A] mb-1.5">Judul Dokumen <span class="text-[#991B1B]">*</span></label>
                <input id="judul_dokumen" name="judul_dokumen" type="text" value="{{ old('judul_dokumen') }}" required placeholder="Contoh: SPT Tim Kerja Pelaksanaan Bimtek" class="input-field">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="file" class="block text-sm font-medium text-[#0F172A] mb-1.5">Berkas (PDF, JPG, PNG, maks. 10 MB) <span class="text-[#991B1B]">*</span></label>
                <input id="file" name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png" class="input-field py-2">
            </div>
            <div>
                <label for="keterangan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Keterangan Tambahan</label>
                <input id="keterangan" name="keterangan" type="text" value="{{ old('keterangan') }}" placeholder="Nomor surat atau catatan berkas (opsional)" class="input-field">
            </div>
        </div>

        <div class="pt-2 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
            <button type="submit" :disabled="submitting" class="btn btn-primary">
                <span x-show="!submitting">Unggah ke Lampiran</span>
                <span x-show="submitting" x-cloak>Mengunggah dokumen...</span>
            </button>
            <a href="{{ route('laporan.show', $laporan) }}" class="btn btn-secondary">Lanjut ke Pratinjau &amp; Kirim Review</a>
        </div>
    </form>

    <section class="panel overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E2E8F0] bg-[#F8FAFC]">
            <h2 class="text-sm font-semibold text-[#0F172A]">Daftar Dokumen Pendukung Terunggah ({{ $dokumens->count() }})</h2>
        </div>

        @if($dokumens->isEmpty())
            <div class="p-6 text-sm text-[#475569]">Belum ada dokumen SPD, SPT, atau berkas pendukung lain yang diunggah.</div>
        @else
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Jenis</th>
                            <th>Judul &amp; Nama File Sistem</th>
                            <th>Ukuran</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dokumens as $index => $dok)
                            <tr>
                                <td class="whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <span class="font-code text-xs w-5">{{ $index + 1 }}</span>
                                        @if(! $loop->first)
                                            <form method="POST" action="{{ route('laporan.lampiran.dokumen.reorder', [$laporan, $dok]) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" class="btn btn-ghost btn-sm px-2" aria-label="Pindah ke atas">Naik</button>
                                            </form>
                                        @endif
                                        @if(! $loop->last)
                                            <form method="POST" action="{{ route('laporan.lampiran.dokumen.reorder', [$laporan, $dok]) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" class="btn btn-ghost btn-sm px-2" aria-label="Pindah ke bawah">Turun</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-xs font-medium whitespace-nowrap">{{ $dok->jenisLabel() }}</td>
                                <td>
                                    <p class="text-sm font-medium text-[#0F172A]">{{ $dok->judul_dokumen }}</p>
                                    <p class="font-code text-xs text-[#475569] break-all">{{ $dok->file_name_sistem }}</p>
                                </td>
                                <td class="font-code text-xs text-[#475569] whitespace-nowrap">{{ $dok->formattedSize() }}</td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('lampiran-dokumen.preview', $dok) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Preview</a>
                                        <a href="{{ route('lampiran-dokumen.download', $dok) }}" class="btn btn-secondary btn-sm">Unduh</a>
                                        <form method="POST" action="{{ route('laporan.lampiran.dokumen.destroy', [$laporan, $dok]) }}" onsubmit="return confirm('Hapus dokumen lampiran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
