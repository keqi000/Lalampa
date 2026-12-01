@extends('layouts.app')

@section('title', 'Biodata Peserta & Tautan Eksternal | ' . $laporan->kode_laporan)
@section('breadcrumb', 'Laporan / Lampiran Biodata Peserta')

@section('content')
@php
    $pendingCount = $laporan->lampiranBiodatas->where('status_verifikasi', 'menunggu_verifikasi')->count();
    $approvedCount = $laporan->lampiranBiodatas->where('status_verifikasi', 'disetujui')->count();
@endphp
<div class="max-w-5xl space-y-6"
     x-data="{
         copied: false,
         editItem: null,
         copyLink() {
             window.bpmpCopyText(@js($externalUrl ?? ''), (ok) => {
                 if (ok) {
                     this.copied = true;
                     setTimeout(() => this.copied = false, 2500);
                 }
             });
         }
     }"
     @keydown.escape.window="editItem = null">
    <div class="pb-4 kop-rule">
        <p class="font-code text-xs font-semibold text-[#1B4F72]">{{ $laporan->kode_laporan }}</p>
        <h1 class="page-title mt-1">Biodata Peserta &amp; Tautan Eksternal</h1>
        <p class="mt-1 text-sm text-[#475569]">Bagikan tautan bertoken ke peserta di luar sistem, lalu verifikasi isiannya agar dicetak pada lampiran PDF resmi.</p>
    </div>

    <x-laporan.step-bar :laporan="$laporan" current="biodata" />

    {{-- Link Control + QR Code Panel --}}
    <section class="panel p-5 sm:p-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-[#0F172A]">Kontrol Tautan Pengisian Peserta</h2>
                    @if($laporan->isBiodataLinkOpen())
                        <span class="px-2 py-0.5 rounded-[4px] bg-[#F0FDF4] border border-[#BBF7D0] text-xs font-medium text-[#166534]">Tautan Terbuka</span>
                    @else
                        <span class="px-2 py-0.5 rounded-[4px] bg-[#F1F5F9] border border-[#CBD5E1] text-xs font-medium text-[#334155]">Tautan Ditutup</span>
                    @endif
                </div>

                @if($externalUrl)
                    <div>
                        <label for="external_url_box" class="block text-xs font-medium text-[#475569] mb-1">Tautan Khusus Peserta (Write-Only)</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input id="external_url_box" type="text" readonly value="{{ $externalUrl }}" class="input-field font-code text-xs bg-[#F8FAFC]">
                            <button type="button" @click="copyLink()" class="btn btn-secondary shrink-0">
                                <span x-show="!copied">Salin Link Peserta</span>
                                <span x-show="copied" x-cloak>Tautan Tersalin</span>
                            </button>
                            <a href="{{ $externalUrl }}" target="_blank" rel="noopener" class="btn btn-secondary shrink-0">Buka Form</a>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('laporan.lampiran.biodata.link', $laporan) }}" class="pt-2 border-t border-[#E2E8F0] space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                        <label class="flex items-center gap-2.5 p-3 rounded-[6px] border border-[#CBD5E1] bg-white min-h-[44px]">
                            <input type="checkbox" name="biodata_link_active" value="1" @checked($laporan->biodata_link_active) class="w-4 h-4 rounded-[4px]">
                            <span class="text-sm font-medium text-[#0F172A]">Aktifkan formulir biodata peserta</span>
                        </label>

                        <div>
                            <label for="biodata_link_expires_at" class="block text-xs font-medium text-[#475569] mb-1">Batas Waktu Kedaluwarsa (opsional)</label>
                            <input id="biodata_link_expires_at" name="biodata_link_expires_at" type="datetime-local"
                                   value="{{ $laporan->biodata_link_expires_at?->format('Y-m-d\TH:i') }}"
                                   class="input-field font-code text-xs">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="submit" class="btn btn-primary">Simpan Pengaturan Link</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('laporan.lampiran.biodata.regenerate', $laporan) }}" onsubmit="return confirm('Buat ulang token link? Tautan lama akan langsung tidak berlaku.')">
                    @csrf
                    <button type="submit" class="text-xs link-action">Perbarui token tautan (nonaktifkan link lama)</button>
                </form>
            </div>

            <div class="lg:col-span-4 flex flex-col items-center justify-center rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-4 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#475569] mb-2">QR Code Ruang Kegiatan</p>
                @if($qrSvg)
                    <div class="bg-white p-2 border border-[#CBD5E1] rounded-[6px] inline-block" aria-label="QR Code tautan biodata peserta">
                        {!! $qrSvg !!}
                    </div>
                @endif
                <p class="mt-2 text-xs text-[#475569]">Peserta cukup memindai QR Code ini untuk membuka formulir biodata di ponsel.</p>
            </div>
        </div>
    </section>

    {{-- Participant Verification Ledger --}}
    <section class="panel overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0] bg-[#F8FAFC] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-[#0F172A]">Verifikasi Biodata Peserta Masuk</h2>
                <p class="text-xs text-[#475569] mt-0.5">
                    Total masuk: <strong class="font-code">{{ $laporan->lampiranBiodatas->count() }}</strong>
                    · Disetujui untuk PDF: <strong class="font-code text-[#166534]">{{ $approvedCount }}</strong>
                    · Menunggu verifikasi: <strong class="font-code text-[#92400E]">{{ $pendingCount }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($pendingCount > 0)
                    <form method="POST" action="{{ route('laporan.lampiran.biodata.approve-all', $laporan) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">Setujui Semua yang Menunggu ({{ $pendingCount }})</button>
                    </form>
                @endif
                <a href="{{ route('laporan.lampiran.dokumen', $laporan) }}" class="btn btn-secondary btn-sm">Lanjut ke Dokumen Upload</a>
            </div>
        </div>

        @if($laporan->lampiranBiodatas->isEmpty())
            <div class="p-6 text-sm text-[#475569]">
                Belum ada peserta yang mengisi melalui tautan eksternal. Aktifkan tautan di atas dan bagikan ke peserta kegiatan.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Peserta</th>
                            <th>Jabatan &amp; Instansi</th>
                            <th>Kontak &amp; Peran</th>
                            <th>Status</th>
                            <th class="text-right">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporan->lampiranBiodatas as $bio)
                            <tr>
                                <td class="min-w-[180px]">
                                    <p class="font-medium text-sm text-[#0F172A]">{{ $bio->nama_lengkap }}</p>
                                    <p class="font-code text-xs text-[#475569]">{{ $bio->nip_nik ?: 'Tanpa NIP/NIK' }}</p>
                                    @if($bio->pangkat_golongan)
                                        <p class="text-xs text-[#475569]">{{ $bio->pangkat_golongan }}</p>
                                    @endif
                                </td>
                                <td class="min-w-[200px]">
                                    <p class="text-sm text-[#0F172A]">{{ $bio->jabatan }}</p>
                                    <p class="text-xs text-[#475569]">{{ $bio->unit_kerja_instansi }}</p>
                                </td>
                                <td class="text-xs text-[#334155]">
                                    <p>{{ $bio->peran_kegiatan ?: 'Peserta' }}</p>
                                    @if($bio->no_hp)<p class="font-code">{{ $bio->no_hp }}</p>@endif
                                    @if($bio->email)<p>{{ $bio->email }}</p>@endif
                                </td>
                                <td><x-laporan.status-badge :status="$bio->status_verifikasi" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if($bio->status_verifikasi !== 'disetujui')
                                            <form method="POST" action="{{ route('laporan.lampiran.biodata.verify', [$laporan, $bio]) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status_verifikasi" value="disetujui">
                                                <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="editItem = @js([
                                                    'url' => route('laporan.lampiran.biodata.verify', [$laporan, $bio]),
                                                    'nama_lengkap' => $bio->nama_lengkap,
                                                    'nip_nik' => $bio->nip_nik ?? '',
                                                    'jabatan' => $bio->jabatan,
                                                    'pangkat_golongan' => $bio->pangkat_golongan ?? '',
                                                    'unit_kerja_instansi' => $bio->unit_kerja_instansi,
                                                    'no_hp' => $bio->no_hp ?? '',
                                                    'email' => $bio->email ?? '',
                                                    'peran_kegiatan' => $bio->peran_kegiatan ?? 'Peserta',
                                                    'status_verifikasi' => $bio->status_verifikasi,
                                                    'catatan_verifikasi' => $bio->catatan_verifikasi ?? '',
                                                ])"
                                                class="btn btn-secondary btn-sm">
                                            Edit
                                        </button>
                                        @if($bio->status_verifikasi !== 'ditolak')
                                            <form method="POST" action="{{ route('laporan.lampiran.biodata.verify', [$laporan, $bio]) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="status_verifikasi" value="ditolak">
                                                <button type="submit" class="btn btn-danger-outline btn-sm">Tolak</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Accessible Edit Modal (closable with Escape) --}}
    <div x-show="editItem !== null"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="edit-biodata-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0F172A]/50">
        <div @click.outside="editItem = null" class="w-full max-w-lg bg-white rounded-[8px] border border-[#CBD5E1] shadow-[0_10px_25px_rgba(15,23,42,0.12)] p-6 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0]">
                <h2 id="edit-biodata-title" class="text-base font-semibold text-[#0F172A]">Koreksi &amp; Verifikasi Biodata</h2>
                <button type="button" @click="editItem = null" class="btn btn-ghost btn-sm" aria-label="Tutup jendela">Tutup</button>
            </div>

            <template x-if="editItem">
                <form method="POST" :action="editItem.url" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="m_nama" class="block text-xs font-medium text-[#0F172A] mb-1">Nama Lengkap</label>
                        <input id="m_nama" name="nama_lengkap" type="text" x-model="editItem.nama_lengkap" required class="input-field">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="m_nip" class="block text-xs font-medium text-[#0F172A] mb-1">NIP / NIK</label>
                            <input id="m_nip" name="nip_nik" type="text" x-model="editItem.nip_nik" class="input-field font-code">
                        </div>
                        <div>
                            <label for="m_pangkat" class="block text-xs font-medium text-[#0F172A] mb-1">Pangkat / Golongan</label>
                            <input id="m_pangkat" name="pangkat_golongan" type="text" x-model="editItem.pangkat_golongan" class="input-field">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="m_jabatan" class="block text-xs font-medium text-[#0F172A] mb-1">Jabatan</label>
                            <input id="m_jabatan" name="jabatan" type="text" x-model="editItem.jabatan" required class="input-field">
                        </div>
                        <div>
                            <label for="m_peran" class="block text-xs font-medium text-[#0F172A] mb-1">Peran Kegiatan</label>
                            <input id="m_peran" name="peran_kegiatan" type="text" x-model="editItem.peran_kegiatan" class="input-field">
                        </div>
                    </div>

                    <div>
                        <label for="m_instansi" class="block text-xs font-medium text-[#0F172A] mb-1">Unit Kerja / Instansi</label>
                        <input id="m_instansi" name="unit_kerja_instansi" type="text" x-model="editItem.unit_kerja_instansi" required class="input-field">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="m_hp" class="block text-xs font-medium text-[#0F172A] mb-1">No. HP</label>
                            <input id="m_hp" name="no_hp" type="text" x-model="editItem.no_hp" class="input-field font-code">
                        </div>
                        <div>
                            <label for="m_status" class="block text-xs font-medium text-[#0F172A] mb-1">Status Verifikasi</label>
                            <select id="m_status" name="status_verifikasi" x-model="editItem.status_verifikasi" class="input-field">
                                <option value="disetujui">Disetujui (Masuk PDF)</option>
                                <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                                <option value="ditolak">Ditolak (Tidak Dicetak)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="m_catatan" class="block text-xs font-medium text-[#0F172A] mb-1">Catatan Verifikasi</label>
                        <input id="m_catatan" name="catatan_verifikasi" type="text" x-model="editItem.catatan_verifikasi" class="input-field">
                    </div>

                    <div class="pt-3 border-t border-[#E2E8F0] flex justify-end gap-2">
                        <button type="button" @click="editItem = null" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</div>
@endsection
