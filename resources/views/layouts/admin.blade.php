@php
    $currentUser = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="login-url" content="{{ route('login') }}">
    <title>@yield('title', 'Panel Admin') | BPMP Arsip & Laporan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Lora:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] min-h-screen"
      x-data="{
          mobileNav: false,
          closeMobileNav() {
              this.mobileNav = false;
              this.$nextTick(() => this.$refs.mobileMenuBtn?.focus());
          }
      }"
      @keydown.escape.window="if (mobileNav) closeMobileNav()">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-[#1B4F72] focus:text-white focus:px-4 focus:py-2 focus:rounded">
        Langsung ke konten utama
    </a>

    <div class="min-h-screen flex">
        <div x-show="mobileNav"
             x-cloak
             @click="closeMobileNav()"
             class="fixed inset-0 bg-[#0F172A]/45 z-40 lg:hidden"
             aria-hidden="true"></div>

        <aside :class="mobileNav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen w-[256px] bg-white border-r border-[#E2E8F0] flex flex-col transition-transform duration-150 shrink-0"
               aria-label="Navigasi panel admin">
            <div class="h-16 px-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-[6px] bg-[#0F172A] text-white flex items-center justify-center font-code font-semibold text-xs shrink-0" aria-hidden="true">
                        ADM
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-[#0F172A] truncate">Panel Admin</span>
                        <span class="block text-[11px] text-[#475569] truncate">BPMP Arsip &amp; Laporan</span>
                    </span>
                </a>
                <button type="button"
                        @click="closeMobileNav()"
                        class="lg:hidden p-2 min-h-[44px] min-w-[44px] flex items-center justify-center text-[#334155]"
                        aria-label="Tutup menu admin">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="square"/>
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Menu administrasi">
                <div>
                    <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#475569]">Ringkasan</p>
                    <ul class="space-y-1">
                        @php
                            $adminNav = [
                                ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Ringkasan Sistem'],
                                ['route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'label' => 'Manajemen Pengguna'],
                                ['route' => 'admin.kategori.index', 'pattern' => 'admin.kategori.*', 'label' => 'Kategori Laporan'],
                                ['route' => 'admin.instrumen.index', 'pattern' => 'admin.instrumen.*', 'label' => 'Instrumen Review SPI'],
                                ['route' => 'admin.arsip.index', 'pattern' => 'admin.arsip.*', 'label' => 'Kelola Semua Arsip'],
                                ['route' => 'admin.laporan.index', 'pattern' => 'admin.laporan.*', 'label' => 'Monitor Laporan'],
                                ['route' => 'admin.lampiran-types.index', 'pattern' => 'admin.lampiran-types.*', 'label' => 'Jenis & Isi Lampiran'],
                                ['route' => 'admin.konfigurasi.index', 'pattern' => 'admin.konfigurasi.*', 'label' => 'Konfigurasi Sistem'],
                                ['route' => 'admin.audit-log.index', 'pattern' => 'admin.audit-log.*', 'label' => 'Audit Log'],
                            ];
                        @endphp
                        @foreach($adminNav as $item)
                            @php $active = request()->routeIs($item['pattern']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   aria-current="{{ $active ? 'page' : 'false' }}"
                                   class="flex items-center px-3 py-2.5 min-h-[44px] lg:min-h-[38px] rounded-[6px] text-sm transition-colors {{ $active ? 'bg-[#1B4F72] text-white font-medium' : 'text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="pt-3 border-t border-[#E2E8F0]">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-3 py-2.5 min-h-[44px] lg:min-h-[38px] rounded-[6px] text-sm text-[#1D6396] hover:bg-[#EFF6FF] font-medium">
                        Kembali ke Area Pegawai
                    </a>
                </div>
            </nav>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-20 h-16 bg-white border-b border-[#E2E8F0] px-4 sm:px-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            x-ref="mobileMenuBtn"
                            @click="mobileNav = true"
                            :aria-expanded="mobileNav.toString()"
                            class="lg:hidden inline-flex items-center gap-1.5 px-2.5 min-h-[44px] rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A]">
                        <span>Menu</span>
                    </button>
                    <p class="text-sm font-medium text-[#0F172A] truncate">Admin / @yield('breadcrumb', 'Ringkasan Sistem')</p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-xs text-[#475569]">{{ $currentUser?->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                </div>
            </header>

            <main id="main-content" class="flex-1 w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
                @include('components.ui.flash')
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
