<h1 class="doc-title">{{ $laporan->judul }}</h1>
<p class="doc-subtitle">Kode Dokumen: <span class="mono">{{ $laporan->kode_laporan }}</span> | Tanggal: {{ $laporan->tanggal_laporan->translatedFormat('d F Y') }}</p>

@if($laporan->dasar_hukum)
    <h2 class="bab">Dasar Hukum</h2>
    <p class="isi-paragraf">{{ $laporan->dasar_hukum }}</p>
@endif

<h2 class="bab">I. Pendahuluan</h2>
<p class="isi-paragraf">{{ $laporan->pendahuluan }}</p>

<h2 class="bab">II. Tujuan</h2>
<p class="isi-paragraf">{{ $laporan->tujuan }}</p>

<h2 class="bab">III. Pelaksanaan Kegiatan</h2>
<p class="isi-paragraf">{{ $laporan->pelaksanaan }}</p>

<h2 class="bab">IV. Hasil yang Dicapai</h2>
<p class="isi-paragraf">{{ $laporan->hasil }}</p>

<h2 class="bab">V. Kesimpulan</h2>
<p class="isi-paragraf">{{ $laporan->kesimpulan }}</p>

@if($laporan->saran)
    <h2 class="bab">VI. Saran dan Rekomendasi</h2>
    <p class="isi-paragraf">{{ $laporan->saran }}</p>
@endif
