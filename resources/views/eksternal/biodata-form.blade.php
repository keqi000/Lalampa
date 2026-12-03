@extends('layouts.guest')

@section('title', 'Formulir Biodata Peserta | BPMP')

@section('guest-header-right')
    <span class="font-code text-xs px-2.5 py-1 rounded-[4px] bg-[#F1F5F9] text-[#334155] border border-[#CBD5E1]">
        {{ $laporan->kode_laporan }}
    </span>
@endsection

@section('content')
<div class="w-full max-w-2xl mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-6 kop-rule">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#1B4F72]">{{ $biodataType->label }}</p>
            <h1 class="page-title mt-1">{{ $laporan->judul }}</h1>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-[#475569]">
                <span>Tanggal Laporan: <strong class="text-[#0F172A]">{{ $laporan->tanggal_laporan->translatedFormat('d F Y') }}</strong></span>
                <span>Kategori: <strong class="text-[#0F172A]">{{ $laporan->kategori?->nama }}</strong></span>
                @if($laporan->biodata_link_expires_at)
                    <span>Batas Pengisian: <strong class="text-[#0F172A]">{{ $laporan->biodata_link_expires_at->translatedFormat('d F Y H:i') }}</strong></span>
                @endif
            </div>
        </div>

        <div class="mb-6 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-3 text-xs text-[#334155]">
            Data yang Anda kirimkan bersifat rahasia dan hanya dapat diverifikasi oleh panitia pembuat laporan BPMP untuk keperluan lampiran resmi kegiatan.
        </div>

        @include('components.ui.flash')

        <form method="POST" action="{{ route('eksternal.biodata.submit', ['token' => $laporan->biodata_token]) }}" enctype="multipart/form-data" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <x-laporan.dynamic-fields :fields="$biodataType->fields" />

            <div class="pt-3 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-[#475569]">Pastikan ejaan nama dan instansi sudah benar sebelum mengirim.</p>
                <button type="submit" :disabled="submitting" class="btn btn-primary">
                <span x-show="!submitting">Kirim {{ $biodataType->label }}</span>
                    <span x-show="submitting" x-cloak>Mengirim data...</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
