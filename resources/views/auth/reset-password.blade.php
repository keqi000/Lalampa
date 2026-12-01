@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi | BPMP Arsip & Laporan')

@section('content')
<div class="w-full max-w-md mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-6 kop-rule">
            <h1 class="page-title">Atur Ulang Kata Sandi</h1>
            <p class="mt-1.5 text-sm text-[#475569]">
                Tetapkan kata sandi baru minimal 8 karakter untuk akun pegawai Anda.
            </p>
        </div>

        @include('components.ui.flash')

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Email Pegawai</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="input-field">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi Baru</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input-field">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="input-field">
            </div>

            <button type="submit" :disabled="submitting" class="btn btn-primary w-full">
                <span x-show="!submitting">Simpan Kata Sandi Baru</span>
                <span x-show="submitting" x-cloak>Menyimpan...</span>
            </button>
        </form>
    </div>
</div>
@endsection
