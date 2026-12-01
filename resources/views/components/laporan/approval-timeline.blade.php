@props(['laporan'])

@php
    $spi = $laporan->latestApprovalByStage(1);
    $kasubag = $laporan->latestApprovalByStage(2);
    $kepala = $laporan->latestApprovalByStage(3);

    $stages = [
        [
            'step' => '01',
            'role' => 'Pembuat Laporan',
            'actor' => $laporan->pembuat?->name,
            'state' => $laporan->submitted_at ? 'done' : 'current',
            'meta' => $laporan->submitted_at ? 'Dikirim ' . $laporan->submitted_at->format('d/m/Y H:i') : 'Status: ' . $laporan->statusLabel(),
            'note' => null,
        ],
        [
            'step' => '02',
            'role' => 'Pemeriksaan SPI',
            'actor' => $spi?->reviewer?->name,
            'state' => $spi ? ($spi->aksi === 'setuju' ? 'done' : $spi->aksi) : ($laporan->status === 'menunggu_spi' ? 'current' : 'waiting'),
            'meta' => $spi ? $spi->aksiLabel() . ' (' . $spi->reviewed_at->format('d/m/Y H:i') . ')' : ($laporan->status === 'menunggu_spi' ? 'Sedang menunggu telaah SPI' : 'Belum diproses'),
            'note' => $spi?->catatan,
        ],
        [
            'step' => '03',
            'role' => 'Telaah Kasubag',
            'actor' => $kasubag?->reviewer?->name,
            'state' => $kasubag ? ($kasubag->aksi === 'setuju' ? 'done' : $kasubag->aksi) : ($laporan->status === 'menunggu_kasubag' ? 'current' : 'waiting'),
            'meta' => $kasubag ? $kasubag->aksiLabel() . ' (' . $kasubag->reviewed_at->format('d/m/Y H:i') . ')' : ($laporan->status === 'menunggu_kasubag' ? 'Sedang menunggu Kasubag' : 'Belum diproses'),
            'note' => $kasubag?->catatan,
        ],
        [
            'step' => '04',
            'role' => 'Pengesahan Kepala BPMP',
            'actor' => $kepala?->reviewer?->name,
            'state' => $kepala ? ($kepala->aksi === 'setuju' ? 'done' : $kepala->aksi) : ($laporan->status === 'menunggu_kepala' ? 'current' : 'waiting'),
            'meta' => $kepala ? $kepala->aksiLabel() . ' (' . $kepala->reviewed_at->format('d/m/Y H:i') . ')' : ($laporan->status === 'menunggu_kepala' ? 'Menunggu pengesahan akhir' : 'Belum diproses'),
            'note' => $kepala?->catatan,
        ],
    ];
@endphp

<div class="panel p-4 sm:p-5">
    <h2 class="text-xs font-semibold uppercase tracking-wider text-[#475569] mb-4">Alur Persetujuan 4 Tahap</h2>
    <ol class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach($stages as $stage)
            @php
                $cardClass = match ($stage['state']) {
                    'done' => 'border-[#BBF7D0] bg-[#F0FDF4]/60',
                    'current' => 'border-[#1B4F72] bg-[#EFF6FF]/60',
                    'revisi' => 'border-[#FDE68A] bg-[#FFFBEB]/70',
                    'tolak' => 'border-[#FECACA] bg-[#FEF2F2]/70',
                    default => 'border-[#E2E8F0] bg-[#F8FAFC]',
                };
                $numClass = match ($stage['state']) {
                    'done' => 'bg-[#166534] text-white',
                    'current' => 'bg-[#1B4F72] text-white',
                    'revisi' => 'bg-[#92400E] text-white',
                    'tolak' => 'bg-[#991B1B] text-white',
                    default => 'bg-[#E2E8F0] text-[#334155]',
                };
            @endphp
            <li class="rounded-[6px] border p-3.5 {{ $cardClass }}">
                <div class="flex items-center gap-2">
                    <span class="font-code text-xs font-semibold px-1.5 py-0.5 rounded-[4px] {{ $numClass }}">{{ $stage['step'] }}</span>
                    <span class="text-sm font-semibold text-[#0F172A]">{{ $stage['role'] }}</span>
                </div>
                @if($stage['actor'])
                    <p class="mt-2 text-xs font-medium text-[#334155]">{{ $stage['actor'] }}</p>
                @endif
                <p class="mt-1 text-xs text-[#475569]">{{ $stage['meta'] }}</p>
                @if($stage['note'])
                    <p class="mt-2 pt-2 border-t border-[#E2E8F0] text-xs text-[#334155]">Catatan: {{ $stage['note'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</div>
