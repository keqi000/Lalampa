@extends('layouts.app')

@section('title', 'Unggah Arsip Berkas')
@section('breadcrumb', 'Arsip Berkas / Unggah')

@section('content')
@php
    $katCodes = $kategoris->pluck('kode', 'id');
    $bulanNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<div class="max-w-3xl space-y-6"
     x-data="{
         instansi: @js($instansiKode),
         katCodes: @js($katCodes),
         kategoriId: @js((string) old('kategori_id', $kategoris->first()?->id ?? '')),
         judul: @js(old('judul', '')),
         tahun: @js((string) old('tahun', now()->year)),
         bulan: @js((string) old('bulan', now()->month)),
         ext: 'pdf',
         submitting: false,
         get previewFileName() {
             const kat = (this.katCodes[this.kategoriId] || 'ARK').toUpperCase();
             const words = (this.judul || 'JudulBerkas')
                 .replace(/[^A-Za-z0-9\s]/g, ' ')
                 .trim()
                 .split(/\s+/)
                 .slice(0, 5)
                 .map(w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase())
                 .join('')
                 .slice(0, 36) || 'Dokumen';
             const mm = String(this.bulan || '01').padStart(2, '0');
             return `${this.instansi}_${kat}_${words}_${this.tahun}-${mm}_001.${this.ext}`;
         },
         onFileChange(e) {
             const file = e.target.files[0];
             if (file && file.name.includes('.')) {
                 this.ext = file.name.split('.').pop().toLowerCase();
             }
         }
     }">
    <div class="pb-4 kop-rule flex items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Unggah Berkas Arsip Umum</h1>
            <p class="mt-1 text-sm text-[#475569]">Sistem akan memberi kode berkas dan nama file standar secara otomatis sebelum menyimpan ke disk privat.</p>
        </div>
        <a href="{{ route('arsip.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <form method="POST" action="{{ route('arsip.store') }}" enctype="multipart/form-data" class="panel p-5 sm:p-6 space-y-5" @submit="submitting = true">
        @csrf

        <div>
            <label for="judul" class="block text-sm font-medium text-[#0F172A] mb-1.5">Judul Berkas <span class="text-[#991B1B]">*</span></label>
            <input id="judul" name="judul" type="text" x-model="judul" required placeholder="Contoh: Surat Edaran Evaluasi Mutu Semester Genap" class="input-field">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-1">
                <label for="kategori_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kategori <span class="text-[#991B1B]">*</span></label>
                <select id="kategori_id" name="kategori_id" x-model="kategoriId" required class="input-field">
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}">{{ $kat->parent ? $kat->parent->nama . ' / ' : '' }}{{ $kat->nama }} ({{ $kat->kode }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tahun" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tahun <span class="text-[#991B1B]">*</span></label>
                <input id="tahun" name="tahun" type="number" min="2000" max="2100" x-model="tahun" required class="input-field font-code">
            </div>
            <div>
                <label for="bulan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Bulan <span class="text-[#991B1B]">*</span></label>
                <select id="bulan" name="bulan" x-model="bulan" required class="input-field">
                    @foreach($bulanNames as $num => $label)
                        <option value="{{ $num }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="deskripsi" class="block text-sm font-medium text-[#0F172A] mb-1.5">Deskripsi Singkat</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Ringkasan isi berkas atau nomor surat agar mudah dicari pegawai lain" class="input-field">{{ old('deskripsi') }}</textarea>
        </div>

        <div>
            <label for="file" class="block text-sm font-medium text-[#0F172A] mb-1.5">Pilih Berkas (PDF, DOCX, XLSX, PPTX, maks. 10 MB) <span class="text-[#991B1B]">*</span></label>
            <input id="file" name="file" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" @change="onFileChange" class="input-field py-2">
        </div>

        <div class="rounded-[6px] border border-[#CBD5E1] bg-[#F8FAFC] px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#475569]">Pratinjau Penamaan File Standar</p>
            <p class="mt-1 font-code text-sm text-[#1B4F72] break-all" x-text="previewFileName"></p>
        </div>

        <div class="pt-3 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
            <a href="{{ route('arsip.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" :disabled="submitting" class="btn btn-primary">
                <span x-show="!submitting">Simpan ke Arsip</span>
                <span x-show="submitting" x-cloak>Mengunggah berkas...</span>
            </button>
        </div>
    </form>
</div>
@endsection
