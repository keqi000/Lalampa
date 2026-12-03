@props(['fields' => [], 'builderId' => 'field-builder'])

<div x-data="lampiranFieldBuilder(@js($fields), @js($builderId))" data-lampiran-field-builder class="space-y-3">
    <input type="hidden" name="fields_json" :value="serialize()">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h3 class="text-sm font-semibold text-[#0F172A]">Isi yang perlu dimasukkan</h3>
            <p class="text-xs text-[#475569]">Nama isian akan dilihat pembuat laporan. Pilih jenis jawaban dan tandai jika wajib diisi.</p>
        </div>
        <button type="button" @click="addField()" class="btn btn-secondary btn-sm">Tambah Isian</button>
    </div>

    @error('fields_json')
        <p class="text-sm text-[#991B1B]" role="alert">{{ $message }}</p>
    @enderror

    <template x-if="fields.length === 0">
        <p class="rounded-[6px] border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-4 text-sm text-[#475569]">
            Belum ada isian. Tekan “Tambah Isian” untuk mulai membuat formulir.
        </p>
    </template>

    <template x-for="(field, index) in fields" :key="field.id">
        <section class="rounded-[6px] border border-[#CBD5E1] bg-[#F8FAFC] p-4 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_minmax(180px,0.7fr)_auto] gap-3 items-end">
                <div>
                    <label :for="`lampiran-field-label-${field.id}`" class="block text-xs font-medium text-[#475569] mb-1">Nama isian</label>
                    <input :id="`lampiran-field-label-${field.id}`" type="text" x-model="field.label" required maxlength="150" class="input-field" placeholder="Contoh: Tanggal kegiatan">
                </div>
                <div>
                    <label :for="`lampiran-field-type-${field.id}`" class="block text-xs font-medium text-[#475569] mb-1">Jenis jawaban</label>
                    <select :id="`lampiran-field-type-${field.id}`" x-model="field.type" @change="fieldTypeChanged(field)" class="input-field">
                        <option value="text">Teks singkat</option>
                        <option value="textarea">Teks panjang</option>
                        <option value="number">Angka</option>
                        <option value="date">Tanggal</option>
                        <option value="email">Alamat email</option>
                        <option value="select">Pilihan dari daftar</option>
                        <option value="file">Unggah berkas</option>
                        <option value="repeater">Daftar isian berulang</option>
                    </select>
                </div>
                <button type="button" @click="removeField(index)" class="btn btn-danger-outline btn-sm">Hapus Isian</button>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-[#334155]">
                <input type="checkbox" x-model="field.required" class="w-4 h-4 rounded-[4px]">
                Wajib diisi
            </label>

            <div x-show="field.type === 'select'" x-cloak class="space-y-2 border-t border-[#E2E8F0] pt-3">
                <p class="text-xs font-medium text-[#475569]">Pilihan jawaban</p>
                <template x-for="(option, optionIndex) in field.options" :key="option.id">
                    <div class="flex gap-2">
                        <input type="text" x-model="option.label" :required="field.type === 'select'" :aria-label="`Pilihan ${optionIndex + 1}`" class="input-field" placeholder="Contoh: Peserta">
                        <button type="button" @click="removeOption(field, optionIndex)" class="btn btn-danger-outline btn-sm">Hapus</button>
                    </div>
                </template>
                <button type="button" @click="addOption(field)" class="btn btn-secondary btn-sm">Tambah Pilihan</button>
            </div>

            <div x-show="field.type === 'repeater'" x-cloak class="space-y-3 border-t border-[#E2E8F0] pt-3">
                <div>
                    <p class="text-xs font-medium text-[#475569]">Kolom dalam daftar berulang</p>
                    <p class="text-xs text-[#64748B]">Contoh: nama, jabatan, atau unit kerja untuk setiap peserta.</p>
                </div>
                <template x-for="(child, childIndex) in field.children" :key="child.id">
                    <div class="rounded-[6px] border border-[#E2E8F0] bg-white p-3 space-y-2">
                        <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_minmax(150px,0.7fr)_auto] gap-2 items-end">
                            <div>
                                <label :for="`lampiran-child-label-${child.id}`" class="block text-xs font-medium text-[#475569] mb-1">Nama kolom</label>
                                <input :id="`lampiran-child-label-${child.id}`" type="text" x-model="child.label" required maxlength="150" class="input-field" placeholder="Contoh: Nama peserta">
                            </div>
                            <div>
                                <label :for="`lampiran-child-type-${child.id}`" class="block text-xs font-medium text-[#475569] mb-1">Jenis jawaban</label>
                                <select :id="`lampiran-child-type-${child.id}`" x-model="child.type" class="input-field">
                                    <option value="text">Teks singkat</option>
                                    <option value="textarea">Teks panjang</option>
                                    <option value="number">Angka</option>
                                    <option value="date">Tanggal</option>
                                    <option value="email">Alamat email</option>
                                    <option value="select">Pilihan dari daftar</option>
                                    <option value="file">Unggah berkas</option>
                                </select>
                            </div>
                            <button type="button" @click="removeChild(field, childIndex)" class="btn btn-danger-outline btn-sm">Hapus</button>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-[#334155]">
                            <input type="checkbox" x-model="child.required" class="w-4 h-4 rounded-[4px]">
                            Wajib diisi
                        </label>
                        <div x-show="child.type === 'select'" x-cloak class="space-y-2">
                            <template x-for="(option, optionIndex) in child.options" :key="option.id">
                                <div class="flex gap-2">
                                    <input type="text" x-model="option.label" :required="child.type === 'select'" :aria-label="`Pilihan ${optionIndex + 1}`" class="input-field" placeholder="Contoh: Tercapai">
                                    <button type="button" @click="removeOption(child, optionIndex)" class="btn btn-danger-outline btn-sm">Hapus</button>
                                </div>
                            </template>
                            <button type="button" @click="addOption(child)" class="btn btn-secondary btn-sm">Tambah Pilihan</button>
                        </div>
                    </div>
                </template>
                <button type="button" @click="addChild(field)" class="btn btn-secondary btn-sm">Tambah Kolom</button>
            </div>
        </section>
    </template>
</div>
