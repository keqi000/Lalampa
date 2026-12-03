@extends('layouts.admin')

@section('title', 'Ringkasan Sistem Admin')
@section('breadcrumb', 'Ringkasan Sistem')

@section('content')
<div class="space-y-6">
    <div class="pb-4 kop-rule flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="page-title">Ringkasan Operasional Sistem</h1>
            <p class="mt-1 text-sm text-[#475569]">Pemantauan terpusat arsip, akun pegawai aktif, alur laporan, dan aktivitas audit BPMP.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">Tambah Pegawai</a>
            <a href="{{ route('admin.instrumen.index') }}" class="btn btn-secondary btn-sm">Kelola Instrumen SPI</a>
        </div>
    </div>

    <section class="panel overflow-hidden" aria-label="Metrik sistem">
        <dl class="grid grid-cols-2 lg:grid-cols-6 divide-y lg:divide-y-0 lg:divide-x divide-[#E2E8F0]">
            <div class="p-4">
                <dt class="text-xs text-[#475569]">Total Arsip</dt>
                <dd class="mt-1 font-code text-2xl font-semibold text-[#0F172A]">{{ $totalArsip }}</dd>
            </div>
            <div class="p-4 border-l lg:border-l-0 border-[#E2E8F0]">
                <dt class="text-xs text-[#475569]">Pegawai Aktif</dt>
                <dd class="mt-1 font-code text-2xl font-semibold text-[#0F172A]">{{ $totalUserAktif }}</dd>
            </div>
            <div class="p-4">
                <dt class="text-xs text-[#475569]">Panduan Menunggu</dt>
                <dd class="mt-1 font-code text-2xl font-semibold text-[#92400E]">{{ $totalPanduanMenunggu }}</dd>
            </div>
            <div class="p-4 border-l lg:border-l-0 border-[#E2E8F0]">
                <dt class="text-xs text-[#475569]">Laporan Diproses</dt>
                <dd class="mt-1 font-code text-2xl font-semibold text-[#1E40AF]">{{ $totalLaporanProses }}</dd>
            </div>
            <div class="p-4">
                <dt class="text-xs text-[#475569]">Laporan Disahkan</dt>
                <dd class="mt-1 font-code text-2xl font-semibold text-[#166534]">{{ $totalLaporanDisahkan }}</dd>
            </div>
            <div class="p-4 border-l lg:border-l-0 border-[#E2E8F0]">
                <dt class="text-xs text-[#475569]">Instrumen SPI Aktif</dt>
                <dd class="mt-1 font-code text-2xl font-semibold text-[#0F172A]">{{ $totalInstrumenAktif }}</dd>
            </div>
        </dl>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-8 panel p-5">
            <h2 class="text-base font-semibold text-[#0F172A]">Jumlah Laporan Dibuat per Bulan pada Tahun {{ $year }}</h2>
            <p class="text-xs text-[#475569] mt-0.5 mb-4">Dihitung langsung dari tabel laporan di database MySQL.</p>
            <div class="h-64 relative">
                <canvas id="monthlyReportsChart" aria-label="Grafik batang jumlah laporan per bulan"></canvas>
            </div>
        </section>

        <section class="lg:col-span-4 panel p-5">
            <h2 class="text-base font-semibold text-[#0F172A] mb-3">Distribusi Status Laporan</h2>
            <dl class="divide-y divide-[#E2E8F0] text-sm">
                @foreach([
                    'draft' => 'Draft',
                    'menunggu_spi' => 'Menunggu SPI',
                    'menunggu_kasubag' => 'Menunggu Kasubag',
                    'menunggu_kepala' => 'Menunggu Kepala BPMP',
                    'disetujui' => 'Disetujui (Final)',
                    'revisi' => 'Perlu Revisi',
                    'ditolak' => 'Ditolak',
                ] as $st => $label)
                    <div class="py-2 flex items-center justify-between">
                        <dt class="text-[#334155]">{{ $label }}</dt>
                        <dd class="font-code font-semibold text-[#0F172A]">{{ $statusCounts[$st] ?? 0 }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <section class="panel overflow-hidden" data-ajax-list="admin-dashboard-audit">
        <div class="px-5 py-4 border-b border-[#E2E8F0] flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-[#0F172A]">Aktivitas Audit Terbaru</h2>
            <a href="{{ route('admin.audit-log.index') }}" class="text-xs link-action">Lihat seluruh audit log</a>
        </div>
        @if($recentLogs->isEmpty())
            <div class="p-6 text-sm text-[#475569]">Belum ada catatan audit pada database.</div>
        @else
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Keterangan</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentLogs as $log)
                            <tr>
                                <td class="font-code text-xs whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-sm">{{ $log->user?->name ?: 'Sistem' }}</td>
                                <td class="font-code text-xs text-[#1B4F72]">{{ $log->action }}</td>
                                <td class="text-sm text-[#334155]">{{ $log->keterangan ?: '-' }}</td>
                                <td class="font-code text-xs text-[#475569]">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="p-4 border-t border-[#E2E8F0]">
            <x-ui.pagination :paginator="$recentLogs" />
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('monthlyReportsChart');
    if (!el || typeof window.Chart === 'undefined') return;
    new window.Chart(el, {
        type: 'bar',
        data: {
            labels: @js($bulanLabels),
            datasets: [{
                label: 'Laporan',
                data: @js($monthlyTotals),
                backgroundColor: '#1B4F72',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, color: '#475569' }, grid: { color: '#E2E8F0' } },
                x: { ticks: { color: '#475569' }, grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
