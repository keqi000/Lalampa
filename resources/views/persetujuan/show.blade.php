@extends('layouts.app')

@section('title', 'Telaah Laporan ' . $laporan->kode_laporan)
@section('breadcrumb', 'Persetujuan / ' . $laporan->kode_laporan)

@section('content')
@php
    $isSpiReview = $canReview && auth()->user()->role === 'spi';
    $initialChecklist = [];
    $wajibIds = [];
    foreach ($instrumens as $ins) {
        $initialChecklist[$ins->id] = old("checklist.{$ins->id}.is_lengkap", '1');
        if ($ins->wajib) {
            $wajibIds[] = (string) $ins->id;
        }
    }
    $approvedBiodata = $laporan->lampiranBiodatas->where('status_verifikasi', 'disetujui');
    $pendingBiodataCount = $laporan->lampiranBiodatas->where('status_verifikasi', 'menunggu_verifikasi')->count();
@endphp
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</span>
                <x-laporan.status-badge :status="$laporan->status" />
            </div>
            <h1 class="page-title mt-1.5">{{ $laporan->judul }}</h1>
            <p class="mt-1 text-xs text-[#475569]">
                Pembuat: <strong class="text-[#0F172A]">{{ $laporan->pembuat?->name }}</strong>
                ({{ $laporan->pembuat?->unit_kerja ?: 'BPMP' }})
                · Tanggal Laporan: {{ $laporan->tanggal_laporan->translatedFormat('d F Y') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('persetujuan.index') }}" class="btn btn-secondary">Kembali ke Antrian</a>
            <a href="{{ route('laporan.pdf.preview', $laporan) }}" target="_blank" rel="noopener" class="btn btn-secondary">Preview PDF Lengkap</a>
        </div>
    </div>

    <x-laporan.approval-timeline :laporan="$laporan" />

    {{-- Review Decision Workbench --}}
    @if($canReview)
        <section class="panel p-5 sm:p-6 border-[#1B4F72]"
                 x-data="{
                     isSpi: @js($isSpiReview),
                     wajibIds: @js($wajibIds),
                     checks: @js($initialChecklist),
                     aksi: @js(old('aksi', 'setuju')),
                     get allWajibComplete() {
                         if (!this.isSpi) return true;
                         return this.wajibIds.every(id => String(this.checks[id]) === '1');
                     }
                 }">
            <div class="pb-4 mb-4 border-b border-[#E2E8F0]">
                <h2 class="text-base font-semibold text-[#0F172A]">
                    @if(auth()->user()->role === 'spi')
                        Panel Pemeriksaan SPI &amp; Checklist Instrumen Kelengkapan
                    @elseif(auth()->user()->role === 'kasubag')
                        Panel Persetujuan Kasubag (Tahap 2)
                    @else
                        Panel Pengesahan Akhir Kepala BPMP (Tahap 3)
                    @endif
                </h2>
                <p class="text-xs text-[#475569] mt-0.5">
                    @if(auth()->user()->role === 'spi')
                        Nilai setiap butir instrumen. Persetujuan ke Kasubag hanya dapat dikirim bila seluruh butir bertanda Wajib berstatus Lengkap.
                    @elseif(auth()->user()->role === 'kasubag')
                        Tinjau laporan yang sudah lolos verifikasi SPI sebelum diteruskan ke Kepala BPMP.
                    @else
                        Persetujuan Anda akan mengisi Lembar Pengesahan final, menerbitkan PDF resmi, dan mendaftarkannya otomatis ke Arsip BPMP.
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('persetujuan.process', $laporan) }}" class="space-y-5">
                @csrf

                @if($isSpiReview)
                    <div class="overflow-x-auto border border-[#E2E8F0] rounded-[6px]">
                        <table class="ledger-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Butir Instrumen Kelengkapan</th>
                                    <th>Penilaian SPI</th>
                                    <th>Catatan Item (Opsional)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($instrumens as $ins)
                                    <tr>
                                        <td class="font-code text-xs whitespace-nowrap">
                                            {{ $ins->kode }}
                                            @if($ins->wajib)
                                                <span class="block mt-1 text-[11px] font-sans font-semibold text-[#991B1B]">Wajib</span>
                                            @else
                                                <span class="block mt-1 text-[11px] font-sans text-[#475569]">Opsional</span>
                                            @endif
                                        </td>
                                        <td class="min-w-[240px]">
                                            <p class="text-sm font-medium text-[#0F172A]">{{ $ins->pertanyaan_instrumen }}</p>
                                            @if($ins->deskripsi)
                                                <p class="text-xs text-[#475569] mt-0.5">{{ $ins->deskripsi }}</p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap">
                                            <div class="flex items-center gap-3">
                                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-[#166534]">
                                                    <input type="radio"
                                                           name="checklist[{{ $ins->id }}][is_lengkap]"
                                                           value="1"
                                                           x-model="checks['{{ $ins->id }}']">
                                                    <span>Lengkap</span>
                                                </label>
                                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-[#991B1B]">
                                                    <input type="radio"
                                                           name="checklist[{{ $ins->id }}][is_lengkap]"
                                                           value="0"
                                                           x-model="checks['{{ $ins->id }}']">
                                                    <span>Tidak</span>
                                                </label>
                                            </div>
                                        </td>
                                        <td class="min-w-[200px]">
                                            <input type="text"
                                                   name="checklist[{{ $ins->id }}][catatan_item]"
                                                   value="{{ old("checklist.{$ins->id}.catatan_item") }}"
                                                   placeholder="Catatan kekurangan bila tidak lengkap"
                                                   aria-label="Catatan untuk {{ $ins->kode }}"
                                                   class="input-field text-xs">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div x-show="!allWajibComplete" x-cloak class="rounded-[6px] border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-xs text-[#92400E]">
                        Masih terdapat butir instrumen <strong>Wajib</strong> yang ditandai Tidak Lengkap. Tombol persetujuan ke Kasubag dinonaktifkan; pilih <strong>Minta Revisi</strong> agar pembuat melengkapi kekurangan.
                    </div>
                @endif

                <div class="space-y-3">
                    <span class="block text-sm font-medium text-[#0F172A]">Keputusan Pemeriksaan</span>
                    <div class="flex flex-wrap gap-3">
                        <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium">
                            <input type="radio" name="aksi" value="setuju" x-model="aksi" :disabled="!allWajibComplete">
                            <span>
                                @if(auth()->user()->role === 'spi')
                                    Setujui ke Kasubag
                                @elseif(auth()->user()->role === 'kasubag')
                                    Setujui ke Kepala BPMP
                                @else
                                    Sahkan Laporan &amp; Arsipkan Resmi
                                @endif
                            </span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium">
                            <input type="radio" name="aksi" value="revisi" x-model="aksi">
                            <span>
                                Minta Revisi ke Pembuat
                                <span class="block text-xs font-normal text-[#475569]">Pembuat dapat memperbaiki laporan lalu mengirimkannya kembali.</span>
                            </span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium">
                            <input type="radio" name="aksi" value="tolak" x-model="aksi">
                            <span>
                                Tolak Laporan (Keputusan Akhir)
                                <span class="block text-xs font-normal text-[#475569]">Proses laporan dihentikan dan tidak dapat dilanjutkan kembali.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="catatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">
                        Catatan Pemeriksa <span x-show="aksi !== 'setuju'" class="text-[#991B1B]">(Wajib untuk revisi atau penolakan)</span>
                    </label>
                    <textarea id="catatan" name="catatan" rows="3" :required="aksi !== 'setuju'" placeholder="Tuliskan catatan telaah untuk pembuat laporan..." class="input-field">{{ old('catatan') }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            :disabled="aksi === 'setuju' && !allWajibComplete"
                            class="btn btn-primary">
                        Kirim Keputusan Pemeriksaan
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Supporting Content for Reviewer --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 panel p-6 space-y-5">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-[#475569]">Isi Laporan Terstandar</h2>
            <div class="font-doc space-y-4 text-[15px] leading-relaxed">
                @if($laporan->dasar_hukum)
                    <div>
                        <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">Dasar Hukum</h3>
                        <p class="mt-1 whitespace-pre-line">{{ $laporan->dasar_hukum }}</p>
                    </div>
                @endif
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">I. Pendahuluan</h3>
                    <p class="mt-1 whitespace-pre-line">{{ $laporan->pendahuluan }}</p>
                </div>
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">II. Tujuan</h3>
                    <p class="mt-1 whitespace-pre-line">{{ $laporan->tujuan }}</p>
                </div>
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">III. Pelaksanaan</h3>
                    <p class="mt-1 whitespace-pre-line">{{ $laporan->pelaksanaan }}</p>
                </div>
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">IV. Hasil</h3>
                    <p class="mt-1 whitespace-pre-line">{{ $laporan->hasil }}</p>
                </div>
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">V. Kesimpulan</h3>
                    <p class="mt-1 whitespace-pre-line">{{ $laporan->kesimpulan }}</p>
                </div>
                @if($laporan->saran)
                    <div>
                        <h3 class="font-sans text-xs font-semibold uppercase text-[#1B4F72]">VI. Saran</h3>
                        <p class="mt-1 whitespace-pre-line">{{ $laporan->saran }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-5 space-y-5">
            <section class="panel p-5 space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-[#475569]">Ringkasan Kelengkapan Lampiran</h2>
                <dl class="divide-y divide-[#E2E8F0] text-sm">
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-[#475569]">Panduan Kegiatan</dt>
                        <dd class="font-medium text-right">
                            @if($laporan->panduan)
                                <a href="{{ route('panduan.show', $laporan->panduan) }}" class="link-action">{{ $laporan->panduan->kode_panduan }}</a>
                            @else
                                <span class="text-[#92400E]">Tidak ditautkan</span>
                            @endif
                        </dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-[#475569]">Berita Acara Rapat</dt>
                        <dd class="font-code">{{ $laporan->lampiranRapats->count() }} berkas</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-[#475569]">Lampiran Monev</dt>
                        <dd class="font-code">{{ $laporan->lampiranMonevs->count() }} berkas</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-[#475569]">Biodata Peserta Disetujui</dt>
                        <dd class="font-code">
                            {{ $approvedBiodata->count() }} orang
                            @if($pendingBiodataCount > 0)
                                <span class="text-[#991B1B]">({{ $pendingBiodataCount }} belum diverifikasi)</span>
                            @endif
                        </dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-2">
                        <dt class="text-[#475569]">Dokumen Pendukung (SPD/SPT)</dt>
                        <dd class="font-code">{{ $laporan->lampiranDokumens->count() }} berkas</dd>
                    </div>
                </dl>

                @if($laporan->lampiranDokumens->isNotEmpty())
                    <div class="pt-3 border-t border-[#E2E8F0] space-y-2">
                        <p class="text-xs font-semibold text-[#475569] uppercase">Tautan Dokumen Pendukung</p>
                        @foreach($laporan->lampiranDokumens as $dok)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="truncate">{{ $dok->jenisLabel() }}: {{ $dok->judul_dokumen }}</span>
                                <a href="{{ route('lampiran-dokumen.preview', $dok) }}" target="_blank" rel="noopener" class="link-action shrink-0">Buka</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            @if($latestSpi && $latestSpi->instrumenResults->isNotEmpty())
                <section class="panel p-5 space-y-3">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-[#475569]">Hasil Checklist SPI Sebelumnya</h2>
                    <ul class="divide-y divide-[#E2E8F0] text-xs">
                        @foreach($latestSpi->instrumenResults as $res)
                            <li class="py-2 flex items-start justify-between gap-2">
                                <span>
                                    <strong class="font-code">{{ $res->instrumenReview?->kode }}</strong>
                                    {{ $res->instrumenReview?->pertanyaan_instrumen }}
                                    @if($res->catatan_item)
                                        <span class="block text-[#475569]">Catatan: {{ $res->catatan_item }}</span>
                                    @endif
                                </span>
                                <span class="shrink-0 font-semibold {{ $res->is_lengkap ? 'text-[#166534]' : 'text-[#991B1B]' }}">
                                    {{ $res->is_lengkap ? 'Lengkap' : 'Kurang' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
