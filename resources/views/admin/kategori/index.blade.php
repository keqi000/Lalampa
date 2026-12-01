@extends('layouts.admin')

@section('title', 'Manajemen Kategori')
@section('breadcrumb', 'Kategori Berkas')

@section('content')
<div class="space-y-6" x-data="{ editing: null }" @keydown.escape.window="editing = null">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Kategori &amp; Kode Singkatan Berkas</h1>
        <p class="mt-1 text-sm text-[#475569]">Kode kategori digunakan secara otomatis pada generator kode berkas dan nama file sistem BPMP.</p>
    </div>

    <form method="POST" action="{{ route('admin.kategori.store') }}" class="panel p-5 space-y-4">
        @csrf
        <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">Tambah Kategori Baru</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label for="nama" class="block text-xs font-medium text-[#475569] mb-1">Nama Kategori <span class="text-[#991B1B]">*</span></label>
                <input id="nama" name="nama" type="text" required placeholder="Contoh: Pengawasan Mutu" class="input-field">
            </div>
            <div>
                <label for="kode" class="block text-xs font-medium text-[#475569] mb-1">Kode (maks. 10) <span class="text-[#991B1B]">*</span></label>
                <input id="kode" name="kode" type="text" required maxlength="10" placeholder="PMU" class="input-field font-code uppercase">
            </div>
            <div>
                <label for="parent_id" class="block text-xs font-medium text-[#475569] mb-1">Induk Kategori</label>
                <select id="parent_id" name="parent_id" class="input-field">
                    <option value="">Kategori Utama</option>
                    @foreach($parents as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kode }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="urutan" class="block text-xs font-medium text-[#475569] mb-1">Urutan</label>
                <input id="urutan" name="urutan" type="number" min="0" value="0" class="input-field font-code">
            </div>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1">
                <label for="deskripsi" class="block text-xs font-medium text-[#475569] mb-1">Deskripsi</label>
                <input id="deskripsi" name="deskripsi" type="text" placeholder="Keterangan penggunaan kategori (opsional)" class="input-field">
            </div>
            <button type="submit" class="btn btn-primary shrink-0">Simpan Kategori</button>
        </div>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ledger-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama &amp; Hierarki</th>
                        <th>Dipakai Pada</th>
                        <th>Urutan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($kategoris as $kat)
                        <tr>
                            <td class="font-code text-xs font-semibold text-[#1B4F72] whitespace-nowrap">{{ $kat->kode }}</td>
                            <td>
                                <p class="font-medium text-sm text-[#0F172A]">{{ $kat->fullLabel() }}</p>
                                @if($kat->deskripsi)
                                    <p class="text-xs text-[#475569]">{{ $kat->deskripsi }}</p>
                                @endif
                            </td>
                            <td class="font-code text-xs text-[#475569] whitespace-nowrap">
                                {{ $kat->arsips_count }} arsip · {{ $kat->panduans_count }} panduan · {{ $kat->laporans_count }} laporan
                            </td>
                            <td class="font-code text-xs">{{ $kat->urutan }}</td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="editing = @js([
                                                'url' => route('admin.kategori.update', $kat),
                                                'nama' => $kat->nama,
                                                'kode' => $kat->kode,
                                                'parent_id' => (string) ($kat->parent_id ?? ''),
                                                'urutan' => $kat->urutan,
                                                'deskripsi' => $kat->deskripsi ?? '',
                                            ])"
                                            class="btn btn-secondary btn-sm">Ubah</button>
                                    <form method="POST" action="{{ route('admin.kategori.destroy', $kat) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="editing !== null" x-cloak role="dialog" aria-modal="true" aria-labelledby="edit-kat-title" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F172A]/50">
        <div @click.outside="editing = null" class="w-full max-w-md bg-white rounded-[8px] border border-[#CBD5E1] shadow-[0_10px_25px_rgba(15,23,42,0.12)] p-6 space-y-4">
            <h2 id="edit-kat-title" class="text-base font-semibold text-[#0F172A]">Ubah Kategori</h2>
            <template x-if="editing">
                <form method="POST" :action="editing.url" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="ek_nama" class="block text-xs font-medium mb-1">Nama Kategori</label>
                        <input id="ek_nama" name="nama" type="text" x-model="editing.nama" required class="input-field">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="ek_kode" class="block text-xs font-medium mb-1">Kode</label>
                            <input id="ek_kode" name="kode" type="text" x-model="editing.kode" required maxlength="10" class="input-field font-code uppercase">
                        </div>
                        <div>
                            <label for="ek_urutan" class="block text-xs font-medium mb-1">Urutan</label>
                            <input id="ek_urutan" name="urutan" type="number" x-model="editing.urutan" class="input-field font-code">
                        </div>
                    </div>
                    <div>
                        <label for="ek_parent" class="block text-xs font-medium mb-1">Induk Kategori</label>
                        <select id="ek_parent" name="parent_id" x-model="editing.parent_id" class="input-field">
                            <option value="">Kategori Utama</option>
                            @foreach($parents as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }} ({{ $p->kode }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ek_desk" class="block text-xs font-medium mb-1">Deskripsi</label>
                        <input id="ek_desk" name="deskripsi" type="text" x-model="editing.deskripsi" class="input-field">
                    </div>
                    <div class="pt-3 border-t border-[#E2E8F0] flex justify-end gap-2">
                        <button type="button" @click="editing = null" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection
