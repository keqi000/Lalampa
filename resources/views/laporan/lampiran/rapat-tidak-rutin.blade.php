@extends('layouts.app')

@section('title', 'Lampiran Rapat Tidak Rutin | ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / Lampiran Rapat Tidak Rutin')

@section('content')
<div class="max-w-5xl space-y-6">
    <div class="pb-4 kop-rule">
        <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</p>
        <h1 class="page-title mt-1">Lampiran Rapat Tidak Rutin</h1>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="rapat-tidak-rutin" />

    @include('laporan.lampiran._rapat-form', [
        'title' => 'Rapat Tidak Rutin',
        'storeRoute' => route('laporan.lampiran.rapat-tidak-rutin.store', $laporan),
        'nextRoute' => route('laporan.lampiran.monev', $laporan),
        'nextLabel' => 'Lampiran Monev',
    ])
</div>
@endsection
