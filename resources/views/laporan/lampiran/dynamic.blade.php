@extends('layouts.app')

@section('title', $type->label . ' | ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / ' . $type->label)

@section('content')
<div class="max-w-5xl space-y-6">
    <div class="pb-4 kop-rule">
        <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</p>
        <h1 class="page-title mt-1">{{ $type->label }}</h1>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="{{ $type->slug }}" />

    <form method="POST" action="{{ route('laporan.lampiran.dynamic.store', [$laporan, $type->slug]) }}" enctype="multipart/form-data" class="panel p-5 sm:p-6 space-y-5">
        @csrf
        <h2 class="text-base font-semibold text-[#0F172A]">Tambah {{ $type->label }}</h2>
        <x-laporan.dynamic-fields :fields="$type->fields" />
        <div class="pt-2 border-t border-[#E2E8F0] flex justify-between gap-2">
            <button type="submit" class="btn btn-primary">Simpan {{ $type->label }}</button>
            <x-laporan.next-lampiran :laporan="$laporan" :current="$type->slug" />
        </div>
    </form>

    <section class="panel overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E2E8F0] bg-[#F8FAFC]">
            <h2 class="text-sm font-semibold text-[#0F172A]">Data Tersimpan ({{ $entries->count() }})</h2>
        </div>
        @if($entries->isEmpty())
            <div class="p-6 text-sm text-[#475569]">Belum ada {{ strtolower($type->label) }} yang ditambahkan.</div>
        @else
            <div class="divide-y divide-[#E2E8F0]">
                @foreach($entries as $entry)
                    <article class="p-5 flex flex-col sm:flex-row sm:justify-between gap-4">
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                            @foreach($entry->field_schema ?: $type->fields as $field)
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
                        <form method="POST" action="{{ route('laporan.lampiran.dynamic.destroy', [$laporan, $entry]) }}" onsubmit="return confirm('Hapus data lampiran ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
