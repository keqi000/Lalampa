@extends('layouts.app')

@section('title', 'Sunting Laporan ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / ' . $laporan->kode_laporan . ' / Sunting')

@section('content')
<div class="max-w-5xl space-y-6"
     x-data="{
         autosaveStatus: 'Tersimpan otomatis setiap 60 detik',
         savingAuto: false,
         init() {
             setInterval(() => this.runAutosave(), 60000);
         },
         async runAutosave() {
             if (this.savingAuto) return;
             const form = this.$refs.laporanForm;
             if (!form) return;
             this.savingAuto = true;
             this.autosaveStatus = 'Menyimpan draft otomatis...';
             try {
                 const formData = new FormData(form);
                 const res = await fetch('{{ route('laporan.autosave', $laporan) }}', {
                     method: 'POST',
                     headers: {
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                         'Accept': 'application/json'
                     },
                     body: formData
                 });
                 if (window.bpmpRedirectToLoginIfExpired(res)) return;
                 if (res.ok) {
                     const json = await res.json();
                     this.autosaveStatus = 'Draft tersimpan otomatis pukul ' + json.saved_at;
                 } else {
                     this.autosaveStatus = 'Autosave tertunda, simpan manual jika perlu.';
                 }
             } catch {
                 this.autosaveStatus = 'Autosave gagal terhubung.';
             } finally {
                 this.savingAuto = false;
             }
         }
     }">
    <div class="pb-4 kop-rule flex flex-col md:flex-row md:items-end md:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</span>
                <x-laporan.status-badge :status="$laporan->status" />
            </div>
            <h1 class="page-title mt-1">Sunting Laporan Utama</h1>
            <p class="mt-1 text-xs text-[#475569]" x-text="autosaveStatus" aria-live="polite"></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('laporan.pdf.preview', $laporan) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Preview PDF</a>
            <a href="{{ route('laporan.show', $laporan) }}" class="btn btn-secondary btn-sm">Ringkasan &amp; Kirim</a>
        </div>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="utama" />

    @if($laporan->status === 'revisi' && $latestRevision)
        <div class="rounded-[6px] border border-[#FDE68A] bg-[#FFFBEB] p-4 space-y-2 text-sm text-[#92400E]">
            <p class="font-semibold">Permintaan Revisi dari {{ $latestRevision->tahapLabel() }} ({{ $latestRevision->reviewer?->name }})</p>
            <p>{{ $latestRevision->catatan }}</p>
            @php
                $kurang = $latestRevision->instrumenResults->where('is_lengkap', false);
            @endphp
            @if($kurang->isNotEmpty())
                <div class="pt-2 border-t border-[#FDE68A]">
                    <p class="text-xs font-semibold uppercase">Butir Checklist SPI yang Belum Lengkap:</p>
                    <ul class="mt-1 list-disc list-inside text-xs space-y-0.5">
                        @foreach($kurang as $row)
                            <li>
                                <span class="font-code">{{ $row->instrumenReview?->kode }}</span>: {{ $row->instrumenReview?->pertanyaan_instrumen }}
                                @if($row->catatan_item)
                                    (Catatan: {{ $row->catatan_item }})
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <form x-ref="laporanForm" method="POST" action="{{ route('laporan.update', $laporan) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <section class="panel p-5 sm:p-6 space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">1. Informasi Dasar &amp; Panduan Terkait</h2>

            <div>
                <label for="panduan_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Panduan Kegiatan Terverifikasi Kasubag</label>
                <select id="panduan_id" name="panduan_id" class="input-field">
                    <option value="">Tanpa tautan panduan</option>
                    @foreach($panduans as $pnd)
                        <option value="{{ $pnd->id }}" @selected((string) old('panduan_id', $laporan->panduan_id) === (string) $pnd->id)>
                            {{ $pnd->kode_panduan }} | {{ $pnd->judul_kegiatan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label for="judul" class="block text-sm font-medium text-[#0F172A] mb-1.5">Judul Laporan <span class="text-[#991B1B]">*</span></label>
                    <input id="judul" name="judul" type="text" value="{{ old('judul', $laporan->judul) }}" required class="input-field">
                </div>

                <div>
                    <label for="jenis_laporan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jenis Laporan <span class="text-[#991B1B]">*</span></label>
                    <select id="jenis_laporan" name="jenis_laporan" required class="input-field">
                        @foreach(config('bpmp.jenis_laporan') as $jenis)
                            <option value="{{ $jenis }}" @selected(old('jenis_laporan', $laporan->jenis_laporan) === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kategori_id" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kategori <span class="text-[#991B1B]">*</span></label>
                    <select id="kategori_id" name="kategori_id" required class="input-field">
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}" @selected((string) old('kategori_id', $laporan->kategori_id) === (string) $kat->id)>
                                {{ $kat->parent ? $kat->parent->nama . ' / ' : '' }}{{ $kat->nama }} ({{ $kat->kode }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tanggal_laporan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Laporan <span class="text-[#991B1B]">*</span></label>
                    <input id="tanggal_laporan" name="tanggal_laporan" type="date" value="{{ old('tanggal_laporan', $laporan->tanggal_laporan->toDateString()) }}" required class="input-field font-code">
                </div>
            </div>
        </section>

        <section class="panel p-5 sm:p-6 space-y-4">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">Lampiran yang Akan Ditambahkan</h2>
                <p class="mt-1 text-sm text-[#475569]">Pilih jenis lampiran yang diperlukan. Jenis yang tidak dipilih tidak ditampilkan pada navigasi dan PDF.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($lampiranTypes as $type)
                    <label class="flex items-center gap-2.5 p-3 rounded-[6px] border border-[#CBD5E1] bg-white min-h-[44px]">
                        <input type="checkbox" name="lampiran_types[]" value="{{ $type->slug }}" @checked(in_array($type->slug, old('lampiran_types', $laporan->lampiran_types ?? []), true)) class="w-4 h-4 rounded-[4px]">
                        <span class="text-sm font-medium text-[#0F172A]">{{ $type->label }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="panel p-5 sm:p-6 space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">2. Konten Laporan Terstandar</h2>

            @foreach([
                'dasar_hukum' => ['Dasar Hukum / Surat Tugas', false, 3],
                'pendahuluan' => ['Pendahuluan / Latar Belakang', true, 4],
                'tujuan' => ['Tujuan Kegiatan', true, 3],
                'pelaksanaan' => ['Pelaksanaan Kegiatan', true, 5],
                'hasil' => ['Hasil yang Dicapai', true, 5],
                'kesimpulan' => ['Kesimpulan', true, 3],
                'saran' => ['Saran & Tindak Lanjut', false, 3],
            ] as $field => [$label, $required, $rows])
                <div>
                    <label for="{{ $field }}" class="block text-sm font-medium text-[#0F172A] mb-1.5">
                        {{ $label }} @if($required)<span class="text-[#991B1B]">*</span>@endif
                    </label>
                    <textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $rows }}" @required($required) class="input-field">{{ old($field, $laporan->$field) }}</textarea>
                </div>
            @endforeach
        </section>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <button type="button" @click="runAutosave()" class="btn btn-ghost">Simpan Cepat Sekarang</button>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="submit" name="after_save" value="draft" class="btn btn-secondary">Simpan Perubahan</button>
                <button type="submit" name="after_save" value="lampiran" class="btn btn-primary">Simpan &amp; Lanjut ke Lampiran</button>
            </div>
        </div>
    </form>
</div>
@endsection
