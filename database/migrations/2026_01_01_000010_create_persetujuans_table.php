<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->unsignedTinyInteger('tahap');
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->enum('aksi', ['setuju', 'tolak', 'revisi']);
            $table->text('catatan')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['laporan_id', 'tahap']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuans');
    }
};
