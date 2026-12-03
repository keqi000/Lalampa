@extends('layouts.app')

@section('title', 'Buat Laporan Baru')
@section('breadcrumb', 'Laporan / Buat Baru')

@section('content')
@php
    $panduanMap = $panduans->keyBy('id')->map(fn ($p) => [
        'judul' => 'Laporan ' . $p->judul_kegiatan,
        'kategori_id' => $p->kategori?->untuk_laporan ? (string) $p->kategori_id : '',
        'kode' => $p->kode_panduan,
        'file' => $p->file_name_sistem,
    ]);
    $selectedReportCategoryId = $selectedPanduan?->kategori?->untuk_laporan
        ? (string) $selectedPanduan->kategori_id
        : (string) ($kategoris->first()?->id ?? '');
@endphp
<div class="max-w-4xl space-y-6"
     x-data="{
         panduanMap: @js($panduanMap),
         panduanId: @js((string) old('panduan_id', $selectedPanduan?->id ?? '')),
         judul: @js(old('judul', $selectedPanduan ? 'Laporan ' . $selectedPanduan->judul_kegiatan : '')),
         kategoriId: @js((string) old('kategori_id', $selectedReportCategoryId)),
         onPanduanChange() {
             const p = this.panduanMap[this.panduanId];
             if (p) {
                 if (!this.judul) this.judul = p.judul;
                 if (p.kategori_id) this.kategoriId = p.kategori_id;
             }
         }
     }">
    <div class="pb-4 kop-rule flex items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Buat Laporan Terstandar</h1>
            <p class="mt-1 text-sm text-[#475569]">Isi konten terstruktur di bawah ini. Margin A4, tipografi, kop surat, dan Lembar Pengesahan dikunci oleh sistem.</p>
        </div>
        <a href="{{ route('laporan.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <form method="POST" action="{{ route('laporan.store') }}" class="space-y-6">
        @csrf

        <section class="panel p-5 sm:p-6 space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">1. Informasi Dasar &amp; Panduan Terkait</h2>

            <div>
                <label for="panduan_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tautkan Panduan Kegiatan Terverifikasi Kasubag</label>
                <select id="panduan_id" name="panduan_id" x-model="panduanId" @change="onPanduanChange()" class="input-field">
                    <option value="">Tanpa tautan panduan (opsional)</option>
                    @foreach($panduans as $pnd)
                        <option value="{{ $pnd->id }}">{{ $pnd->kode_panduan }} | {{ $pnd->judul_kegiatan }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-[#475569]">Dokumen panduan yang dipilih otomatis terlampir pada laporan tanpa perlu diunggah ulang.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label for="judul" class="block text-sm font-medium text-[#0F172A] mb-1.5">Judul Laporan <span class="text-[#991B1B]">*</span></label>
                    <input id="judul" name="judul" type="text" x-model="judul" required placeholder="Tuliskan judul laporan resmi kegiatan" class="input-field">
                </div>

                <div>
                    <label for="jenis_laporan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jenis Laporan <span class="text-[#991B1B]">*</span></label>
                    <select id="jenis_laporan" name="jenis_laporan" required class="input-field">
                        @foreach(config('bpmp.jenis_laporan') as $jenis)
                            <option value="{{ $jenis }}" @selected(old('jenis_laporan') === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kategori_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kategori <span class="text-[#991B1B]">*</span></label>
                    <select id="kategori_id" name="kategori_id" x-model="kategoriId" required class="input-field">
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}">{{ $kat->parent ? $kat->parent->nama . ' / ' : '' }}{{ $kat->nama }} ({{ $kat->kode }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tanggal_laporan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Laporan <span class="text-[#991B1B]">*</span></label>
                    <input id="tanggal_laporan" name="tanggal_laporan" type="date" value="{{ old('tanggal_laporan', now()->toDateString()) }}" required class="input-field font-code">
                </div>
            </div>
        </section>

        <section class="panel p-5 sm:p-6 space-y-4">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">Lampiran yang Akan Ditambahkan</h2>
                <p class="mt-1 text-sm text-[#475569]">Pilih jenis lampiran yang diperlukan. Anda boleh memilih sebagian, semuanya, atau tidak memilih lampiran tambahan.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($lampiranTypes as $type)
                    <label class="flex items-center gap-2.5 p-3 rounded-[6px] border border-[#CBD5E1] bg-white min-h-[44px]">
                        <input type="checkbox" name="lampiran_types[]" value="{{ $type->slug }}" @checked(in_array($type->slug, old('lampiran_types', []), true)) class="w-4 h-4 rounded-[4px]">
                        <span class="text-sm font-medium text-[#0F172A]">{{ $type->label }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="panel p-5 sm:p-6 space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">2. Konten Laporan Terstandar</h2>

            <div>
                <label for="dasar_hukum" class="block text-sm font-medium text-[#0F172A] mb-1.5">Dasar Hukum / Surat Tugas</label>
                <textarea id="dasar_hukum" name="dasar_hukum" rows="3" placeholder="Cantumkan nomor surat tugas, DIPA, atau peraturan terkait..." class="input-field">{{ old('dasar_hukum') }}</textarea>
            </div>

            <div>
                <label for="pendahuluan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Pendahuluan / Latar Belakang <span class="text-[#991B1B]">*</span></label>
                <textarea id="pendahuluan" name="pendahuluan" rows="4" required placeholder="Uraikan latar belakang pelaksanaan kegiatan..." class="input-field">{{ old('pendahuluan') }}</textarea>
            </div>

            <div>
                <label for="tujuan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tujuan Kegiatan <span class="text-[#991B1B]">*</span></label>
                <textarea id="tujuan" name="tujuan" rows="3" required placeholder="Sebutkan tujuan spesifik yang ingin dicapai..." class="input-field">{{ old('tujuan') }}</textarea>
            </div>

            <div>
                <label for="pelaksanaan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Pelaksanaan Kegiatan <span class="text-[#991B1B]">*</span></label>
                <textarea id="pelaksanaan" name="pelaksanaan" rows="5" required placeholder="Jelaskan waktu, tempat, metode, narasumber, dan jalannya kegiatan..." class="input-field">{{ old('pelaksanaan') }}</textarea>
            </div>

            <div>
                <label for="hasil" class="block text-sm font-medium text-[#0F172A] mb-1.5">Hasil yang Dicapai <span class="text-[#991B1B]">*</span></label>
                <textarea id="hasil" name="hasil" rows="5" required placeholder="Uraikan capaian, luaran kegiatan, dan temuan utama..." class="input-field">{{ old('hasil') }}</textarea>
            </div>

            <div>
                <label for="kesimpulan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kesimpulan <span class="text-[#991B1B]">*</span></label>
                <textarea id="kesimpulan" name="kesimpulan" rows="3" required placeholder="Ringkas simpulan utama kegiatan..." class="input-field">{{ old('kesimpulan') }}</textarea>
            </div>

            <div>
                <label for="saran" class="block text-sm font-medium text-[#0F172A] mb-1.5">Saran &amp; Tindak Lanjut</label>
                <textarea id="saran" name="saran" rows="3" placeholder="Rekomendasi perbaikan atau rencana tindak lanjut..." class="input-field">{{ old('saran') }}</textarea>
            </div>
        </section>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2.5">
            <button type="submit" name="after_save" value="draft" class="btn btn-secondary">Simpan sebagai Draft</button>
            <button type="submit" name="after_save" value="lampiran" class="btn btn-primary">Simpan &amp; Lanjut ke Lampiran</button>
        </div>
    </form>
</div>
@endsection
