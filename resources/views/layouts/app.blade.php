@php
    $currentUser = auth()->user();
    $unreadCount = $currentUser ? $currentUser->unreadNotifications()->count() : 0;
    $recentNotifications = $currentUser ? $currentUser->notifications()->latest()->limit(6)->get() : collect();
    $pendingPanduanBadge = $currentUser?->role === 'kasubag'
        ? \App\Models\Panduan::where('status', 'menunggu_kasubag')->count()
        : 0;
    $pendingReviewBadge = match ($currentUser?->role) {
        'spi' => \App\Models\Laporan::where('status', 'menunggu_spi')->count(),
        'kasubag' => \App\Models\Laporan::where('status', 'menunggu_kasubag')->count(),
        'kepala_bpmp' => \App\Models\Laporan::where('status', 'menunggu_kepala')->count(),
        default => 0,
    };
    $activeReportQuery = \App\Models\Laporan::whereNotIn('status', ['disetujui', 'ditolak']);
    $activeGuideQuery = \App\Models\Panduan::whereNotIn('status', ['disetujui', 'ditolak']);
    if ($currentUser?->role === 'pembuat') {
        $activeReportQuery->where('pembuat_id', $currentUser->id);
        $activeGuideQuery->where('pembuat_id', $currentUser->id);
    }
    $activeReportBadge = $currentUser ? $activeReportQuery->count() : 0;
    $activeGuideBadge = $currentUser ? $activeGuideQuery->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="login-url" content="{{ route('login') }}">
    <title>@yield('title', 'Dashboard') | BPMP Arsip & Laporan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Lora:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] min-h-screen"
      x-data="{
          mobileNav: false,
          sidebarCollapsed: localStorage.getItem('bpmp_sidebar_collapsed') === '1',
          toggleCollapse() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('bpmp_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
          },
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
        {{-- Mobile slide-over backdrop --}}
        <div x-show="mobileNav"
             x-cloak
             @click="closeMobileNav()"
             class="fixed inset-0 bg-[#0F172A]/45 z-40 lg:hidden"
             aria-hidden="true"></div>

        {{-- Navigation Sidebar --}}
        <aside :class="[
                    mobileNav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                    sidebarCollapsed ? 'lg:w-[68px]' : 'lg:w-[244px]'
                ]"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen w-[264px] bg-white border-r border-[#E2E8F0] flex flex-col transition-all duration-150 shrink-0"
               aria-label="Navigasi utama">
            <div class="h-16 px-3.5 border-b border-[#E2E8F0] flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0" aria-label="Beranda BPMP Arsip & Laporan">
                    <span class="w-9 h-9 rounded-[6px] bg-[#1B4F72] text-white flex items-center justify-center font-doc font-bold text-sm shrink-0" aria-hidden="true">
                        BP
                    </span>
                    <span class="min-w-0 transition-opacity" :class="sidebarCollapsed ? 'lg:hidden' : ''">
                        <span class="block text-sm font-semibold text-[#0F172A] truncate">BPMP Arsip</span>
                        <span class="block text-[11px] text-[#475569] truncate">Pengelolaan Berkas</span>
                    </span>
                </a>
                <button type="button"
                        @click="closeMobileNav()"
                        class="lg:hidden btn-ghost p-2 rounded-[6px] min-h-[44px] min-w-[44px] flex items-center justify-center"
                        aria-label="Tutup menu navigasi">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="square"/>
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-2.5 py-4 space-y-5" aria-label="Menu internal">
                <div>
                    <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#475569]" :class="sidebarCollapsed ? 'lg:sr-only' : ''">
                        Utama
                    </p>
                    <ul class="space-y-1">
                        @php
                            $mainNav = [
                                ['route' => 'dashboard', 'pattern' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'badge' => 0],
                                ['route' => 'arsip.index', 'pattern' => 'arsip.*', 'label' => 'Arsip Laporan', 'icon' => 'archive', 'badge' => 0],
                                ['route' => 'panduan.index', 'pattern' => ['panduan.index', 'panduan.create', 'panduan.show', 'panduan.edit'], 'label' => 'Panduan Kegiatan', 'icon' => 'guide', 'badge' => $activeGuideBadge],
                                ['route' => 'laporan.index', 'pattern' => 'laporan.*', 'label' => 'Laporan', 'icon' => 'report', 'badge' => $activeReportBadge],
                            ];
                        @endphp
                        @foreach($mainNav as $item)
                            @php $active = request()->routeIs($item['pattern']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   title="{{ $item['label'] }}"
                                   aria-current="{{ $active ? 'page' : 'false' }}"
                                   class="flex items-center justify-between gap-2 px-2.5 py-2.5 min-h-[44px] lg:min-h-[38px] rounded-[6px] text-sm transition-colors {{ $active ? 'bg-[#1B4F72] text-white font-medium' : 'text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}"
                                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                                    <span class="flex items-center gap-3 min-w-0">
                                        @include('components.ui.nav-icon', ['name' => $item['icon']])
                                        <span class="truncate" :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ $item['label'] }}</span>
                                    </span>
                                    @if($item['badge'] > 0)
                                        <span data-sidebar-count="{{ $item['icon'] === 'guide' ? 'panduan' : 'laporan' }}"
                                              data-count="{{ $item['badge'] }}"
                                              title="{{ number_format($item['badge']) }} {{ $item['icon'] === 'guide' ? 'panduan' : 'laporan' }} masih dalam proses"
                                              class="font-code text-xs px-1.5 py-0.5 rounded-[4px] shrink-0 {{ $active ? 'bg-white/20 text-white' : 'bg-[#FFFBEB] text-[#92400E] border border-[#FDE68A]' }}">
                                            {{ number_format($item['badge']) }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if($currentUser && ($currentUser->isReviewer() || $currentUser->role === 'admin'))
                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#475569]" :class="sidebarCollapsed ? 'lg:sr-only' : ''">
                            Persetujuan
                        </p>
                        <ul class="space-y-1">
                            @if($currentUser->role === 'kasubag')
                                @php $activeVerif = request()->routeIs('panduan.verifikasi.*'); @endphp
                                <li>
                                    <a href="{{ route('panduan.verifikasi.index') }}"
                                       title="Verifikasi Panduan"
                                       aria-current="{{ $activeVerif ? 'page' : 'false' }}"
                                       class="flex items-center justify-between gap-2 px-2.5 py-2.5 min-h-[44px] lg:min-h-[38px] rounded-[6px] text-sm transition-colors {{ $activeVerif ? 'bg-[#1B4F72] text-white font-medium' : 'text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}"
                                       :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                                        <span class="flex items-center gap-3 min-w-0">
                                            @include('components.ui.nav-icon', ['name' => 'verify'])
                                            <span class="truncate" :class="sidebarCollapsed ? 'lg:sr-only' : ''">Verifikasi Panduan</span>
                                        </span>
                                        @if($pendingPanduanBadge > 0)
                                            <span class="font-code text-xs px-1.5 py-0.5 rounded-[4px] {{ $activeVerif ? 'bg-white/20 text-white' : 'bg-[#FFFBEB] text-[#92400E] border border-[#FDE68A]' }}"
                                                  :class="sidebarCollapsed ? 'lg:sr-only' : ''">
                                                {{ $pendingPanduanBadge }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                            @endif

                            @php $activePersetujuan = request()->routeIs('persetujuan.*'); @endphp
                            <li>
                                <a href="{{ route('persetujuan.index') }}"
                                   title="Antrian Laporan"
                                   aria-current="{{ $activePersetujuan ? 'page' : 'false' }}"
                                   class="flex items-center justify-between gap-2 px-2.5 py-2.5 min-h-[44px] lg:min-h-[38px] rounded-[6px] text-sm transition-colors {{ $activePersetujuan ? 'bg-[#1B4F72] text-white font-medium' : 'text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}"
                                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                                    <span class="flex items-center gap-3 min-w-0">
                                        @include('components.ui.nav-icon', ['name' => 'approval'])
                                        <span class="truncate" :class="sidebarCollapsed ? 'lg:sr-only' : ''">Antrian Laporan</span>
                                    </span>
                                    @if($pendingReviewBadge > 0)
                                        <span class="font-code text-xs px-1.5 py-0.5 rounded-[4px] {{ $activePersetujuan ? 'bg-white/20 text-white' : 'bg-[#EFF6FF] text-[#1E40AF] border border-[#BFDBFE]' }}"
                                              :class="sidebarCollapsed ? 'lg:sr-only' : ''">
                                            {{ $pendingReviewBadge }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                @if($currentUser && $currentUser->role === 'admin')
                    <div>
                        <p class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-[#475569]" :class="sidebarCollapsed ? 'lg:sr-only' : ''">
                            Administrasi
                        </p>
                        <ul class="space-y-1">
                            <li>
                                <a href="{{ route('admin.dashboard') }}"
                                   title="Panel Admin"
                                   class="flex items-center gap-3 px-2.5 py-2.5 min-h-[44px] lg:min-h-[38px] rounded-[6px] text-sm text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]"
                                   :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                                    @include('components.ui.nav-icon', ['name' => 'admin'])
                                    <span class="truncate" :class="sidebarCollapsed ? 'lg:sr-only' : ''">Panel Admin</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif
            </nav>

            <div class="hidden lg:flex items-center border-t border-[#E2E8F0] p-2.5">
                <button type="button"
                        @click="toggleCollapse()"
                        :aria-expanded="(!sidebarCollapsed).toString()"
                        aria-label="Lipat atau perluas bilah sisi"
                        class="w-full flex items-center justify-center gap-2 px-2.5 py-2 rounded-[6px] text-xs font-medium text-[#475569] hover:bg-[#F1F5F9] hover:text-[#0F172A]">
                    <svg class="w-4 h-4 shrink-0 transition-transform" :class="sidebarCollapsed ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M15 6l-6 6 6 6" stroke-linecap="square"/>
                    </svg>
                    <span :class="sidebarCollapsed ? 'sr-only' : ''">Lipat Menu</span>
                </button>
            </div>
        </aside>

        {{-- Main Shell --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-20 h-16 bg-white border-b border-[#E2E8F0] px-4 sm:px-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            x-ref="mobileMenuBtn"
                            @click="mobileNav = true"
                            :aria-expanded="mobileNav.toString()"
                            class="lg:hidden inline-flex items-center gap-1.5 px-2.5 min-h-[44px] rounded-[6px] border border-[#CBD5E1] bg-white text-sm font-medium text-[#0F172A] hover:bg-[#F1F5F9]"
                            aria-label="Buka menu navigasi">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M3 6h18M3 12h18M3 18h18" stroke-linecap="square"/>
                        </svg>
                        <span>Menu</span>
                    </button>

                    <nav aria-label="Breadcrumb" class="min-w-0">
                        <ol class="flex items-center gap-1.5 text-sm text-[#475569] truncate">
                            <li class="hidden sm:inline"><a href="{{ route('dashboard') }}" class="hover:text-[#0F172A]">BPMP</a></li>
                            <li class="hidden sm:inline text-[#CBD5E1]" aria-hidden="true">/</li>
                            <li class="font-medium text-[#0F172A] truncate">@yield('breadcrumb', 'Dashboard')</li>
                        </ol>
                    </nav>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    {{-- Notifications Dropdown --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)"
                                class="relative inline-flex items-center justify-center w-10 h-10 rounded-[6px] border border-transparent hover:bg-[#F1F5F9] text-[#334155]">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path d="M18 8a6 6 0 10-12 0c0 7-3 8-3 8h18s-3-1-3-8M13.73 21a2 2 0 01-3.46 0" stroke-linecap="square"/>
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-[4px] bg-[#991B1B] text-white text-[11px] font-code font-semibold flex items-center justify-center">
                                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div x-show="open"
                             x-cloak
                             @click.outside="open = false"
                             class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-[#CBD5E1] rounded-[8px] shadow-[0_10px_25px_rgba(15,23,42,0.12)] z-40 overflow-hidden">
                            <div class="px-4 py-3 border-b border-[#E2E8F0] flex items-center justify-between gap-2 bg-[#F8FAFC]">
                                <span class="text-sm font-semibold text-[#0F172A]">Notifikasi</span>
                                @if($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifikasi.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-medium text-[#1D6396] hover:underline">
                                            Tandai semua dibaca
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if($recentNotifications->isEmpty())
                                <div class="px-4 py-6 text-center text-sm text-[#475569]">
                                    Belum ada notifikasi untuk akun Anda.
                                </div>
                            @else
                                <ul class="divide-y divide-[#E2E8F0] max-h-80 overflow-y-auto">
                                    @foreach($recentNotifications as $notif)
                                        <li class="{{ $notif->read_at ? 'bg-white' : 'bg-[#EFF6FF]/50' }}">
                                            <form method="POST" action="{{ route('notifikasi.read', $notif->id) }}">
                                                @csrf
                                                <button type="submit" class="w-full text-left px-4 py-3 hover:bg-[#F1F5F9] block">
                                                    <p class="text-xs font-semibold text-[#0F172A]">{{ $notif->data['judul'] ?? 'Pemberitahuan' }}</p>
                                                    <p class="text-xs text-[#475569] mt-0.5 line-clamp-2">{{ $notif->data['pesan'] ?? '' }}</p>
                                                    <p class="text-[11px] font-code text-[#64748B] mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                                                </button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="px-4 py-2.5 border-t border-[#E2E8F0] bg-[#F8FAFC] text-center">
                                <a href="{{ route('notifikasi.index') }}" class="text-xs font-medium text-[#1D6396] hover:underline">
                                    Lihat semua riwayat notifikasi
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Profile Menu --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1.5 min-h-[40px] rounded-[6px] border border-[#E2E8F0] hover:bg-[#F1F5F9] text-left">
                            <span class="w-7 h-7 rounded-[4px] bg-[#1B4F72] text-white text-xs font-semibold flex items-center justify-center shrink-0" aria-hidden="true">
                                {{ $currentUser?->initials() }}
                            </span>
                            <span class="hidden md:block min-w-0 max-w-[160px]">
                                <span class="block text-xs font-semibold text-[#0F172A] truncate">{{ $currentUser?->name }}</span>
                                <span class="block text-[11px] text-[#475569] truncate">{{ $currentUser?->roleLabel() }}</span>
                            </span>
                            <svg class="w-4 h-4 text-[#475569] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M6 9l6 6 6-6" stroke-linecap="square"/>
                            </svg>
                        </button>

                        <div x-show="open"
                             x-cloak
                             @click.outside="open = false"
                             class="absolute right-0 mt-2 w-60 bg-white border border-[#CBD5E1] rounded-[8px] shadow-[0_10px_25px_rgba(15,23,42,0.12)] z-40 py-1.5">
                            <div class="px-3.5 py-2 border-b border-[#E2E8F0]">
                                <p class="text-xs font-semibold text-[#0F172A] truncate">{{ $currentUser?->name }}</p>
                                <p class="text-xs text-[#475569] truncate">{{ $currentUser?->email }}</p>
                                @if($currentUser?->nip)
                                    <p class="text-[11px] font-code text-[#64748B] mt-0.5">NIP {{ $currentUser->nip }}</p>
                                @endif
                            </div>
                            <a href="{{ route('profil.edit') }}" class="block px-3.5 py-2.5 text-sm text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]">
                                Profil &amp; Kata Sandi
                            </a>
                            <a href="{{ route('notifikasi.index') }}" class="block px-3.5 py-2.5 text-sm text-[#334155] hover:bg-[#F1F5F9] hover:text-[#0F172A]">
                                Riwayat Notifikasi
                            </a>
                            <div class="border-t border-[#E2E8F0] my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-3.5 py-2.5 text-sm text-[#991B1B] hover:bg-[#FEF2F2]">
                                    Keluar dari Sistem
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main id="main-content" class="flex-1 w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
                @include('components.ui.flash')
                @yield('content')
            </main>

            <footer class="border-t border-[#E2E8F0] bg-white px-4 sm:px-6 py-3.5 text-xs text-[#475569]">
                <div class="max-w-[1280px] mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <span>BPMP Arsip &amp; Laporan: Sistem Administrasi Berkas Internal</span>
                    <span class="font-code">{{ now()->translatedFormat('d F Y') }}</span>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
