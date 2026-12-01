<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BPMP Arsip & Laporan')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Lora:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] min-h-screen flex flex-col">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-[#1B4F72] focus:text-white focus:px-4 focus:py-2 focus:rounded">
        Langsung ke konten utama
    </a>

    <header class="bg-white border-b border-[#E2E8F0]">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-[6px] bg-[#1B4F72] text-white flex items-center justify-center font-doc font-bold text-sm shrink-0" aria-hidden="true">
                    BP
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#0F172A] truncate">BPMP Arsip &amp; Laporan</p>
                    <p class="text-xs text-[#475569] truncate">Balai Penjaminan Mutu Pendidikan</p>
                </div>
            </div>
            @yield('guest-header-right')
        </div>
    </header>

    <main id="main-content" class="flex-1 flex flex-col justify-center px-4 sm:px-6 py-8 sm:py-12">
        @yield('content')
    </main>

    <footer class="border-t border-[#E2E8F0] bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 text-xs text-[#475569] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <span>Sistem Pengelolaan Berkas Internal BPMP</span>
            <span>Akses terbatas untuk pegawai terdaftar dan tautan kegiatan resmi</span>
        </div>
    </footer>
</body>
</html>
