<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_dokumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporans')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->enum('jenis_dokumen', ['spd', 'spt', 'undangan', 'daftar_hadir', 'dokumentasi', 'lainnya']);
            $table->string('judul_dokumen', 255);
            $table->text('keterangan')->nullable();
            $table->string('file_path', 255);
            $table->string('file_name_original', 255);
            $table->string('file_name_sistem', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->integer('urutan')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['laporan_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_dokumens');
    }
};
