<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_monevs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->string('kode_lampiran', 50);
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->json('indikator');
            $table->longText('analisis');
            $table->text('kendala')->nullable();
            $table->text('rekomendasi');
            $table->timestamps();

            $table->index('laporan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_monevs');
    }
};
