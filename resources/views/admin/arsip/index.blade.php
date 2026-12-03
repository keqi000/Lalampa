@extends('layouts.admin')

@section('title', 'Kelola Semua Arsip')
@section('breadcrumb', 'Kelola Semua Arsip')

@section('content')
<div class="space-y-6" x-data="{ editing: null }" @keydown.escape.window="editing = null">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Kelola Seluruh Berkas Arsip</h1>
            <p class="mt-1 text-sm text-[#475569]">Perbaiki metadata, pindahkan kategori, hapus sementara, atau pulihkan berkas arsip yang terhapus.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.arsip.index') }}" class="btn {{ ! $trashed ? 'btn-primary' : 'btn-secondary' }} btn-sm">Arsip Aktif</a>
            <a href="{{ route('admin.arsip.index', ['trashed' => 1]) }}" class="btn {{ $trashed ? 'btn-primary' : 'btn-secondary' }} btn-sm">Terhapus ({{ $trashedCount }})</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.arsip.index') }}" data-ajax-filter="admin-arsips" class="panel p-4 flex gap-2.5">
        @if($trashed)<input type="hidden" name="trashed" value="1">@endif
        <input name="q" type="search" value="{{ $q }}" placeholder="Cari kode berkas, judul, atau nama file..." class="input-field flex-1" aria-label="Cari arsip">
        <a href="{{ route('admin.arsip.index', $trashed ? ['trashed' => 1] : []) }}" data-filter-reset="admin-arsips" class="btn btn-secondary">Reset Filter</a>
    </form>

    <div data-ajax-list="admin-arsips" class="space-y-4">
    @if($arsips->isEmpty())
        <x-ui.empty-state
            :title="$trashed ? 'Tidak ada berkas di tempat sampah' : 'Belum ada berkas arsip'"
            description="Berkas yang diunggah pegawai atau laporan yang disahkan akan muncul di daftar ini."
        />
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Kode Berkas</th>
                            <th>Judul &amp; File Sistem</th>
                            <th>Kategori</th>
                            <th>Pengunggah</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($arsips as $arsip)
                            <tr>
                                <td class="font-code text-xs text-[#1B4F72] whitespace-nowrap">{{ $arsip->kode_berkas }}</td>
                                <td>
                                    <p class="text-sm font-medium text-[#0F172A]">{{ $arsip->judul }}</p>
                                    <p class="font-code text-xs text-[#475569]">{{ $arsip->file_name_sistem }}</p>
                                </td>
                                <td class="text-xs text-[#334155]">{{ $arsip->kategori?->nama }}</td>
                                <td class="text-xs text-[#334155]">{{ $arsip->user?->name }}</td>
                                <td class="text-right whitespace-nowrap">
                                    @if($trashed)
                                        <form method="POST" action="{{ route('admin.arsip.restore', $arsip->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">Pulihkan</button>
                                        </form>
                                    @else
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="editing = @js([
                                                        'url' => route('admin.arsip.update', $arsip),
                                                        'judul' => $arsip->judul,
                                                        'kategori_id' => (string) $arsip->kategori_id,
                                                        'tahun' => $arsip->tahun,
                                                        'bulan' => $arsip->bulan,
                                                        'deskripsi' => $arsip->deskripsi ?? '',
                                                    ])"
                                                    class="btn btn-secondary btn-sm">Metadata</button>
                                            <form method="POST" action="{{ route('admin.arsip.destroy', $arsip) }}" onsubmit="return confirm('Pindahkan arsip ini ke daftar terhapus?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
    <x-ui.pagination :paginator="$arsips" />
    </div>

    <div x-show="editing !== null" x-cloak role="dialog" aria-modal="true" aria-labelledby="edit-arsip-title" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F172A]/50">
        <div @click.outside="editing = null" class="w-full max-w-lg bg-white rounded-[8px] border border-[#CBD5E1] shadow-[0_10px_25px_rgba(15,23,42,0.12)] p-6 space-y-4">
            <h2 id="edit-arsip-title" class="text-base font-semibold text-[#0F172A]">Ubah Metadata Arsip</h2>
            <template x-if="editing">
                <form method="POST" :action="editing.url" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="ea_judul" class="block text-xs font-medium mb-1">Judul</label>
                        <input id="ea_judul" name="judul" type="text" x-model="editing.judul" required class="input-field">
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="ea_kat" class="block text-xs font-medium mb-1">Kategori</label>
                            <select id="ea_kat" name="kategori_id" x-model="editing.kategori_id" class="input-field">
                                @foreach($kategoris as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="ea_thn" class="block text-xs font-medium mb-1">Tahun</label>
                            <input id="ea_thn" name="tahun" type="number" x-model="editing.tahun" required class="input-field font-code">
                        </div>
                        <div>
                            <label for="ea_bln" class="block text-xs font-medium mb-1">Bulan</label>
                            <input id="ea_bln" name="bulan" type="number" min="1" max="12" x-model="editing.bulan" required class="input-field font-code">
                        </div>
                    </div>
                    <div>
                        <label for="ea_desk" class="block text-xs font-medium mb-1">Deskripsi</label>
                        <textarea id="ea_desk" name="deskripsi" rows="3" x-model="editing.deskripsi" class="input-field"></textarea>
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
