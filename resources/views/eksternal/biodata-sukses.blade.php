@extends('layouts.guest')

@section('title', 'Biodata Terkirim | BPMP')

@section('content')
<div class="w-full max-w-xl mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-5 kop-rule">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#166534]">Pengiriman Berhasil</p>
            <h1 class="page-title mt-1">Biodata Anda Telah Diterima</h1>
            <p class="mt-1.5 text-sm text-[#475569]">
                Terima kasih. Biodata Anda telah masuk ke antrian verifikasi panitia untuk kegiatan <strong>{{ $laporan->judul }}</strong>.
            </p>
        </div>

        <dl class="divide-y divide-[#E2E8F0] text-sm border border-[#E2E8F0] rounded-[6px] bg-[#F8FAFC] px-4">
            <div class="py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                <dt class="text-[#475569]">Nama Lengkap</dt>
                <dd class="font-medium text-[#0F172A]">{{ $biodata->nama_lengkap }}</dd>
            </div>
            <div class="py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                <dt class="text-[#475569]">Jabatan</dt>
                <dd class="font-medium text-[#0F172A]">{{ $biodata->jabatan }}</dd>
            </div>
            <div class="py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                <dt class="text-[#475569]">Instansi</dt>
                <dd class="font-medium text-[#0F172A]">{{ $biodata->unit_kerja_instansi }}</dd>
            </div>
            <div class="py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                <dt class="text-[#475569]">Peran Kegiatan</dt>
                <dd class="font-medium text-[#0F172A]">{{ $biodata->peran_kegiatan ?: 'Peserta' }}</dd>
            </div>
            <div class="py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                <dt class="text-[#475569]">Status</dt>
                <dd><x-laporan.status-badge status="menunggu_verifikasi" /></dd>
            </div>
        </dl>

        <p class="mt-5 text-xs text-[#475569]">
            Anda dapat menutup halaman ini. Untuk koreksi data, silakan hubungi panitia kegiatan BPMP secara langsung.
        </p>
    </div>
</div>
@endsection
