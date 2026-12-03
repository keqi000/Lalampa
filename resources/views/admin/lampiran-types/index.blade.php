@extends('layouts.admin')

@section('title', 'Pengaturan Jenis Lampiran')
@section('breadcrumb', 'Jenis & Isi Lampiran')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Jenis &amp; Isi Lampiran</h1>
        <p class="mt-1 text-sm text-[#475569]">Buat formulir lampiran dengan menambahkan nama isian, memilih jenis jawabannya, dan menentukan isian yang wajib diisi. Tidak perlu mengatur kode atau format khusus.</p>
    </div>

    <section class="panel p-5 sm:p-6 space-y-4">
        <div>
            <h2 class="text-base font-semibold text-[#0F172A]">Tambah Jenis Lampiran</h2>
            <p class="mt-1 text-xs text-[#475569]">Contoh nama: Lampiran Rapat Koordinasi atau Lampiran Kunjungan Lapangan.</p>
        </div>
        <form method="POST" action="{{ route('admin.lampiran-types.store') }}" class="space-y-4"
              x-data="{ label: @js(old('label', '')), makeSlug(value) { return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') } }">
            @csrf
            <input type="hidden" name="slug" :value="makeSlug(label)">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label for="new_label" class="block text-sm font-medium mb-1.5">Nama Lampiran</label>
                    <input id="new_label" name="label" x-model="label" value="{{ old('label') }}" required maxlength="150" class="input-field" placeholder="Contoh: Lampiran Kunjungan Lapangan">
                    @error('label')<p class="mt-1 text-xs text-[#991B1B]">{{ $message }}</p>@enderror
                    @error('slug')<p class="mt-1 text-xs text-[#991B1B]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="new_sort_order" class="block text-sm font-medium mb-1.5">Urutan Tampil</label>
                    <input id="new_sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $types->count() + 1) }}" required class="input-field">
                </div>
            </div>

            <x-admin.lampiran-field-builder :fields="[]" builder-id="new-type" />

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[#E2E8F0]">
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') === '1') class="w-4 h-4 rounded-[4px]">
                    Tersedia untuk laporan baru
                </label>
                <button type="submit" class="btn btn-primary">Tambah Lampiran</button>
            </div>
        </form>
    </section>

    @foreach($types as $type)
        <section class="panel p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-[#0F172A]">{{ $type->label }}</h2>
                    <p class="text-xs text-[#475569]">{{ number_format($type->entries_count) }} isian lampiran sudah tersimpan</p>
                </div>
                @if($type->external)
                    <span class="text-xs px-2 py-1 rounded border border-[#CBD5E1] bg-[#F8FAFC]">Form biodata peserta</span>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.lampiran-types.update', $type) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label for="label_{{ $type->id }}" class="block text-sm font-medium mb-1.5">Nama Lampiran</label>
                        <input id="label_{{ $type->id }}" name="label" value="{{ $type->label }}" required maxlength="150" class="input-field">
                    </div>
                    <div>
                        <label for="order_{{ $type->id }}" class="block text-sm font-medium mb-1.5">Urutan Tampil</label>
                        <input id="order_{{ $type->id }}" name="sort_order" type="number" min="0" value="{{ $type->sort_order }}" required class="input-field">
                    </div>
                </div>

                @if($type->external)
                    <p class="rounded-[6px] border border-[#BFDBFE] bg-[#EFF6FF] px-3 py-2 text-xs text-[#1E40AF]">
                        Agar biodata tetap dapat diverifikasi, isian Nama Lengkap, Jabatan, dan Unit Kerja/Instansi harus tetap wajib diisi.
                    </p>
                @endif

                <x-admin.lampiran-field-builder :fields="$type->fields" builder-id="type-{{ $type->id }}" />

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[#E2E8F0]">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" name="is_active" value="1" @checked($type->is_active) class="w-4 h-4 rounded-[4px]">
                        Tersedia untuk laporan baru
                    </label>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </section>
    @endforeach
</div>
@endsection
