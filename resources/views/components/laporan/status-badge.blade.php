@props(['status', 'label' => null])

@php
    $styles = match ($status) {
        'disetujui', 'setuju' => 'bg-[#F0FDF4] text-[#166534] border-[#BBF7D0]',
        'revisi', 'menunggu_verifikasi' => 'bg-[#FFFBEB] text-[#92400E] border-[#FDE68A]',
        'ditolak', 'tolak' => 'bg-[#FEF2F2] text-[#991B1B] border-[#FECACA]',
        'menunggu_spi', 'menunggu_kasubag', 'menunggu_kepala' => 'bg-[#EFF6FF] text-[#1E40AF] border-[#BFDBFE]',
        default => 'bg-[#F1F5F9] text-[#334155] border-[#CBD5E1]',
    };

    $text = $label ?? match ($status) {
        'draft' => 'Draft',
        'menunggu_spi' => 'Menunggu SPI',
        'menunggu_kasubag' => 'Menunggu Kasubag',
        'menunggu_kepala' => 'Menunggu Kepala BPMP',
        'disetujui', 'setuju' => 'Disetujui',
        'revisi' => 'Perlu Revisi',
        'ditolak', 'tolak' => 'Ditolak',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        default => ucfirst(str_replace('_', ' ', (string) $status)),
    };
@endphp

<span class="inline-flex items-center px-2 py-0.5 rounded-[4px] border text-xs font-medium whitespace-nowrap {{ $styles }}">
    {{ $text }}
</span>
