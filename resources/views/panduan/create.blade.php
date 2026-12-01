@extends('layouts.app')

@section('title', 'Unggah Panduan Pra-Kegiatan')
@section('breadcrumb', 'Panduan Kegiatan / Unggah Baru')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="pb-4 kop-rule flex items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Unggah Panduan Kegiatan</h1>
            <p class="mt-1 text-sm text-[#475569]">Dokumen panduan dikirim otomatis ke antrian verifikasi Kasubag sebelum kegiatan berlangsung.</p>
        </div>
        <a href="{{ route('panduan.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <form method="POST" action="{{ route('panduan.store') }}" enctype="multipart/form-data" class="panel p-5 sm:p-6 space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf

        <div>
            <label for="judul_kegiatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Judul Kegiatan <span class="text-[#991B1B]">*</span></label>
            <input id="judul_kegiatan" name="judul_kegiatan" type="text" value="{{ old('judul_kegiatan') }}" required placeholder="Contoh: Bimbingan Teknis Penguatan Mutu Satuan Pendidikan" class="input-field">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="kategori_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kategori <span class="text-[#991B1B]">*</span></label>
                <select id="kategori_id" name="kategori_id" required class="input-field">
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected((string) old('kategori_id') === (string) $kat->id)>
                            {{ $kat->parent ? $kat->parent->nama . ' / ' : '' }}{{ $kat->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal_mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Mulai <span class="text-[#991B1B]">*</span></label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required class="input-field font-code">
            </div>
            <div>
                <label for="tanggal_selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Selesai <span class="text-[#991B1B]">*</span></label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', now()->toDateString()) }}" required class="input-field font-code">
            </div>
        </div>

        <div>
            <label for="deskripsi" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ringkasan Kegiatan</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Sasaran peserta, lokasi pelaksanaan, atau catatan untuk verifikasi Kasubag" class="input-field">{{ old('deskripsi') }}</textarea>
        </div>

        <div>
            <label for="file" class="block text-sm font-medium text-[#0F172A] mb-1.5">Berkas Panduan (PDF atau DOCX, maks. 10 MB) <span class="text-[#991B1B]">*</span></label>
            <input id="file" name="file" type="file" required accept=".pdf,.doc,.docx" class="input-field py-2">
        </div>

        <div class="pt-3 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
            <a href="{{ route('panduan.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" :disabled="submitting" class="btn btn-primary">
                <span x-show="!submitting">Ajukan ke Kasubag</span>
                <span x-show="submitting" x-cloak>Mengunggah panduan...</span>
            </button>
        </div>
    </form>
</div>
@endsection
