@props(['laporan', 'current'])

@php
    $steps = [
        ['key' => 'utama', 'num' => '1', 'label' => 'Laporan Utama', 'url' => route('laporan.edit', $laporan)],
        ['key' => 'rapat-rutin', 'num' => '2', 'label' => 'Rapat Rutin', 'url' => route('laporan.lampiran.rapat-rutin', $laporan)],
        ['key' => 'rapat-tidak-rutin', 'num' => '3', 'label' => 'Rapat Tidak Rutin', 'url' => route('laporan.lampiran.rapat-tidak-rutin', $laporan)],
        ['key' => 'monev', 'num' => '4', 'label' => 'Monev', 'url' => route('laporan.lampiran.monev', $laporan)],
        ['key' => 'biodata', 'num' => '5', 'label' => 'Biodata Peserta', 'url' => route('laporan.lampiran.biodata', $laporan)],
        ['key' => 'dokumen', 'num' => '6', 'label' => 'Dokumen Upload', 'url' => route('laporan.lampiran.dokumen', $laporan)],
        ['key' => 'ringkasan', 'num' => '7', 'label' => 'Pratinjau & Kirim', 'url' => route('laporan.show', $laporan)],
    ];
@endphp

<div class="mb-6 space-y-3">
    <nav aria-label="Tahapan penyusunan laporan" class="panel p-2 overflow-x-auto">
        <ol class="flex items-center gap-1.5 min-w-max">
            @foreach($steps as $step)
                @php $active = $current === $step['key']; @endphp
                <li>
                    <a href="{{ $step['url'] }}"
                       aria-current="{{ $active ? 'step' : 'false' }}"
                       class="inline-flex items-center gap-2 px-3 py-2 min-h-[40px] rounded-[6px] text-xs font-medium transition-colors {{ $active ? 'bg-[#1B4F72] text-white' : 'text-[#334155] hover:bg-[#F1F5F9]' }}">
                        <span class="font-code px-1.5 py-0.5 rounded-[4px] {{ $active ? 'bg-white/20 text-white' : 'bg-[#F1F5F9] text-[#475569]' }}">
                            {{ $step['num'] }}
                        </span>
                        <span>{{ $step['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    @if($laporan->panduan)
        <div class="rounded-[6px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-[#166534]">
            <div>
                <p class="font-semibold">Lampiran Panduan Kegiatan Terpasang Otomatis</p>
                <p class="mt-0.5">
                    <span class="font-code">{{ $laporan->panduan->kode_panduan }}</span>: {{ $laporan->panduan->judul_kegiatan }}
                    (Disetujui Kasubag {{ $laporan->panduan->verified_at?->format('d/m/Y') }})
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('panduan.show', $laporan->panduan) }}" class="btn btn-secondary btn-sm">Lihat Panduan</a>
                <a href="{{ route('panduan.download', $laporan->panduan) }}" class="btn btn-secondary btn-sm">Unduh</a>
            </div>
        </div>
    @else
        <div class="rounded-[6px] border border-[#E2E8F0] bg-white px-4 py-2.5 text-xs text-[#475569] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <span>Belum ada Panduan Kegiatan terverifikasi yang ditautkan ke laporan ini.</span>
            <a href="{{ route('laporan.edit', $laporan) }}" class="link-action">Tautkan Panduan di Laporan Utama</a>
        </div>
    @endif
</div>
