@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Institutional Ledger Header --}}
    <div class="pb-5 kop-rule flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-[#1B4F72]">{{ $user->roleLabel() }}</p>
            <h1 class="page-title mt-1">Ruang Kerja {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-[#475569]">
                {{ $user->unit_kerja ?: 'Balai Penjaminan Mutu Pendidikan' }}
                @if($user->nip)
                    <span class="mx-1.5 text-[#CBD5E1]">|</span>
                    <span class="font-code text-xs">NIP {{ $user->nip }}</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($user->role === 'kasubag')
                <a href="{{ route('panduan.verifikasi.index') }}" class="btn btn-primary">Buka Verifikasi Panduan</a>
                <a href="{{ route('persetujuan.index') }}" class="btn btn-secondary">Antrian Laporan</a>
            @elseif($user->isReviewer())
                <a href="{{ route('persetujuan.index') }}" class="btn btn-primary">Buka Antrian Telaah</a>
                <a href="{{ route('arsip.index') }}" class="btn btn-secondary">Cari Arsip Laporan</a>
            @elseif($user->role === 'pembuat')
                <a href="{{ route('panduan.create') }}" class="btn btn-secondary">Ajukan Panduan</a>
                <a href="{{ route('laporan.create') }}" class="btn btn-primary">Buat Laporan Baru</a>
            @endif
        </div>
    </div>

    {{-- Operational Ledger Strip (Compact real counts, no generic floating SaaS stat cards) --}}
    <section aria-label="Ringkasan angka operasional" class="panel overflow-hidden">
        <dl class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-[#E2E8F0]">
            <div class="px-4 sm:px-5 py-4">
                <dt class="text-xs font-medium text-[#475569]">Laporan Diarsipkan</dt>
                <dd class="mt-1.5 font-code text-2xl font-semibold text-[#0F172A]">{{ number_format($totalArsip) }}</dd>
            </div>
            <div class="px-4 sm:px-5 py-4 border-l lg:border-l-0 border-[#E2E8F0]">
                <dt class="text-xs font-medium text-[#475569]">Laporan Saya Berjalan</dt>
                <dd class="mt-1.5 font-code text-2xl font-semibold text-[#0F172A]">{{ number_format($laporanSayaAktif) }}</dd>
            </div>
            <div class="px-4 sm:px-5 py-4">
                <dt class="text-xs font-medium text-[#475569]">
                    {{ $user->isReviewer() ? 'Menunggu Tindakan Anda' : 'Perlu Revisi / Tindak Lanjut' }}
                </dt>
                <dd class="mt-1.5 font-code text-2xl font-semibold {{ $menungguTindakanCount > 0 ? 'text-[#92400E]' : 'text-[#0F172A]' }}">
                    {{ number_format($menungguTindakanCount) }}
                </dd>
            </div>
            <div class="px-4 sm:px-5 py-4 border-l lg:border-l-0 border-[#E2E8F0]">
                <dt class="text-xs font-medium text-[#475569]">Disahkan Bulan Ini</dt>
                <dd class="mt-1.5 font-code text-2xl font-semibold text-[#166534]">{{ number_format($disahkanBulanIni) }}</dd>
            </div>
        </dl>
    </section>

    {{-- Role-Specific Priority Queue (Primary Focal Point of Screen) --}}
    @if($user->role === 'kasubag')
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <section class="panel overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-[#0F172A]">Antrian Verifikasi Panduan Pra-Kegiatan</h2>
                        <p class="text-xs text-[#475569] mt-0.5">Panduan wajib diverifikasi Kasubag sebelum kegiatan dimulai.</p>
                    </div>
                    <a href="{{ route('panduan.verifikasi.index') }}" class="text-xs link-action">Lihat semua</a>
                </div>
                @if($antrianPanduan->isEmpty())
                    <div class="px-5 py-8 text-sm text-[#475569]">Tidak ada panduan kegiatan yang menunggu verifikasi saat ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="ledger-table">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Kegiatan</th>
                                    <th>Pengaju</th>
                                    <th class="text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($antrianPanduan as $item)
                                    <tr>
                                        <td>
                                            <span class="font-code text-xs text-[#475569] block">{{ $item->kode_panduan }}</span>
                                            <span class="font-medium text-sm text-[#0F172A]">{{ $item->judul_kegiatan }}</span>
                                        </td>
                                        <td class="text-xs text-[#334155]">{{ $item->pembuat?->name }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('panduan.show', $item) }}" class="btn btn-primary btn-sm">Verifikasi</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="panel overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-[#0F172A]">Antrian Review Laporan Tahap 2</h2>
                        <p class="text-xs text-[#475569] mt-0.5">Laporan yang telah lulus pemeriksaan instrumen SPI.</p>
                    </div>
                    <a href="{{ route('persetujuan.index') }}" class="text-xs link-action">Lihat semua</a>
                </div>
                @if($antrianLaporan->isEmpty())
                    <div class="px-5 py-8 text-sm text-[#475569]">Tidak ada laporan pada tahap Kasubag saat ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="ledger-table">
                            <thead>
                                <tr>
                                    <th>Laporan</th>
                                    <th>Pembuat</th>
                                    <th class="text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($antrianLaporan as $lap)
                                    <tr>
                                        <td>
                                            <span class="font-code text-xs text-[#475569] block">{{ $lap->kode_laporan }}</span>
                                            <span class="font-medium text-sm text-[#0F172A]">{{ $lap->judul }}</span>
                                        </td>
                                        <td class="text-xs text-[#334155]">{{ $lap->pembuat?->name }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('persetujuan.show', $lap) }}" class="btn btn-primary btn-sm">Telaah</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    @elseif($user->role === 'spi' || $user->role === 'kepala_bpmp')
        <section class="panel overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-[#0F172A]">
                        {{ $user->role === 'spi' ? 'Antrian Pemeriksaan Checklist Instrumen SPI' : 'Antrian Pengesahan Akhir Kepala BPMP' }}
                    </h2>
                    <p class="text-xs text-[#475569] mt-0.5">
                        {{ $user->role === 'spi' ? 'Periksa kelengkapan instrumen sebelum meneruskan laporan ke Kasubag.' : 'Pengesahan akhir otomatis mengisi Lembar Pengesahan dan mendaftarkan laporan ke Arsip Resmi.' }}
                    </p>
                </div>
                <a href="{{ route('persetujuan.index') }}" class="text-xs link-action">Buka daftar lengkap</a>
            </div>
            @if($antrianLaporan->isEmpty())
                <div class="px-5 py-8 text-sm text-[#475569]">
                    Seluruh antrian telaah untuk peran Anda sudah selesai ditangani.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th>Kode Laporan</th>
                                <th>Judul Laporan</th>
                                <th>Pembuat</th>
                                <th>Tanggal Kirim</th>
                                <th class="text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($antrianLaporan as $lap)
                                <tr>
                                    <td class="font-code text-xs whitespace-nowrap">{{ $lap->kode_laporan }}</td>
                                    <td>
                                        <p class="font-medium text-sm text-[#0F172A]">{{ $lap->judul }}</p>
                                        <p class="text-xs text-[#475569]">{{ $lap->kategori?->nama }}</p>
                                    </td>
                                    <td class="text-sm text-[#334155]">{{ $lap->pembuat?->name }}</td>
                                    <td class="font-code text-xs text-[#475569] whitespace-nowrap">{{ $lap->submitted_at?->format('d/m/Y H:i') ?: '-' }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('persetujuan.show', $lap) }}" class="btn btn-primary btn-sm">
                                            {{ $user->role === 'spi' ? 'Isi Checklist & Telaah' : 'Periksa & Sahkan' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @elseif($user->role === 'pembuat')
        {{-- Pembuat Working Queue --}}
        @if($totalBiodataPending > 0)
            <div class="rounded-[6px] border border-[#FDE68A] bg-[#FFFBEB] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-[#92400E]">{{ $totalBiodataPending }} Biodata Peserta Eksternal Menunggu Verifikasi</p>
                    <p class="text-xs text-[#92400E] mt-0.5">Peserta telah mengisi melalui tautan eksternal. Verifikasi agar biodata masuk ke lampiran PDF resmi.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($biodataPendingLaporans as $lapPending)
                        <a href="{{ route('laporan.lampiran.biodata', $lapPending) }}" class="btn btn-secondary btn-sm">
                            Verifikasi {{ $lapPending->kode_laporan }} ({{ $lapPending->pending_biodata_count }})
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <section class="lg:col-span-7 panel overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-[#0F172A]">Laporan Draft &amp; Perlu Revisi</h2>
                        <p class="text-xs text-[#475569] mt-0.5">Lanjutkan penyusunan atau tindak lanjuti catatan pemeriksa.</p>
                    </div>
                    <a href="{{ route('laporan.index') }}" class="text-xs link-action">Semua laporan</a>
                </div>
                @if($laporanPerluPerhatian->isEmpty())
                    <div class="px-5 py-8 text-sm text-[#475569]">
                        Belum ada draft laporan yang sedang dikerjakan.
                        <a href="{{ route('laporan.create') }}" class="link-action ml-1">Mulai buat laporan baru</a>.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="ledger-table">
                            <thead>
                                <tr>
                                    <th>Laporan</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($laporanPerluPerhatian as $lap)
                                    <tr>
                                        <td>
                                            <span class="font-code text-xs text-[#475569] block">{{ $lap->kode_laporan }}</span>
                                            <span class="font-medium text-sm text-[#0F172A]">{{ $lap->judul }}</span>
                                        </td>
                                        <td><x-laporan.status-badge :status="$lap->status" /></td>
                                        <td class="text-right whitespace-nowrap">
                                            <a href="{{ route('laporan.edit', $lap) }}" class="btn btn-secondary btn-sm">Lanjutkan</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="lg:col-span-5 panel overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-[#0F172A]">Panduan Siap Dibuat Laporan</h2>
                        <p class="text-xs text-[#475569] mt-0.5">Sudah diverifikasi Kasubag dan belum memiliki laporan.</p>
                    </div>
                    <a href="{{ route('panduan.index') }}" class="text-xs link-action">Daftar panduan</a>
                </div>
                @if($panduanSiapLaporan->isEmpty())
                    <div class="px-5 py-8 text-sm text-[#475569]">
                        Belum ada panduan terverifikasi yang menunggu laporan.
                        <a href="{{ route('panduan.create') }}" class="link-action ml-1">Ajukan panduan pra-kegiatan</a>.
                    </div>
                @else
                    <ul class="divide-y divide-[#E2E8F0]">
                        @foreach($panduanSiapLaporan as $pnd)
                            <li class="px-5 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-code text-xs text-[#475569]">{{ $pnd->kode_panduan }}</p>
                                    <p class="text-sm font-medium text-[#0F172A] truncate">{{ $pnd->judul_kegiatan }}</p>
                                    <p class="text-xs text-[#475569]">{{ $pnd->tanggal_mulai->format('d/m/Y') }} s.d. {{ $pnd->tanggal_selesai->format('d/m/Y') }}</p>
                                </div>
                                <a href="{{ route('laporan.create', ['panduan_id' => $pnd->id]) }}" class="btn btn-primary btn-sm shrink-0">
                                    Buat Laporan
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif

    {{-- Bottom Section: Recent Report Archives & Real Audit Trail --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-7 panel overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-[#0F172A]">Laporan Terarsip Terbaru</h2>
                <div class="flex items-center gap-3">
                    <a href="{{ route('arsip.index') }}" class="text-xs link-action">Semua Laporan</a>
                </div>
            </div>
            @if($arsipTerbaru->isEmpty())
                <div class="px-5 py-8 text-sm text-[#475569]">
                    Belum ada laporan resmi yang tersimpan di repositori.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th>Kode Berkas</th>
                                <th>Judul &amp; Kategori</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($arsipTerbaru as $arsip)
                                <tr>
                                    <td class="font-code text-xs whitespace-nowrap">{{ $arsip->kode_berkas }}</td>
                                    <td>
                                        <p class="text-sm font-medium text-[#0F172A]">{{ $arsip->judul }}</p>
                                        <p class="text-xs text-[#475569]">{{ $arsip->kategori?->nama }} · {{ $arsip->formattedSize() }}</p>
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('arsip.show', $arsip) }}" class="link-action text-xs">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="lg:col-span-5 panel overflow-hidden" data-ajax-list="dashboard-activity">
            <div class="px-5 py-4 border-b border-[#E2E8F0]">
                <h2 class="text-base font-semibold text-[#0F172A]">Catatan Aktivitas Terkini</h2>
            </div>
            @if($aktivitasTerkini->isEmpty())
                <div class="px-5 py-8 text-sm text-[#475569]">
                    Belum ada catatan aktivitas yang terekam pada akun Anda.
                </div>
            @else
                <ul class="divide-y divide-[#E2E8F0]">
                    @foreach($aktivitasTerkini as $log)
                        <li class="px-5 py-3">
                            <p class="text-sm text-[#0F172A]">{{ $log->keterangan ?: $log->action }}</p>
                            <p class="text-xs text-[#475569] mt-0.5 flex items-center justify-between gap-2">
                                <span>{{ $log->user?->name ?: 'Sistem' }}</span>
                                <span class="font-code">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="p-4 border-t border-[#E2E8F0]">
                <x-ui.pagination :paginator="$aktivitasTerkini" />
            </div>
        </section>
    </div>
</div>
@endsection
