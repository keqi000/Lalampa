@extends('layouts.guest')

@section('title', 'Formulir Biodata Peserta | BPMP')

@section('guest-header-right')
    <span class="font-code text-xs px-2.5 py-1 rounded-[4px] bg-[#F1F5F9] text-[#334155] border border-[#CBD5E1]">
        {{ $laporan->kode_laporan }}
    </span>
@endsection

@section('content')
<div class="w-full max-w-2xl mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-6 kop-rule">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#1B4F72]">Formulir Resmi Biodata Peserta Kegiatan</p>
            <h1 class="page-title mt-1">{{ $laporan->judul }}</h1>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-[#475569]">
                <span>Tanggal Laporan: <strong class="text-[#0F172A]">{{ $laporan->tanggal_laporan->translatedFormat('d F Y') }}</strong></span>
                <span>Kategori: <strong class="text-[#0F172A]">{{ $laporan->kategori?->nama }}</strong></span>
                @if($laporan->biodata_link_expires_at)
                    <span>Batas Pengisian: <strong class="text-[#0F172A]">{{ $laporan->biodata_link_expires_at->translatedFormat('d F Y H:i') }}</strong></span>
                @endif
            </div>
        </div>

        <div class="mb-6 rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-3 text-xs text-[#334155]">
            Data yang Anda kirimkan bersifat rahasia dan hanya dapat diverifikasi oleh panitia pembuat laporan BPMP untuk keperluan lampiran resmi kegiatan.
        </div>

        @include('components.ui.flash')

        <form method="POST" action="{{ route('eksternal.biodata.submit', ['token' => $laporan->biodata_token]) }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="nama_lengkap" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap beserta Gelar <span class="text-[#991B1B]">*</span></label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" value="{{ old('nama_lengkap') }}" required placeholder="Tuliskan nama lengkap Anda" class="input-field">
                </div>

                <div>
                    <label for="nip_nik" class="block text-sm font-medium text-[#0F172A] mb-1.5">NIP / NIK</label>
                    <input id="nip_nik" name="nip_nik" type="text" value="{{ old('nip_nik') }}" placeholder="Nomor NIP atau NIK" class="input-field font-code">
                </div>

                <div>
                    <label for="pangkat_golongan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Pangkat / Golongan</label>
                    <input id="pangkat_golongan" name="pangkat_golongan" type="text" value="{{ old('pangkat_golongan') }}" placeholder="Contoh: Penata / III.c" class="input-field">
                </div>

                <div>
                    <label for="jabatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jabatan <span class="text-[#991B1B]">*</span></label>
                    <input id="jabatan" name="jabatan" type="text" value="{{ old('jabatan') }}" required placeholder="Jabatan saat ini" class="input-field">
                </div>

                <div>
                    <label for="peran_kegiatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Peran dalam Kegiatan</label>
                    <select id="peran_kegiatan" name="peran_kegiatan" class="input-field">
                        @foreach(['Peserta', 'Narasumber', 'Moderator', 'Panitia', 'Pendamping'] as $peran)
                            <option value="{{ $peran }}" @selected(old('peran_kegiatan', 'Peserta') === $peran)>{{ $peran }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="unit_kerja_instansi" class="block text-sm font-medium text-[#0F172A] mb-1.5">Unit Kerja / Instansi Asal <span class="text-[#991B1B]">*</span></label>
                    <input id="unit_kerja_instansi" name="unit_kerja_instansi" type="text" value="{{ old('unit_kerja_instansi') }}" required placeholder="Nama sekolah, dinas pendidikan, atau instansi" class="input-field">
                </div>

                <div>
                    <label for="no_hp" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nomor HP / WhatsApp</label>
                    <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx" class="input-field font-code">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="email@instansi.go.id" class="input-field">
                </div>

                <div class="sm:col-span-2">
                    <label for="alamat_instansi" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Instansi</label>
                    <textarea id="alamat_instansi" name="alamat_instansi" rows="2" placeholder="Alamat kantor atau satuan pendidikan" class="input-field">{{ old('alamat_instansi') }}</textarea>
                </div>
            </div>

            <div class="pt-3 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-[#475569]">Pastikan ejaan nama dan instansi sudah benar sebelum mengirim.</p>
                <button type="submit" :disabled="submitting" class="btn btn-primary">
                    <span x-show="!submitting">Kirim Biodata Peserta</span>
                    <span x-show="submitting" x-cloak>Mengirim data...</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
