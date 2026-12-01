<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_biodatas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->string('nama_lengkap', 150);
            $table->string('nip_nik', 50)->nullable();
            $table->string('jabatan', 150);
            $table->string('pangkat_golongan', 100)->nullable();
            $table->string('unit_kerja_instansi', 200);
            $table->string('no_hp', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('alamat_instansi')->nullable();
            $table->string('peran_kegiatan', 100)->nullable();
            $table->enum('status_verifikasi', ['menunggu_verifikasi', 'disetujui', 'ditolak'])->default('menunggu_verifikasi');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('submitted_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['laporan_id', 'status_verifikasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_biodatas');
    }
};
