@extends('layouts.app')

@section('title', 'Perbarui Panduan ' . $panduan->kode_panduan)
@section('breadcrumb', 'Panduan Kegiatan / Perbarui')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="pb-4 kop-rule flex items-end justify-between gap-3">
        <div>
            <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $panduan->kode_panduan }}</p>
            <h1 class="page-title mt-1">Perbarui Panduan Kegiatan</h1>
        </div>
        <a href="{{ route('panduan.show', $panduan) }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    @if($panduan->catatan_kasubag)
        <div class="rounded-[6px] border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-sm text-[#92400E]">
            <p class="font-semibold">Catatan Revisi dari Kasubag:</p>
            <p class="mt-1">{{ $panduan->catatan_kasubag }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('panduan.update', $panduan) }}" enctype="multipart/form-data" class="panel p-5 sm:p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="judul_kegiatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Judul Kegiatan <span class="text-[#991B1B]">*</span></label>
            <input id="judul_kegiatan" name="judul_kegiatan" type="text" value="{{ old('judul_kegiatan', $panduan->judul_kegiatan) }}" required class="input-field">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="kategori_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kategori <span class="text-[#991B1B]">*</span></label>
                <select id="kategori_id" name="kategori_id" required class="input-field">
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected((string) old('kategori_id', $panduan->kategori_id) === (string) $kat->id)>
                            {{ $kat->parent ? $kat->parent->nama . ' / ' : '' }}{{ $kat->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal_mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Mulai</label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $panduan->tanggal_mulai->toDateString()) }}" required class="input-field font-code">
            </div>
            <div>
                <label for="tanggal_selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $panduan->tanggal_selesai->toDateString()) }}" required class="input-field font-code">
            </div>
        </div>

        <div>
            <label for="deskripsi" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ringkasan Kegiatan</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" class="input-field">{{ old('deskripsi', $panduan->deskripsi) }}</textarea>
        </div>

        <div>
            <label for="file" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ganti Berkas Panduan (opsional)</label>
            <p class="text-xs text-[#475569] mb-1.5">Berkas saat ini: <span class="font-code">{{ $panduan->file_name_sistem }}</span></p>
            <input id="file" name="file" type="file" accept=".pdf,.doc,.docx" class="input-field py-2">
        </div>

        <div class="pt-3 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
            <a href="{{ route('panduan.show', $panduan) }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan &amp; Ajukan Ulang ke Kasubag</button>
        </div>
    </form>
</div>
@endsection
