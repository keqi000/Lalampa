<div class="kop">
    <p class="kop-kementerian">{{ $konfig['kementerian'] }}</p>
    <p class="kop-instansi">{{ $konfig['instansi'] }}</p>
    @if($konfig['alamat'])
        <p class="kop-alamat">{{ $konfig['alamat'] }}</p>
    @endif
    @if($konfig['kontak'])
        <p class="kop-alamat">{{ $konfig['kontak'] }}</p>
    @endif
</div>
<div class="kop-subline"></div>

@if($laporan->status !== 'disetujui')
    <div class="draft-watermark">
        PRATINJAU DOKUMEN (Status saat ini: {{ $laporan->statusLabel() }}). Lembar Pengesahan final terisi penuh setelah pengesahan Kepala BPMP.
    </div>
@endif

<h1 class="doc-title">{{ $konfig['pengesahan_judul'] }}</h1>
<p class="doc-subtitle">{{ $laporan->judul }}</p>

<table class="meta-table">
    <tr>
        <td class="meta-label">Kode Laporan</td>
        <td class="meta-colon">:</td>
        <td class="mono">{{ $laporan->kode_laporan }}</td>
    </tr>
    <tr>
        <td class="meta-label">Jenis Laporan</td>
        <td class="meta-colon">:</td>
        <td>{{ $laporan->jenis_laporan }}</td>
    </tr>
    <tr>
        <td class="meta-label">Kategori</td>
        <td class="meta-colon">:</td>
        <td>{{ $laporan->kategori?->fullLabel() }}</td>
    </tr>
    <tr>
        <td class="meta-label">Tanggal Laporan</td>
        <td class="meta-colon">:</td>
        <td>{{ $konfig['kota'] }}, {{ $laporan->tanggal_laporan->translatedFormat('d F Y') }}</td>
    </tr>
    <tr>
        <td class="meta-label">Panduan Pra-Kegiatan</td>
        <td class="meta-colon">:</td>
        <td>
            @if($laporan->panduan)
                <span class="mono">{{ $laporan->panduan->kode_panduan }}</span> ({{ $laporan->panduan->judul_kegiatan }})
            @else
                Tidak ditautkan
            @endif
        </td>
    </tr>
    <tr>
        <td class="meta-label">Status Pengesahan</td>
        <td class="meta-colon">:</td>
        <td><strong>{{ $laporan->statusLabel() }}</strong></td>
    </tr>
</table>

<table class="sign-table">
    <tr>
        <td>
            <div class="sign-role">1. Pembuat Laporan</div>
            <div class="sign-status">
                Diajukan pada: {{ $laporan->submitted_at ? $laporan->submitted_at->translatedFormat('d F Y, H:i') : 'Belum dikirim' }}
            </div>
            <div class="sign-name">{{ $laporan->pembuat?->name }}</div>
            <div class="sign-nip">NIP {{ $laporan->pembuat?->nip ?: '-' }} | {{ $laporan->pembuat?->jabatan ?: 'Staf BPMP' }}</div>
        </td>
        <td>
            <div class="sign-role">2. Pemeriksa SPI (Tahap 1)</div>
            <div class="sign-status">
                @if($approvalSpi && $approvalSpi->aksi === 'setuju')
                    Disetujui (Checklist Lengkap) pada {{ $approvalSpi->reviewed_at->translatedFormat('d F Y, H:i') }}
                @else
                    Menunggu persetujuan SPI
                @endif
            </div>
            <div class="sign-name">{{ $approvalSpi?->reviewer?->name ?: 'Belum diverifikasi' }}</div>
            <div class="sign-nip">NIP {{ $approvalSpi?->reviewer?->nip ?: '-' }} | Satuan Pengawas Internal</div>
        </td>
    </tr>
    <tr>
        <td>
            <div class="sign-role">3. Kepala Subbagian (Tahap 2)</div>
            <div class="sign-status">
                @if($approvalKasubag && $approvalKasubag->aksi === 'setuju')
                    Disetujui pada {{ $approvalKasubag->reviewed_at->translatedFormat('d F Y, H:i') }}
                @else
                    Menunggu persetujuan Kasubag
                @endif
            </div>
            <div class="sign-name">{{ $approvalKasubag?->reviewer?->name ?: 'Belum diverifikasi' }}</div>
            <div class="sign-nip">NIP {{ $approvalKasubag?->reviewer?->nip ?: '-' }} | Kepala Subbagian</div>
        </td>
        <td>
            <div class="sign-role">4. Kepala BPMP (Pengesahan Akhir)</div>
            <div class="sign-status">
                @if($approvalKepala && $approvalKepala->aksi === 'setuju')
                    Disahkan Final pada {{ $approvalKepala->reviewed_at->translatedFormat('d F Y, H:i') }}
                @else
                    Menunggu pengesahan Kepala BPMP
                @endif
            </div>
            <div class="sign-name">{{ $approvalKepala?->reviewer?->name ?: 'Belum disahkan' }}</div>
            <div class="sign-nip">NIP {{ $approvalKepala?->reviewer?->nip ?: '-' }} | Kepala BPMP</div>
        </td>
    </tr>
</table>

<div class="verify-box">
    <table class="verify-table">
        <tr>
            <td style="width: 78%; vertical-align: middle;">
                <strong>Kode Verifikasi Dokumen:</strong> <span class="mono">{{ $laporan->verificationCode() }}</span><br>
                {{ $konfig['pengesahan_catatan'] }}<br>
                Dicetak melalui sistem pada {{ now()->translatedFormat('d F Y, H:i') }}.
            </td>
            <td style="width: 22%; text-align: right; vertical-align: middle;">
                <img src="data:image/svg+xml;base64,{{ $qrSvgBase64 }}" width="76" height="76" alt="QR Verifikasi">
            </td>
        </tr>
    </table>
</div>
