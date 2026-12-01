@extends('layouts.admin')

@section('title', 'Konfigurasi Sistem')
@section('breadcrumb', 'Konfigurasi Sistem')

@section('content')
@php
    $groupTitles = [
        'instansi' => 'Identitas Instansi & Kop Surat',
        'pdf' => 'Standar Lembar Pengesahan & Tata Letak PDF',
        'penamaan' => 'Pola Kode Berkas & Nama File Otomatis',
        'email' => 'Identitas Pengirim Email Notifikasi',
    ];
@endphp
<div class="max-w-4xl space-y-6">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Konfigurasi Sistem BPMP</h1>
        <p class="mt-1 text-sm text-[#475569]">Perubahan di sini langsung berlaku pada kop surat PDF, Lembar Pengesahan, dan pola penamaan berkas standar.</p>
    </div>

    <form method="POST" action="{{ route('admin.konfigurasi.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach($groups as $grupKey => $items)
            <section class="panel p-5 sm:p-6 space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">{{ $groupTitles[$grupKey] ?? ucfirst($grupKey) }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($items as $item)
                        <div class="{{ strlen((string) $item->value) > 45 ? 'md:col-span-2' : '' }}">
                            <label for="konfig_{{ $item->key }}" class="block text-sm font-medium text-[#0F172A] mb-1.5">{{ $item->label }}</label>
                            <input id="konfig_{{ $item->key }}"
                                   name="konfig[{{ $item->key }}]"
                                   type="text"
                                   value="{{ old('konfig.' . $item->key, $item->value) }}"
                                   class="input-field {{ in_array($grupKey, ['penamaan', 'pdf'], true) ? 'font-code text-xs' : '' }}">
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">Simpan Seluruh Konfigurasi</button>
        </div>
    </form>
</div>
@endsection
