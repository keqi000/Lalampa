@extends('layouts.guest')

@section('title', 'Tautan Biodata Tidak Aktif | BPMP')

@section('content')
<div class="w-full max-w-lg mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-4 kop-rule">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#92400E]">Tautan Ditutup</p>
            <h1 class="page-title mt-1">Formulir Biodata Tidak Dapat Diakses</h1>
        </div>

        <p class="text-sm text-[#334155]">{{ $reason }}</p>

        @if($laporan)
            <div class="mt-4 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-3 text-xs text-[#475569]">
                Kegiatan terkait: <strong class="text-[#0F172A]">{{ $laporan->judul }}</strong> (<span class="font-code">{{ $laporan->kode_laporan }}</span>)
            </div>
        @endif

        <p class="mt-5 text-xs text-[#475569]">
            Apabila Anda masih perlu mengisi biodata kegiatan, hubungi panitia BPMP untuk membuka kembali tautan resmi.
        </p>
    </div>
</div>
@endsection
