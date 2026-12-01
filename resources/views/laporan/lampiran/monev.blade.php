@extends('layouts.app')

@section('title', 'Lampiran Monev | ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / Lampiran Monev')

@section('content')
<div class="max-w-5xl space-y-6"
     x-data="{
         rows: [{ indikator: '', target: '', realisasi: '', persentase: '', status: 'Tercapai' }],
         recalc(row) {
             const t = parseFloat(row.target);
             const r = parseFloat(row.realisasi);
             if (!isNaN(t) && t > 0 && !isNaN(r)) {
                 row.persentase = ((r / t) * 100).toFixed(1) + '%';
             }
         }
     }">
    <div class="pb-4 kop-rule">
        <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</p>
        <h1 class="page-title mt-1">Lampiran Monitoring &amp; Evaluasi (Monev)</h1>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="monev" />

    <form method="POST" action="{{ route('laporan.lampiran.monev.store', $laporan) }}" class="panel p-5 sm:p-6 space-y-5">
        @csrf
        <h2 class="text-base font-semibold text-[#0F172A]">Tambah Data Monitoring &amp; Evaluasi</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="periode_mulai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Periode Mulai <span class="text-[#991B1B]">*</span></label>
                <input id="periode_mulai" name="periode_mulai" type="date" value="{{ old('periode_mulai', now()->startOfMonth()->toDateString()) }}" required class="input-field font-code">
            </div>
            <div>
                <label for="periode_selesai" class="block text-sm font-medium text-[#0F172A] mb-1.5">Periode Selesai <span class="text-[#991B1B]">*</span></label>
                <input id="periode_selesai" name="periode_selesai" type="date" value="{{ old('periode_selesai', now()->toDateString()) }}" required class="input-field font-code">
            </div>
        </div>

        <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="block text-sm font-medium text-[#0F172A]">Tabel Indikator Kinerja <span class="text-[#991B1B]">*</span></span>
                <button type="button" @click="rows.push({ indikator: '', target: '', realisasi: '', persentase: '', status: 'Tercapai' })" class="btn btn-secondary btn-sm">Tambah Indikator</button>
            </div>
            <div class="space-y-2">
                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2 items-center p-3 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC]">
                        <div class="lg:col-span-4">
                            <input :name="'indikator[' + idx + '][indikator]'" x-model="row.indikator" type="text" required placeholder="Nama indikator kinerja" aria-label="Indikator kinerja" class="input-field">
                        </div>
                        <div class="lg:col-span-2">
                            <input :name="'indikator[' + idx + '][target]'" x-model="row.target" @input="recalc(row)" type="text" required placeholder="Target" aria-label="Target" class="input-field font-code">
                        </div>
                        <div class="lg:col-span-2">
                            <input :name="'indikator[' + idx + '][realisasi]'" x-model="row.realisasi" @input="recalc(row)" type="text" required placeholder="Realisasi" aria-label="Realisasi" class="input-field font-code">
                        </div>
                        <div class="lg:col-span-1">
                            <input :name="'indikator[' + idx + '][persentase]'" x-model="row.persentase" type="text" placeholder="%" aria-label="Persentase capaian" class="input-field font-code">
                        </div>
                        <div class="lg:col-span-2">
                            <select :name="'indikator[' + idx + '][status]'" x-model="row.status" aria-label="Status capaian" class="input-field">
                                <option value="Tercapai">Tercapai</option>
                                <option value="Sebagian">Sebagian</option>
                                <option value="Belum Tercapai">Belum Tercapai</option>
                            </select>
                        </div>
                        <div class="lg:col-span-1 flex justify-end">
                            <button type="button" x-show="rows.length > 1" @click="rows.splice(idx, 1)" class="btn btn-danger-outline btn-sm">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div>
            <label for="analisis" class="block text-sm font-medium text-[#0F172A] mb-1.5">Analisis Capaian <span class="text-[#991B1B]">*</span></label>
            <textarea id="analisis" name="analisis" rows="3" required class="input-field">{{ old('analisis') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="kendala" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kendala Pelaksanaan</label>
                <textarea id="kendala" name="kendala" rows="3" class="input-field">{{ old('kendala') }}</textarea>
            </div>
            <div>
                <label for="rekomendasi" class="block text-sm font-medium text-[#0F172A] mb-1.5">Rekomendasi Perbaikan <span class="text-[#991B1B]">*</span></label>
                <textarea id="rekomendasi" name="rekomendasi" rows="3" required class="input-field">{{ old('rekomendasi') }}</textarea>
            </div>
        </div>

        <div class="pt-2 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
            <button type="submit" class="btn btn-primary">Simpan Lampiran Monev</button>
            <a href="{{ route('laporan.lampiran.biodata', $laporan) }}" class="btn btn-secondary">Lanjut ke Biodata Peserta</a>
        </div>
    </form>

    <section class="panel overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E2E8F0] bg-[#F8FAFC]">
            <h2 class="text-sm font-semibold text-[#0F172A]">Daftar Lampiran Monev ({{ $monevs->count() }})</h2>
        </div>
        @if($monevs->isEmpty())
            <div class="p-6 text-sm text-[#475569]">Belum ada data Monitoring &amp; Evaluasi yang tersimpan.</div>
        @else
            <div class="divide-y divide-[#E2E8F0]">
                @foreach($monevs as $item)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                        <div class="space-y-1.5 text-sm">
                            <p class="font-code text-xs text-[#1B4F72]">{{ $item->kode_lampiran }} · {{ $item->periode_mulai->format('d/m/Y') }} s.d. {{ $item->periode_selesai->format('d/m/Y') }}</p>
                            <p class="text-[#0F172A]"><strong>Analisis:</strong> {{ $item->analisis }}</p>
                            <p class="text-[#334155]"><strong>Rekomendasi:</strong> {{ $item->rekomendasi }}</p>
                            <p class="text-xs text-[#475569]">{{ count($item->indikator ?? []) }} indikator kinerja tercatat.</p>
                        </div>
                        <form method="POST" action="{{ route('laporan.lampiran.monev.destroy', [$laporan, $item]) }}" onsubmit="return confirm('Hapus lampiran monev ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm shrink-0">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
