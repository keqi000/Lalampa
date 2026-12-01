@extends('layouts.app')

@section('title', 'Lampiran Rapat Rutin | ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / Lampiran Rapat Rutin')

@section('content')
<div class="max-w-5xl space-y-6">
    <div class="pb-4 kop-rule">
        <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</p>
        <h1 class="page-title mt-1">Lampiran Rapat Rutin</h1>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="rapat-rutin" />

    @include('laporan.lampiran._rapat-form', [
        'title' => 'Rapat Rutin',
        'storeRoute' => route('laporan.lampiran.rapat-rutin.store', $laporan),
        'nextRoute' => route('laporan.lampiran.rapat-tidak-rutin', $laporan),
        'nextLabel' => 'Rapat Tidak Rutin',
    ])
</div>
@endsection
