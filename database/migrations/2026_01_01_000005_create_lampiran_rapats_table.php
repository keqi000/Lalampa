<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_rapats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->enum('jenis', ['rutin', 'tidak_rutin']);
            $table->string('kode_lampiran', 50);
            $table->date('tanggal');
            $table->string('waktu', 50)->nullable();
            $table->string('tempat', 150);
            $table->string('pimpinan_rapat', 150);
            $table->text('agenda');
            $table->json('peserta');
            $table->longText('notulen');
            $table->text('kesimpulan');
            $table->text('tindak_lanjut')->nullable();
            $table->timestamps();

            $table->index(['laporan_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_rapats');
    }
};
