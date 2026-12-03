@extends('layouts.app')

@section('title', 'Detail Laporan ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / ' . $laporan->kode_laporan)

@section('content')
@php
    $pendingBiodata = $laporan->lampiranBiodatas->where('status_verifikasi', 'menunggu_verifikasi')->count();
    $approvedBiodata = $laporan->lampiranBiodatas->where('status_verifikasi', 'disetujui');
    $selectedLampiran = $laporan->lampiran_types ?? [];
    $selectedRapats = $laporan->lampiranRapats->filter(fn ($rapat) => in_array(
        $rapat->jenis,
        array_values(array_filter([
            in_array('rapat_rutin', $selectedLampiran, true) ? 'rutin' : null,
            in_array('rapat_tidak_rutin', $selectedLampiran, true) ? 'tidak_rutin' : null,
        ])),
        true
    ));
    $lampiranCount = ($laporan->panduan ? 1 : 0)
        + $selectedRapats->count()
        + (in_array('monev', $selectedLampiran, true) ? $laporan->lampiranMonevs->count() : 0)
        + (in_array('biodata', $selectedLampiran, true) ? $approvedBiodata->count() : 0)
        + (in_array('dokumen', $selectedLampiran, true) ? $laporan->lampiranDokumens->count() : 0)
        + $laporan->lampiranEntries->count();
@endphp
<div class="space-y-6" x-data="{ tab: 'isi' }">
    <div class="pb-4 kop-rule flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</span>
                <x-laporan.status-badge :status="$laporan->status" />
            </div>
            <h1 class="page-title mt-1.5">{{ $laporan->judul }}</h1>
            <p class="mt-1 text-xs text-[#475569]">
                Pembuat: <strong class="text-[#0F172A]">{{ $laporan->pembuat?->name }}</strong>
                · {{ $laporan->jenis_laporan }}
                · Tanggal {{ $laporan->tanggal_laporan->translatedFormat('d F Y') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('laporan.pdf.preview', $laporan) }}" target="_blank" rel="noopener" class="btn btn-secondary">Preview PDF</a>
            <a href="{{ route('laporan.pdf.download', $laporan) }}" class="btn btn-secondary">Unduh PDF</a>
            @can('update', $laporan)
                <a href="{{ route('laporan.edit', $laporan) }}" class="btn btn-secondary">Sunting</a>
                <form method="POST" action="{{ route('laporan.submit', $laporan) }}" onsubmit="return confirm('Kirim laporan ini ke SPI untuk pemeriksaan tahap 1? Tautan biodata eksternal akan ditutup otomatis.')">
                    @csrf
                    <button type="submit" class="btn btn-primary" @disabled($pendingBiodata > 0)>
                        Kirim ke Review SPI
                    </button>
                </form>
            @endcan
            @can('review', $laporan)
                <a href="{{ route('persetujuan.show', $laporan) }}" class="btn btn-primary">Buka Panel Review</a>
            @endcan
        </div>
    </div>

    @can('update', $laporan)
        <x-laporan.step-bar :laporan="$laporan" current="ringkasan" />

        @if($pendingBiodata > 0)
            <div class="rounded-[6px] border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-sm text-[#92400E] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <span>Masih ada <strong>{{ $pendingBiodata }}</strong> biodata peserta yang belum diverifikasi. Selesaikan verifikasi sebelum mengirim ke SPI.</span>
                <a href="{{ route('laporan.lampiran.biodata', $laporan) }}" class="btn btn-secondary btn-sm">Verifikasi Biodata</a>
            </div>
        @endif
    @endcan

    <x-laporan.approval-timeline :laporan="$laporan" />

    @if($laporan->arsip)
        <div class="rounded-[6px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm text-[#166534] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <span>Laporan ini telah disahkan final dan otomatis masuk ke Arsip Resmi dengan kode <strong class="font-code">{{ $laporan->arsip->kode_berkas }}</strong>.</span>
            <a href="{{ route('arsip.show', $laporan->arsip) }}" class="btn btn-secondary btn-sm">Lihat di Arsip</a>
        </div>
    @endif

    {{-- Accessible Tabs --}}
    <div class="border-b border-[#E2E8F0] overflow-x-auto" role="tablist" aria-label="Bagian laporan">
        <div class="flex items-center gap-1 min-w-max">
            <button type="button" role="tab" :aria-selected="(tab === 'isi').toString()" @click="tab = 'isi'"
                    :class="tab === 'isi' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]'"
                    class="px-4 py-2.5 text-sm font-medium border-b-2">
                Isi Laporan &amp; Pengesahan
            </button>
            <button type="button" role="tab" :aria-selected="(tab === 'lampiran').toString()" @click="tab = 'lampiran'"
                    :class="tab === 'lampiran' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]'"
                    class="px-4 py-2.5 text-sm font-medium border-b-2">
                Lampiran ({{ $lampiranCount }})
            </button>
            <button type="button" role="tab" :aria-selected="(tab === 'checklist').toString()" @click="tab = 'checklist'"
                    :class="tab === 'checklist' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]'"
                    class="px-4 py-2.5 text-sm font-medium border-b-2">
                Checklist SPI
            </button>
            <button type="button" role="tab" :aria-selected="(tab === 'riwayat').toString()" @click="tab = 'riwayat'"
                    :class="tab === 'riwayat' ? 'border-[#1B4F72] text-[#1B4F72]' : 'border-transparent text-[#475569] hover:text-[#0F172A]'"
                    class="px-4 py-2.5 text-sm font-medium border-b-2">
                Riwayat Persetujuan ({{ $laporan->persetujuans->count() }})
            </button>
        </div>
    </div>

    {{-- Tab 1: Document Preview --}}
    <div x-show="tab === 'isi'" role="tabpanel" class="panel p-6 sm:p-8 space-y-6">
        <div class="pb-4 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[#475569]">Pratinjau Dokumen Terstandar</p>
                <h2 class="font-doc text-xl font-semibold text-[#0F172A] mt-0.5">{{ $laporan->judul }}</h2>
            </div>
            <span class="font-code text-xs text-[#475569]">Kode Verifikasi: {{ $laporan->verificationCode() }}</span>
        </div>

        <div class="font-doc space-y-5 text-[15px] leading-relaxed text-[#0F172A]">
            @if($laporan->dasar_hukum)
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">Dasar Hukum</h3>
                    <p class="whitespace-pre-line">{{ $laporan->dasar_hukum }}</p>
                </div>
            @endif
            <div>
                <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">I. Pendahuluan</h3>
                <p class="whitespace-pre-line">{{ $laporan->pendahuluan }}</p>
            </div>
            <div>
                <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">II. Tujuan</h3>
                <p class="whitespace-pre-line">{{ $laporan->tujuan }}</p>
            </div>
            <div>
                <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">III. Pelaksanaan</h3>
                <p class="whitespace-pre-line">{{ $laporan->pelaksanaan }}</p>
            </div>
            <div>
                <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">IV. Hasil Kegiatan</h3>
                <p class="whitespace-pre-line">{{ $laporan->hasil }}</p>
            </div>
            <div>
                <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">V. Kesimpulan</h3>
                <p class="whitespace-pre-line">{{ $laporan->kesimpulan }}</p>
            </div>
            @if($laporan->saran)
                <div>
                    <h3 class="font-sans text-xs font-semibold uppercase tracking-wider text-[#1B4F72] mb-1">VI. Saran &amp; Rekomendasi</h3>
                    <p class="whitespace-pre-line">{{ $laporan->saran }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Tab 2: All Attachments --}}
    <div x-show="tab === 'lampiran'" x-cloak role="tabpanel" class="space-y-5">
        <section class="panel p-5">
            <h2 class="text-sm font-semibold text-[#0F172A] mb-3">A. Panduan Kegiatan (Otomatis Terverifikasi Kasubag)</h2>
            @if($laporan->panduan)
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-3.5">
                    <div>
                        <p class="font-code text-xs text-[#1B4F72]">{{ $laporan->panduan->kode_panduan }}</p>
                        <p class="text-sm font-medium text-[#0F172A]">{{ $laporan->panduan->judul_kegiatan }}</p>
                        <p class="text-xs text-[#475569]">Diverifikasi oleh {{ $laporan->panduan->verifikator?->name }} pada {{ $laporan->panduan->verified_at?->format('d/m/Y') }}</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('panduan.show', $laporan->panduan) }}" class="btn btn-secondary btn-sm">Lihat</a>
                        <a href="{{ route('panduan.download', $laporan->panduan) }}" class="btn btn-primary btn-sm">Unduh</a>
                    </div>
                </div>
            @else
                <p class="text-sm text-[#475569]">Tidak ada panduan kegiatan yang ditautkan pada laporan ini.</p>
            @endif
        </section>

        @if($selectedRapats->isNotEmpty())
        <section class="panel p-5">
            <h2 class="text-sm font-semibold text-[#0F172A] mb-3">B. Berita Acara Rapat ({{ $selectedRapats->count() }})</h2>
            @if($selectedRapats->isEmpty())
                <p class="text-sm text-[#475569]">Tidak ada lampiran berita acara rapat.</p>
            @else
                <div class="space-y-3">
                    @foreach($selectedRapats as $rapat)
                        <div class="rounded-[6px] border border-[#E2E8F0] p-4 space-y-1.5 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-[#0F172A]">{{ $rapat->jenisLabel() }} (<span class="font-code text-xs">{{ $rapat->kode_lampiran }}</span>)</span>
                                <span class="font-code text-xs text-[#475569]">{{ $rapat->tanggal->format('d/m/Y') }} · {{ $rapat->tempat }}</span>
                            </div>
                            <p class="text-xs text-[#475569]">Pimpinan Rapat: {{ $rapat->pimpinan_rapat }} · Peserta tercatat: {{ count($rapat->peserta ?? []) }} orang</p>
                            <p class="text-sm text-[#334155]"><strong>Agenda:</strong> {{ $rapat->agenda }}</p>
                            <p class="text-sm text-[#334155]"><strong>Kesimpulan:</strong> {{ $rapat->kesimpulan }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        @if(in_array('monev', $selectedLampiran, true) && $laporan->lampiranMonevs->isNotEmpty())
        <section class="panel p-5">
            <h2 class="text-sm font-semibold text-[#0F172A] mb-3">C. Monitoring &amp; Evaluasi ({{ $laporan->lampiranMonevs->count() }})</h2>
            @if($laporan->lampiranMonevs->isEmpty())
                <p class="text-sm text-[#475569]">Tidak ada lampiran Monitoring &amp; Evaluasi.</p>
            @else
                <div class="space-y-3">
                    @foreach($laporan->lampiranMonevs as $monev)
                        <div class="rounded-[6px] border border-[#E2E8F0] p-4 space-y-2 text-sm">
                            <p class="font-semibold text-[#0F172A]">
                                <span class="font-code text-xs text-[#1B4F72]">{{ $monev->kode_lampiran }}</span>
                                · Periode {{ $monev->periode_mulai->format('d/m/Y') }} s.d. {{ $monev->periode_selesai->format('d/m/Y') }}
                            </p>
                            <p class="text-sm text-[#334155]"><strong>Analisis:</strong> {{ $monev->analisis }}</p>
                            <p class="text-sm text-[#334155]"><strong>Rekomendasi:</strong> {{ $monev->rekomendasi }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        @if(in_array('biodata', $selectedLampiran, true))
        <section class="panel p-5">
            <h2 class="text-sm font-semibold text-[#0F172A] mb-3">D. Biodata Peserta Terverifikasi ({{ $approvedBiodata->count() }} disetujui dari {{ $laporan->lampiranBiodatas->count() }} masuk)</h2>
            @if($approvedBiodata->isEmpty())
                <p class="text-sm text-[#475569]">Belum ada biodata peserta berstatus disetujui untuk dicetak pada lampiran PDF.</p>
            @else
                <div class="space-y-3">
                    @foreach($approvedBiodata as $bio)
                        @php $fields = $bio->field_schema ?: $biodataType->fields; @endphp
                        <article class="rounded-[6px] border border-[#E2E8F0] p-4">
                            <h3 class="text-sm font-semibold text-[#0F172A]">{{ $bio->fieldValue('nama_lengkap') }}</h3>
                            <dl class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($fields as $field)
                                    @php $value = $bio->fieldValue($field['key']); @endphp
                                    <div>
                                        <dt class="text-xs font-medium text-[#475569]">{{ $field['label'] }}</dt>
                                        <dd class="text-xs text-[#334155] whitespace-pre-line">
                                            @if($field['type'] === 'repeater' && is_array($value))
                                                @foreach($value as $rowIndex => $row)
                                                    <p>
                                                        @foreach($field['fields'] as $child)
                                                            @if($child['type'] === 'file' && is_array($row[$child['key']] ?? null) && isset($row[$child['key']]['name']))
                                                                <a class="link-action" href="{{ route('laporan.lampiran.biodata.file', [$laporan, $bio, $field['key'] . '.' . $rowIndex . '.' . $child['key']]) }}">{{ $row[$child['key']]['name'] }}</a>
                                                            @else
                                                                {{ app(\App\Services\LampiranFieldService::class)->valueForDisplay($row[$child['key']] ?? null) }}
                                                            @endif
                                                            @if(! $loop->last) · @endif
                                                        @endforeach
                                                    </p>
                                                @endforeach
                                            @elseif($field['type'] === 'file' && is_array($value) && isset($value['name']))
                                                <a class="link-action" href="{{ route('laporan.lampiran.biodata.file', [$laporan, $bio, $field['key']]) }}">{{ $value['name'] }}</a>
                                            @else
                                                {{ app(\App\Services\LampiranFieldService::class)->valueForDisplay($value) ?: '-' }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        @if(in_array('dokumen', $selectedLampiran, true) && $laporan->lampiranDokumens->isNotEmpty())
        <section class="panel p-5">
            <h2 class="text-sm font-semibold text-[#0F172A] mb-3">E. Dokumen Pendukung Upload (SPD, SPT, dll.) ({{ $laporan->lampiranDokumens->count() }})</h2>
            @if($laporan->lampiranDokumens->isEmpty())
                <p class="text-sm text-[#475569]">Belum ada dokumen pendukung tambahan yang diunggah.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th>Jenis</th>
                                <th>Judul &amp; Nama Sistem</th>
                                <th>Ukuran</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($laporan->lampiranDokumens as $dok)
                                <tr>
                                    <td class="text-xs font-medium">{{ $dok->jenisLabel() }}</td>
                                    <td>
                                        <p class="text-sm font-medium">{{ $dok->judul_dokumen }}</p>
                                        <p class="font-code text-xs text-[#475569]">{{ $dok->file_name_sistem }}</p>
                                    </td>
                                    <td class="font-code text-xs text-[#475569]">{{ $dok->formattedSize() }}</td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('lampiran-dokumen.preview', $dok) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Preview</a>
                                        <a href="{{ route('lampiran-dokumen.download', $dok) }}" class="btn btn-primary btn-sm">Unduh</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @endif

        @foreach($laporan->lampiranEntries as $entry)
            @if(in_array($entry->type->slug, $selectedLampiran, true))
                <section class="panel p-5">
                    <h2 class="text-sm font-semibold text-[#0F172A] mb-3">{{ $entry->type->label }}</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($entry->field_schema ?: $entry->type->fields as $field)
                            @php $value = $entry->values[$field['key']] ?? null; @endphp
                            <div>
                                <dt class="text-xs font-medium text-[#475569]">{{ $field['label'] }}</dt>
                                <dd class="mt-0.5 text-sm text-[#0F172A] whitespace-pre-line">
                                    @if($field['type'] === 'repeater' && is_array($value))
                                        @foreach($value as $rowIndex => $row)
                                            <p>
                                                @foreach($field['fields'] as $child)
                                                    @if($child['type'] === 'file' && is_array($row[$child['key']] ?? null) && isset($row[$child['key']]['name']))
                                                        <a class="link-action" href="{{ route('laporan.lampiran.dynamic.file', [$laporan, $entry, $field['key'] . '.' . $rowIndex . '.' . $child['key']]) }}">{{ $row[$child['key']]['name'] }}</a>
                                                    @else
                                                        {{ app(\App\Services\LampiranFieldService::class)->valueForDisplay($row[$child['key']] ?? null) }}
                                                    @endif
                                                    @if(! $loop->last) · @endif
                                                @endforeach
                                            </p>
                                        @endforeach
                                    @elseif($field['type'] === 'file' && is_array($value) && isset($value['name']))
                                        <a class="link-action" href="{{ route('laporan.lampiran.dynamic.file', [$laporan, $entry, $field['key']]) }}">{{ $value['name'] }}</a>
                                    @elseif(is_array($value) && isset($value['name']))
                                        {{ $value['name'] }}
                                    @else
                                        {{ is_array($value) ? implode(', ', $value) : ($value ?: '-') }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        @endforeach
    </div>

    {{-- Tab 3: SPI Checklist Summary --}}
    <div x-show="tab === 'checklist'" x-cloak role="tabpanel" class="panel overflow-hidden">
        @if(! $latestSpi || $latestSpi->instrumenResults->isEmpty())
            <div class="p-6 text-sm text-[#475569]">
                Pemeriksaan checklist instrumen oleh SPI belum dilakukan pada laporan ini.
            </div>
        @else
            <div class="px-5 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-[#0F172A]">Hasil Checklist Instrumen Kelengkapan SPI</h2>
                    <p class="text-xs text-[#475569]">Diperiksa oleh {{ $latestSpi->reviewer?->name }} pada {{ $latestSpi->reviewed_at->format('d/m/Y H:i') }}</p>
                </div>
                <x-laporan.status-badge :status="$latestSpi->aksi" />
            </div>
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Butir Instrumen</th>
                            <th>Hasil</th>
                            <th>Catatan Item</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($latestSpi->instrumenResults as $res)
                            <tr>
                                <td class="font-code text-xs whitespace-nowrap">{{ $res->instrumenReview?->kode }}</td>
                                <td class="text-sm">{{ $res->instrumenReview?->pertanyaan_instrumen }}</td>
                                <td>
                                    @if($res->is_lengkap)
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#F0FDF4] border border-[#BBF7D0] text-xs font-medium text-[#166534]">Lengkap</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#FEF2F2] border border-[#FECACA] text-xs font-medium text-[#991B1B]">Tidak Lengkap</span>
                                    @endif
                                </td>
                                <td class="text-xs text-[#475569]">{{ $res->catatan_item ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Tab 4: Approval History --}}
    <div x-show="tab === 'riwayat'" x-cloak role="tabpanel" class="panel overflow-hidden">
        @if($laporan->persetujuans->isEmpty())
            <div class="p-6 text-sm text-[#475569]">Belum ada riwayat pemeriksaan persetujuan untuk laporan ini.</div>
        @else
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Tahap</th>
                            <th>Pemeriksa</th>
                            <th>Keputusan</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporan->persetujuans as $p)
                            <tr>
                                <td class="font-code text-xs whitespace-nowrap">{{ $p->reviewed_at->format('d/m/Y H:i') }}</td>
                                <td class="text-xs font-medium whitespace-nowrap">{{ $p->tahapLabel() }}</td>
                                <td class="text-sm">{{ $p->reviewer?->name }}</td>
                                <td><x-laporan.status-badge :status="$p->aksi" /></td>
                                <td class="text-sm text-[#334155]">{{ $p->catatan ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
