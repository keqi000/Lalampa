@extends('layouts.app')

@section('title', 'Profil Saya')
@section('breadcrumb', 'Profil & Kata Sandi')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule">
        <h1 class="page-title">Profil Pegawai &amp; Keamanan Akun</h1>
        <p class="mt-1 text-sm text-[#475569]">Identitas ini tampil pada Lembar Pengesahan laporan dan riwayat verifikasi dokumen.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="panel p-5 sm:p-6">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Informasi Pegawai</h2>

            <form method="POST" action="{{ route('profil.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="input-field">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email_readonly" class="block text-sm font-medium text-[#0F172A] mb-1.5">Email Resmi</label>
                        <input id="email_readonly" type="text" value="{{ $user->email }}" disabled class="input-field bg-[#F1F5F9] text-[#475569]">
                    </div>
                    <div>
                        <label for="nip_readonly" class="block text-sm font-medium text-[#0F172A] mb-1.5">NIP</label>
                        <input id="nip_readonly" type="text" value="{{ $user->nip ?: 'Belum diisi' }}" disabled class="input-field font-code bg-[#F1F5F9] text-[#475569]">
                    </div>
                </div>

                <div>
                    <label for="unit_kerja" class="block text-sm font-medium text-[#0F172A] mb-1.5">Unit Kerja</label>
                    <input id="unit_kerja" name="unit_kerja" type="text" value="{{ old('unit_kerja', $user->unit_kerja) }}" class="input-field">
                </div>

                <div>
                    <label for="jabatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jabatan</label>
                    <input id="jabatan" name="jabatan" type="text" value="{{ old('jabatan', $user->jabatan) }}" class="input-field">
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
                </div>
            </form>
        </section>

        <section class="panel p-5 sm:p-6">
            <h2 class="text-base font-semibold text-[#0F172A] mb-4">Ubah Kata Sandi</h2>

            <form method="POST" action="{{ route('profil.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input-field">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi Baru</label>
                    <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input-field">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ulangi Kata Sandi Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="input-field">
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn btn-secondary">Perbarui Kata Sandi</button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
