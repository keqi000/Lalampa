<h1 class="doc-title">DAFTAR LAMPIRAN LAPORAN</h1>
<p class="doc-subtitle"><span class="mono">{{ $laporan->kode_laporan }}</span> | {{ $laporan->judul }}</p>

<h2 class="bab">Lampiran 1. Panduan Kegiatan Terverifikasi Kasubag</h2>
@if($laporan->panduan)
    <table class="data-table">
        <tr>
            <th style="width: 30%;">Kode Panduan</th>
            <td class="mono">{{ $laporan->panduan->kode_panduan }}</td>
        </tr>
        <tr>
            <th>Judul Kegiatan</th>
            <td>{{ $laporan->panduan->judul_kegiatan }}</td>
        </tr>
        <tr>
            <th>Jadwal Pelaksanaan</th>
            <td>{{ $laporan->panduan->tanggal_mulai->translatedFormat('d F Y') }} s.d. {{ $laporan->panduan->tanggal_selesai->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <th>Nama File Sistem</th>
            <td class="mono">{{ $laporan->panduan->file_name_sistem }}</td>
        </tr>
        <tr>
            <th>Verifikasi Kasubag</th>
            <td>Disetujui oleh {{ $laporan->panduan->verifikator?->name }} pada {{ $laporan->panduan->verified_at?->translatedFormat('d F Y, H:i') }}</td>
        </tr>
    </table>
@else
    <p class="isi-paragraf">Tidak terdapat panduan kegiatan tertaut pada laporan ini.</p>
@endif

<h2 class="bab">Lampiran 2. Berita Acara Rapat Rutin dan Rapat Tidak Rutin</h2>
@if($laporan->lampiranRapats->isEmpty())
    <p class="isi-paragraf">Tidak terdapat lampiran berita acara rapat.</p>
@else
    @foreach($laporan->lampiranRapats as $rapat)
        <p style="font-weight: bold; margin: 8px 0 4px 0;">
            {{ $rapat->jenisLabel() }} (<span class="mono">{{ $rapat->kode_lampiran }}</span>)
        </p>
        <table class="data-table">
            <tr>
                <th style="width: 24%;">Tanggal / Waktu</th>
                <td>{{ $rapat->tanggal->translatedFormat('d F Y') }} {{ $rapat->waktu }}</td>
                <th style="width: 20%;">Tempat</th>
                <td>{{ $rapat->tempat }}</td>
            </tr>
            <tr>
                <th>Pimpinan Rapat</th>
                <td colspan="3">{{ $rapat->pimpinan_rapat }}</td>
            </tr>
            <tr>
                <th>Agenda</th>
                <td colspan="3">{{ $rapat->agenda }}</td>
            </tr>
            <tr>
                <th>Notulen</th>
                <td colspan="3" style="white-space: pre-line;">{{ $rapat->notulen }}</td>
            </tr>
            <tr>
                <th>Kesimpulan</th>
                <td colspan="3">{{ $rapat->kesimpulan }}</td>
            </tr>
            @if($rapat->tindak_lanjut)
                <tr>
                    <th>Tindak Lanjut</th>
                    <td colspan="3">{{ $rapat->tindak_lanjut }}</td>
                </tr>
            @endif
        </table>
    @endforeach
@endif

<h2 class="bab">Lampiran 3. Monitoring dan Evaluasi (Monev)</h2>
@if($laporan->lampiranMonevs->isEmpty())
    <p class="isi-paragraf">Tidak terdapat lampiran monitoring dan evaluasi.</p>
@else
    @foreach($laporan->lampiranMonevs as $monev)
        <p style="font-weight: bold; margin: 8px 0 4px 0;">
            <span class="mono">{{ $monev->kode_lampiran }}</span> | Periode {{ $monev->periode_mulai->translatedFormat('d F Y') }} s.d. {{ $monev->periode_selesai->translatedFormat('d F Y') }}
        </p>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Indikator Kinerja</th>
                    <th style="width: 14%;">Target</th>
                    <th style="width: 14%;">Realisasi</th>
                    <th style="width: 12%;">Capaian</th>
                    <th style="width: 16%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monev->indikator ?? [] as $ind)
                    <tr>
                        <td>{{ $ind['indikator'] ?? '-' }}</td>
                        <td>{{ $ind['target'] ?? '-' }}</td>
                        <td>{{ $ind['realisasi'] ?? '-' }}</td>
                        <td class="mono">{{ $ind['persentase'] ?? '-' }}</td>
                        <td>{{ $ind['status'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="isi-paragraf"><strong>Analisis:</strong> {{ $monev->analisis }}</p>
        @if($monev->kendala)
            <p class="isi-paragraf"><strong>Kendala:</strong> {{ $monev->kendala }}</p>
        @endif
        <p class="isi-paragraf"><strong>Rekomendasi:</strong> {{ $monev->rekomendasi }}</p>
    @endforeach
@endif

<h2 class="bab">Lampiran 4. Daftar Biodata Peserta Terverifikasi</h2>
@if($laporan->lampiranBiodataDisetujui->isEmpty())
    <p class="isi-paragraf">Tidak terdapat data biodata peserta terverifikasi.</p>
@else
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 24%;">Nama Lengkap &amp; NIP/NIK</th>
                <th style="width: 22%;">Jabatan / Golongan</th>
                <th style="width: 27%;">Unit Kerja / Instansi</th>
                <th style="width: 12%;">Peran</th>
                <th style="width: 10%;">Kontak</th>
            </tr>
        </thead>
        <tbody>
            @foreach($laporan->lampiranBiodataDisetujui as $idx => $bio)
                <tr>
                    <td class="mono">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $bio->nama_lengkap }}</strong><br>
                        <span class="mono" style="font-size: 8pt;">{{ $bio->nip_nik ?: '-' }}</span>
                    </td>
                    <td>
                        {{ $bio->jabatan }}
                        @if($bio->pangkat_golongan)
                            <br>{{ $bio->pangkat_golongan }}
                        @endif
                    </td>
                    <td>{{ $bio->unit_kerja_instansi }}</td>
                    <td>{{ $bio->peran_kegiatan ?: 'Peserta' }}</td>
                    <td class="mono" style="font-size: 8pt;">{{ $bio->no_hp ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2 class="bab">Lampiran 5. Daftar Dokumen Pendukung (SPD, SPT, dan Lainnya)</h2>
@if($laporan->lampiranDokumens->isEmpty())
    <p class="isi-paragraf">Tidak terdapat dokumen pendukung tambahan yang diunggah.</p>
@else
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 22%;">Jenis Dokumen</th>
                <th style="width: 32%;">Judul Dokumen</th>
                <th style="width: 40%;">Nama File Sistem</th>
            </tr>
        </thead>
        <tbody>
            @foreach($laporan->lampiranDokumens as $idx => $dok)
                <tr>
                    <td class="mono">{{ $idx + 1 }}</td>
                    <td>{{ $dok->jenisLabel() }}</td>
                    <td>{{ $dok->judul_dokumen }}</td>
                    <td class="mono" style="font-size: 8pt;">{{ $dok->file_name_sistem }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
