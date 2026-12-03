<h1 class="doc-title">DAFTAR LAMPIRAN LAPORAN</h1>
<p class="doc-subtitle"><span class="mono">{{ $laporan->kode_laporan }}</span> | {{ $laporan->judul }}</p>

@php
    $selectedLampiran = $laporan->lampiran_types ?? [];
    $lampiranIndex = 0;
@endphp

@if($laporan->panduan)
    <h2 class="bab">Lampiran {{ ++$lampiranIndex }}. Panduan Kegiatan Terverifikasi Kasubag</h2>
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
@endif

@php
    $selectedRapatTypes = array_values(array_filter([
        in_array('rapat_rutin', $selectedLampiran, true) ? 'rutin' : null,
        in_array('rapat_tidak_rutin', $selectedLampiran, true) ? 'tidak_rutin' : null,
    ]));
    $selectedRapats = $laporan->lampiranRapats->whereIn('jenis', $selectedRapatTypes);
@endphp
@if($selectedRapatTypes && $selectedRapats->isNotEmpty())
    <h2 class="bab">Lampiran {{ ++$lampiranIndex }}. Berita Acara Rapat</h2>
    @foreach($selectedRapats as $rapat)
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

@if(in_array('monev', $selectedLampiran, true) && $laporan->lampiranMonevs->isNotEmpty())
    <h2 class="bab">Lampiran {{ ++$lampiranIndex }}. Monitoring dan Evaluasi (Monev)</h2>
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

@if(in_array('biodata', $selectedLampiran, true))
    <h2 class="bab">Lampiran {{ ++$lampiranIndex }}. Daftar Biodata Peserta Terverifikasi</h2>
    @if($laporan->lampiranBiodataDisetujui->isEmpty())
        <p class="isi-paragraf">Tidak terdapat data biodata peserta terverifikasi.</p>
    @else
        @foreach($laporan->lampiranBiodataDisetujui as $bio)
            @php $fields = $bio->field_schema ?: $biodataType->fields; @endphp
            <p style="font-weight: bold; margin: 8px 0 4px 0;">{{ $bio->fieldValue('nama_lengkap') }}</p>
            <table class="data-table">
                @foreach($fields as $field)
                    @php $value = $bio->fieldValue($field['key']); @endphp
                    <tr>
                        <th style="width: 30%;">{{ $field['label'] }}</th>
                        <td>
                            @if($field['type'] === 'repeater' && is_array($value))
                                @foreach($value as $row)
                                    <p>{{ collect($field['fields'])->map(fn ($child) => app(\App\Services\LampiranFieldService::class)->valueForDisplay($row[$child['key']] ?? null))->filter()->implode(' · ') }}</p>
                                @endforeach
                            @elseif(is_array($value) && isset($value['name']))
                                {{ $value['name'] }}
                            @else
                                {{ is_array($value) ? implode(', ', $value) : ($value ?: '-') }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif
@endif

@if(in_array('dokumen', $selectedLampiran, true) && $laporan->lampiranDokumens->isNotEmpty())
    <h2 class="bab">Lampiran {{ ++$lampiranIndex }}. Daftar Dokumen Pendukung (SPD, SPT, dan Lainnya)</h2>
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

@foreach($laporan->lampiranEntries as $entry)
    @if(in_array($entry->type->slug, $selectedLampiran, true))
        <h2 class="bab">Lampiran {{ ++$lampiranIndex }}. {{ $entry->type->label }}</h2>
        <table class="data-table">
            @foreach($entry->field_schema ?: $entry->type->fields as $field)
                @php $value = $entry->values[$field['key']] ?? null; @endphp
                <tr>
                    <th style="width: 30%;">{{ $field['label'] }}</th>
                    <td>
                        @if($field['type'] === 'repeater' && is_array($value))
                            @foreach($value as $row)
                                <p>{{ collect($field['fields'])->map(fn ($child) => app(\App\Services\LampiranFieldService::class)->valueForDisplay($row[$child['key']] ?? null))->filter()->implode(' · ') }}</p>
                            @endforeach
                        @elseif(is_array($value) && isset($value['name']))
                            {{ $value['name'] }}
                        @else
                            {{ is_array($value) ? implode(', ', $value) : ($value ?: '-') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif
@endforeach
