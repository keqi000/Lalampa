@extends('layouts.admin')

@section('title', 'Master Instrumen Review SPI')
@section('breadcrumb', 'Instrumen Review SPI')

@section('content')
<div class="space-y-6" x-data="{ editing: null }" @keydown.escape.window="editing = null">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Master Checklist Instrumen Review SPI</h1>
        <p class="mt-1 text-sm text-[#475569]">Kelola butir pemeriksaan kelengkapan laporan tahap 1 (SPI). Butir bertanda Wajib harus berstatus Lengkap agar laporan dapat diteruskan ke Kasubag.</p>
    </div>

    <form method="POST" action="{{ route('admin.instrumen.store') }}" class="panel p-5 space-y-4">
        @csrf
        <h2 class="text-sm font-semibold uppercase tracking-wider text-[#1B4F72]">Tambah Butir Instrumen Baru</h2>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-2">
                <label for="kode" class="block text-xs font-medium text-[#475569] mb-1">Kode <span class="text-[#991B1B]">*</span></label>
                <input id="kode" name="kode" type="text" required placeholder="INS-10" class="input-field font-code uppercase">
            </div>
            <div class="sm:col-span-8">
                <label for="pertanyaan_instrumen" class="block text-xs font-medium text-[#475569] mb-1">Pertanyaan / Kriteria Kelengkapan <span class="text-[#991B1B]">*</span></label>
                <input id="pertanyaan_instrumen" name="pertanyaan_instrumen" type="text" required placeholder="Contoh: Kesesuaian lampiran daftar hadir dengan jumlah peserta" class="input-field">
            </div>
            <div class="sm:col-span-2">
                <label for="urutan" class="block text-xs font-medium text-[#475569] mb-1">Urutan</label>
                <input id="urutan" name="urutan" type="number" min="0" value="{{ $instrumens->count() + 1 }}" class="input-field font-code">
            </div>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1">
                <label for="deskripsi" class="block text-xs font-medium text-[#475569] mb-1">Penjelasan Panduan Pemeriksa</label>
                <input id="deskripsi" name="deskripsi" type="text" placeholder="Detail hal yang diperiksa SPI (opsional)" class="input-field">
            </div>
            <label class="inline-flex items-center gap-2 min-h-[40px] px-3 rounded-[6px] border border-[#CBD5E1] bg-white text-sm">
                <input type="checkbox" name="wajib" value="1" checked class="w-4 h-4">
                <span>Wajib Lengkap</span>
            </label>
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="btn btn-primary shrink-0">Tambah Instrumen</button>
        </div>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ledger-table">
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Kode</th>
                        <th>Butir Instrumen</th>
                        <th>Sifat</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($instrumens as $ins)
                        <tr>
                            <td class="font-code text-xs">{{ $ins->urutan }}</td>
                            <td class="font-code text-xs font-semibold text-[#1B4F72] whitespace-nowrap">{{ $ins->kode }}</td>
                            <td>
                                <p class="text-sm font-medium text-[#0F172A]">{{ $ins->pertanyaan_instrumen }}</p>
                                @if($ins->deskripsi)
                                    <p class="text-xs text-[#475569] mt-0.5">{{ $ins->deskripsi }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($ins->wajib)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#FEF2F2] border border-[#FECACA] text-xs font-medium text-[#991B1B]">Wajib</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#F1F5F9] border border-[#CBD5E1] text-xs font-medium text-[#334155]">Opsional</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($ins->is_active)
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#F0FDF4] border border-[#BBF7D0] text-xs font-medium text-[#166534]">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-[4px] bg-[#F1F5F9] border border-[#CBD5E1] text-xs font-medium text-[#475569]">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="editing = @js([
                                                'url' => route('admin.instrumen.update', $ins),
                                                'kode' => $ins->kode,
                                                'pertanyaan_instrumen' => $ins->pertanyaan_instrumen,
                                                'deskripsi' => $ins->deskripsi ?? '',
                                                'urutan' => $ins->urutan,
                                                'wajib' => $ins->wajib,
                                                'is_active' => $ins->is_active,
                                            ])"
                                            class="btn btn-secondary btn-sm">Ubah</button>
                                    <form method="POST" action="{{ route('admin.instrumen.destroy', $ins) }}" onsubmit="return confirm('Hapus atau nonaktifkan instrumen ini?')">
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

    <div x-show="editing !== null" x-cloak role="dialog" aria-modal="true" aria-labelledby="edit-ins-title" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F172A]/50">
        <div @click.outside="editing = null" class="w-full max-w-lg bg-white rounded-[8px] border border-[#CBD5E1] shadow-[0_10px_25px_rgba(15,23,42,0.12)] p-6 space-y-4">
            <h2 id="edit-ins-title" class="text-base font-semibold text-[#0F172A]">Ubah Instrumen SPI</h2>
            <template x-if="editing">
                <form method="POST" :action="editing.url" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="ei_kode" class="block text-xs font-medium mb-1">Kode</label>
                            <input id="ei_kode" name="kode" type="text" x-model="editing.kode" required class="input-field font-code uppercase">
                        </div>
                        <div>
                            <label for="ei_urutan" class="block text-xs font-medium mb-1">Urutan</label>
                            <input id="ei_urutan" name="urutan" type="number" x-model="editing.urutan" class="input-field font-code">
                        </div>
                    </div>
                    <div>
                        <label for="ei_pert" class="block text-xs font-medium mb-1">Pertanyaan Instrumen</label>
                        <input id="ei_pert" name="pertanyaan_instrumen" type="text" x-model="editing.pertanyaan_instrumen" required class="input-field">
                    </div>
                    <div>
                        <label for="ei_desk" class="block text-xs font-medium mb-1">Penjelasan</label>
                        <textarea id="ei_desk" name="deskripsi" rows="2" x-model="editing.deskripsi" class="input-field"></textarea>
                    </div>
                    <div class="flex flex-wrap gap-4 pt-1">
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="wajib" value="1" :checked="editing.wajib">
                            <span>Wajib Lengkap</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_active" value="1" :checked="editing.is_active">
                            <span>Aktif digunakan SPI</span>
                        </label>
                    </div>
                    <div class="pt-3 border-t border-[#E2E8F0] flex justify-end gap-2">
                        <button type="button" @click="editing = null" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection
