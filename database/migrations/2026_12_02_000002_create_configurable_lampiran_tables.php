<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('label', 150);
            $table->json('fields');
            $table->boolean('is_active')->default(true);
            $table->boolean('external')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lampiran_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->foreignId('lampiran_type_id')->constrained('lampiran_types')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('values');
            $table->timestamps();
            $table->index(['laporan_id', 'lampiran_type_id']);
        });

        $definitions = $this->builtInDefinitions();
        foreach (array_values($definitions) as $index => $definition) {
            DB::table('lampiran_types')->insert([
                'slug' => $definition['slug'],
                'label' => $definition['label'],
                'fields' => json_encode($definition['fields']),
                'is_active' => true,
                'external' => $definition['external'],
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_entries');
        Schema::dropIfExists('lampiran_types');
    }

    private function builtInDefinitions(): array
    {
        $rapatFields = [
            ['key' => 'tanggal', 'label' => 'Tanggal Rapat', 'type' => 'date', 'required' => true],
            ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'text', 'required' => false],
            ['key' => 'tempat', 'label' => 'Tempat', 'type' => 'text', 'required' => true],
            ['key' => 'pimpinan_rapat', 'label' => 'Pimpinan Rapat', 'type' => 'text', 'required' => true],
            ['key' => 'agenda', 'label' => 'Agenda Rapat', 'type' => 'textarea', 'required' => true],
            ['key' => 'peserta', 'label' => 'Daftar Peserta Inti', 'type' => 'repeater', 'required' => true, 'fields' => [
                ['key' => 'nama', 'label' => 'Nama Peserta', 'type' => 'text', 'required' => true],
                ['key' => 'jabatan', 'label' => 'Jabatan', 'type' => 'text', 'required' => false],
                ['key' => 'unit', 'label' => 'Unit Kerja', 'type' => 'text', 'required' => false],
            ]],
            ['key' => 'notulen', 'label' => 'Ringkasan Notulen', 'type' => 'textarea', 'required' => true],
            ['key' => 'kesimpulan', 'label' => 'Kesimpulan', 'type' => 'textarea', 'required' => true],
            ['key' => 'tindak_lanjut', 'label' => 'Tindak Lanjut', 'type' => 'textarea', 'required' => false],
        ];
        $monevFields = [
            ['key' => 'periode_mulai', 'label' => 'Periode Mulai', 'type' => 'date', 'required' => true],
            ['key' => 'periode_selesai', 'label' => 'Periode Selesai', 'type' => 'date', 'required' => true],
            ['key' => 'indikator', 'label' => 'Indikator Kinerja', 'type' => 'repeater', 'required' => true, 'fields' => [
                ['key' => 'indikator', 'label' => 'Indikator', 'type' => 'text', 'required' => true],
                ['key' => 'target', 'label' => 'Target', 'type' => 'text', 'required' => true],
                ['key' => 'realisasi', 'label' => 'Realisasi', 'type' => 'text', 'required' => true],
                ['key' => 'persentase', 'label' => 'Persentase', 'type' => 'text', 'required' => false],
                ['key' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'options' => [
                    'Tercapai' => 'Tercapai',
                    'Sebagian' => 'Sebagian',
                    'Belum Tercapai' => 'Belum Tercapai',
                ]],
            ]],
            ['key' => 'analisis', 'label' => 'Analisis Capaian', 'type' => 'textarea', 'required' => true],
            ['key' => 'kendala', 'label' => 'Kendala Pelaksanaan', 'type' => 'textarea', 'required' => false],
            ['key' => 'rekomendasi', 'label' => 'Rekomendasi Perbaikan', 'type' => 'textarea', 'required' => true],
        ];
        $biodataFields = [
            ['key' => 'nama_lengkap', 'label' => 'Nama Lengkap beserta Gelar', 'type' => 'text', 'required' => true],
            ['key' => 'nip_nik', 'label' => 'NIP / NIK', 'type' => 'text', 'required' => false],
            ['key' => 'jabatan', 'label' => 'Jabatan', 'type' => 'text', 'required' => true],
            ['key' => 'pangkat_golongan', 'label' => 'Pangkat / Golongan', 'type' => 'text', 'required' => false],
            ['key' => 'unit_kerja_instansi', 'label' => 'Unit Kerja / Instansi Asal', 'type' => 'text', 'required' => true],
            ['key' => 'no_hp', 'label' => 'Nomor HP / WhatsApp', 'type' => 'text', 'required' => false],
            ['key' => 'email', 'label' => 'Alamat Email', 'type' => 'email', 'required' => false],
            ['key' => 'alamat_instansi', 'label' => 'Alamat Instansi', 'type' => 'textarea', 'required' => false],
            ['key' => 'peran_kegiatan', 'label' => 'Peran dalam Kegiatan', 'type' => 'select', 'required' => false, 'options' => [
                'Peserta' => 'Peserta',
                'Narasumber' => 'Narasumber',
                'Moderator' => 'Moderator',
                'Panitia' => 'Panitia',
                'Pendamping' => 'Pendamping',
            ]],
        ];
        $dokumenFields = [
            ['key' => 'jenis_dokumen', 'label' => 'Jenis Dokumen', 'type' => 'select', 'required' => true, 'options' => [
                'spd' => 'Surat Perjalanan Dinas (SPD)',
                'spt' => 'Surat Perintah Tugas (SPT)',
                'undangan' => 'Surat Undangan',
                'daftar_hadir' => 'Daftar Hadir (Hasil Scan)',
                'dokumentasi' => 'Dokumentasi Kegiatan',
                'lainnya' => 'Dokumen Pendukung Lainnya',
            ]],
            ['key' => 'judul_dokumen', 'label' => 'Judul Dokumen', 'type' => 'text', 'required' => true],
            ['key' => 'file', 'label' => 'Berkas (PDF/JPG/PNG)', 'type' => 'file', 'required' => true],
            ['key' => 'keterangan', 'label' => 'Keterangan Tambahan', 'type' => 'textarea', 'required' => false],
        ];

        return [
            ['slug' => 'rapat_rutin', 'label' => 'Lampiran Rapat Rutin', 'fields' => $rapatFields, 'external' => false],
            ['slug' => 'rapat_tidak_rutin', 'label' => 'Lampiran Rapat Tidak Rutin', 'fields' => $rapatFields, 'external' => false],
            ['slug' => 'monev', 'label' => 'Lampiran Monev', 'fields' => $monevFields, 'external' => false],
            ['slug' => 'biodata', 'label' => 'Lampiran Biodata Peserta', 'fields' => $biodataFields, 'external' => true],
            ['slug' => 'dokumen', 'label' => 'Lampiran Dokumen Upload', 'fields' => $dokumenFields, 'external' => false],
        ];
    }
};
