@extends('layouts.guest')

@section('title', 'Masuk Sistem | BPMP Arsip & Laporan')

@section('content')
<div class="w-full max-w-md mx-auto">
    <div class="panel p-6 sm:p-8">
        <div class="pb-4 mb-6 kop-rule">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#1B4F72]">Akses Internal Pegawai</p>
            <h1 class="page-title mt-1">Masuk ke BPMP Arsip &amp; Laporan</h1>
            <p class="mt-1.5 text-sm text-[#475569]">
                Gunakan alamat email resmi pegawai yang telah didaftarkan oleh administrator Subbagian Umum.
            </p>
        </div>

        @include('components.ui.flash')

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" x-data="{ submitting: false, showPassword: false }" @submit="submitting = true">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Email Pegawai</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="nama@bpmp.go.id"
                       @error('email') aria-invalid="true" @enderror
                       class="input-field">
                @error('email')
                    <p class="mt-1 text-xs text-[#991B1B]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#1D6396] hover:underline">
                        Lupa kata sandi?
                    </a>
                </div>
                <div class="relative">
                    <input id="password"
                           name="password"
                           :type="showPassword ? 'text' : 'password'"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           @error('password') aria-invalid="true" @enderror
                           class="input-field pr-24">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-pressed="showPassword.toString()"
                            aria-controls="password"
                            class="absolute inset-y-0 right-3 text-xs font-medium text-[#1D6396] hover:underline"
                            x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'">
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-xs text-[#991B1B]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input id="remember"
                       name="remember"
                       type="checkbox"
                       value="1"
                       @checked(old('remember'))
                       class="w-4 h-4 rounded-[4px] border-[#CBD5E1] text-[#1B4F72]">
                <label for="remember" class="text-sm text-[#334155]">Ingat sesi saya pada perangkat ini</label>
            </div>

            <div class="pt-2">
                <button type="submit" :disabled="submitting" class="btn btn-primary w-full">
                    <span x-show="!submitting">Masuk ke Ruang Kerja</span>
                    <span x-show="submitting" x-cloak>Memeriksa kredensial...</span>
                </button>
            </div>
        </form>

        <div class="mt-6 pt-4 border-t border-[#E2E8F0] text-xs text-[#475569]">
            Pendaftaran akun mandiri tidak tersedia. Pegawai baru dapat meminta pembuatan akun kepada Administrator Sistem BPMP.
        </div>
    </div>
</div>
@endsection
