@extends('layouts.admin')

@section('title', 'Tambah Pegawai Baru')
@section('breadcrumb', 'Manajemen Pengguna / Tambah')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="pb-4 kop-rule flex items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Daftarkan Akun Pegawai Baru</h1>
            <p class="mt-1 text-sm text-[#475569]">Kredensial awal akan dikirimkan otomatis ke email resmi pegawai.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" class="panel p-5 sm:p-6 space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label for="name" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap <span class="text-[#991B1B]">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="input-field">
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Email Resmi Pegawai <span class="text-[#991B1B]">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="pegawai@bpmp.go.id" class="input-field">
            </div>

            <div>
                <label for="nip" class="block text-sm font-medium text-[#0F172A] mb-1.5">NIP</label>
                <input id="nip" name="nip" type="text" value="{{ old('nip') }}" class="input-field font-code">
            </div>

            <div>
                <label for="role" class="block text-sm font-medium text-[#0F172A] mb-1.5">Peran (Role) <span class="text-[#991B1B]">*</span></label>
                <select id="role" name="role" required class="input-field">
                    @foreach(config('bpmp.roles') as $key => $label)
                        <option value="{{ $key }}" @selected(old('role', 'pembuat') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="unit_kerja" class="block text-sm font-medium text-[#0F172A] mb-1.5">Unit Kerja</label>
                <input id="unit_kerja" name="unit_kerja" type="text" value="{{ old('unit_kerja') }}" class="input-field">
            </div>

            <div class="sm:col-span-2">
                <label for="jabatan" class="block text-sm font-medium text-[#0F172A] mb-1.5">Jabatan</label>
                <input id="jabatan" name="jabatan" type="text" value="{{ old('jabatan') }}" class="input-field">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi Awal (min. 8 karakter) <span class="text-[#991B1B]">*</span></label>
                <input id="password" name="password" type="password" required minlength="8" class="input-field">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A] mb-1.5">Konfirmasi Kata Sandi <span class="text-[#991B1B]">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="input-field">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 pt-1">
            <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded-[4px]">
            <span class="text-sm text-[#334155]">Aktifkan akun segera setelah dibuat</span>
        </label>

        <div class="pt-3 border-t border-[#E2E8F0] flex justify-end gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Akun Pegawai</button>
        </div>
    </form>
</div>
@endsection
