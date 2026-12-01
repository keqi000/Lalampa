@extends('layouts.guest')

@section('title', 'Pemulihan Kata Sandi | BPMP Arsip & Laporan')

@section('content')
<div class="w-full max-w-md mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-6 kop-rule">
            <h1 class="page-title">Pemulihan Kata Sandi</h1>
            <p class="mt-1.5 text-sm text-[#475569]">
                Masukkan email resmi akun Anda untuk menerima tautan pengaturan ulang kata sandi.
            </p>
        </div>

        @include('components.ui.flash')

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Email Pegawai</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="nama@bpmp.go.id" class="input-field">
                @error('email')
                    <p class="mt-1 text-xs text-[#991B1B]">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" :disabled="submitting" class="btn btn-primary w-full">
                <span x-show="!submitting">Kirim Tautan Pemulihan</span>
                <span x-show="submitting" x-cloak>Mengirim tautan...</span>
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-[#E2E8F0] text-sm">
            <a href="{{ route('login') }}" class="link-action">Kembali ke halaman masuk</a>
        </div>
    </div>
</div>
@endsection
