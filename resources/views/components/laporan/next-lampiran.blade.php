@props(['laporan', 'current'])

@php
    $selectedTypes = \App\Models\LampiranType::whereIn('slug', $laporan->lampiran_types ?? [])
        ->orderBy('sort_order')
        ->get();
    $currentIndex = $selectedTypes->search(fn ($type) => $type->slug === $current);
    $nextType = $currentIndex === false ? null : $selectedTypes->get($currentIndex + 1);
    $url = $nextType
        ? ($nextType->external
            ? route('laporan.lampiran.biodata', $laporan)
            : route('laporan.lampiran.dynamic', [$laporan, $nextType->slug]))
        : route('laporan.show', $laporan);
    $label = $nextType
        ? $nextType->label
        : 'Pratinjau & Kirim';
@endphp

<a href="{{ $url }}" class="btn btn-secondary">Lanjut ke {{ $label }}</a>
