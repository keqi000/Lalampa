<div class="space-y-6" x-data="{ peserta: [{ nama: '', jabatan: '', unit: '' }] }">
    <form method="POST" action="{{ $storeRoute }}" class="panel p-5 sm:p-6 space-y-5">
        @csrf
        <h2 class="text-base font-semibold text-[#0F172A]">Tambah Berita Acara {{ $title }}</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="tanggal" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tanggal Rapat <span class="text-[#991B1B]">*</span></label>
                <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->toDateString()) }}" required class="input-field font-code">
            </div>
            <div>
                <label for="waktu" class="block text-sm font-medium text-[#0F172A] mb-1.5">Waktu</label>
                <input id="waktu" name="waktu" type="text" value="{{ old('waktu') }}" placeholder="09.00 s.d. 12.00 WITA" class="input-field">
            </div>
            <div>
                <label for="tempat" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tempat <span class="text-[#991B1B]">*</span></label>
                <input id="tempat" name="tempat" type="text" value="{{ old('tempat') }}" required placeholder="Ruang Rapat BPMP" class="input-field">
            </div>
            <div>
                <label for="pimpinan_rapat" class="block text-sm font-medium text-[#0F172A] mb-1.5">Pimpinan Rapat <span class="text-[#991B1B]">*</span></label>
                <input id="pimpinan_rapat" name="pimpinan_rapat" type="text" value="{{ old('pimpinan_rapat') }}" required placeholder="Nama pimpinan rapat" class="input-field">
            </div>
        </div>

        <div>
            <label for="agenda" class="block text-sm font-medium text-[#0F172A] mb-1.5">Agenda Rapat <span class="text-[#991B1B]">*</span></label>
            <textarea id="agenda" name="agenda" rows="2" required class="input-field">{{ old('agenda') }}</textarea>
        </div>

        <div class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="block text-sm font-medium text-[#0F172A]">Daftar Peserta Inti / Notulen <span class="text-[#991B1B]">*</span></span>
                <button type="button" @click="peserta.push({ nama: '', jabatan: '', unit: '' })" class="btn btn-secondary btn-sm">Tambah Baris Peserta</button>
            </div>
            <div class="space-y-2">
                <template x-for="(row, idx) in peserta" :key="idx">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                        <div class="sm:col-span-4">
                            <input :name="'peserta[' + idx + '][nama]'" x-model="row.nama" type="text" required placeholder="Nama peserta" aria-label="Nama peserta" class="input-field">
                        </div>
                        <div class="sm:col-span-4">
                            <input :name="'peserta[' + idx + '][jabatan]'" x-model="row.jabatan" type="text" placeholder="Jabatan" aria-label="Jabatan peserta" class="input-field">
                        </div>
                        <div class="sm:col-span-3">
                            <input :name="'peserta[' + idx + '][unit]'" x-model="row.unit" type="text" placeholder="Unit kerja" aria-label="Unit kerja peserta" class="input-field">
                        </div>
                        <div class="sm:col-span-1 flex justify-end">
                            <button type="button" x-show="peserta.length > 1" @click="peserta.splice(idx, 1)" class="btn btn-danger-outline btn-sm" aria-label="Hapus baris peserta">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div>
            <label for="notulen" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ringkasan Notulen <span class="text-[#991B1B]">*</span></label>
            <textarea id="notulen" name="notulen" rows="4" required class="input-field">{{ old('notulen') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="kesimpulan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kesimpulan <span class="text-[#991B1B]">*</span></label>
                <textarea id="kesimpulan" name="kesimpulan" rows="3" required class="input-field">{{ old('kesimpulan') }}</textarea>
            </div>
            <div>
                <label for="tindak_lanjut" class="block text-sm font-medium text-[#0F172A] mb-1.5">Tindak Lanjut</label>
                <textarea id="tindak_lanjut" name="tindak_lanjut" rows="3" class="input-field">{{ old('tindak_lanjut') }}</textarea>
            </div>
        </div>

        <div class="pt-2 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-2">
            <button type="submit" class="btn btn-primary">Simpan Berita Acara</button>
            <a href="{{ $nextRoute }}" class="btn btn-secondary">Lanjut ke {{ $nextLabel }}</a>
        </div>
    </form>

    <section class="panel overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E2E8F0] bg-[#F8FAFC]">
            <h2 class="text-sm font-semibold text-[#0F172A]">Daftar {{ $title }} Tersimpan ({{ $rapats->count() }})</h2>
        </div>
        @if($rapats->isEmpty())
            <div class="p-6 text-sm text-[#475569]">Belum ada berita acara {{ strtolower($title) }} yang ditambahkan.</div>
        @else
            <div class="divide-y divide-[#E2E8F0]">
                @foreach($rapats as $item)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                        <div class="space-y-1 text-sm">
                            <p class="font-code text-xs text-[#1B4F72]">{{ $item->kode_lampiran }} · {{ $item->tanggal->format('d/m/Y') }} {{ $item->waktu }}</p>
                            <p class="font-semibold text-[#0F172A]">{{ $item->agenda }}</p>
                            <p class="text-xs text-[#475569]">Tempat: {{ $item->tempat }} · Pimpinan: {{ $item->pimpinan_rapat }} · {{ count($item->peserta ?? []) }} peserta</p>
                            <p class="text-sm text-[#334155]">{{ $item->kesimpulan }}</p>
                        </div>
                        <form method="POST" action="{{ route('laporan.lampiran.rapat.destroy', [$laporan, $item]) }}" onsubmit="return confirm('Hapus berita acara rapat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm shrink-0">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
