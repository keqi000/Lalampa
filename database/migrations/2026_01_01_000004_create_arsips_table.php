<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arsips', function (Blueprint $table) {
            $table->id();
            $table->string('kode_berkas', 50)->unique();
            $table->string('judul', 255);
            $table->text('deskripsi')->nullable();
            $table->foreignId('kategori_id')->constrained('kategoris')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('laporan_id')->nullable()->constrained('laporans')->nullOnDelete();
            $table->string('file_path', 255);
            $table->string('file_name_original', 255);
            $table->string('file_name_sistem', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kategori_id', 'tahun', 'bulan']);
            $table->index(['tahun', 'bulan']);
        });

        // MariaDB/MySQL full-text index enables fast keyword lookup across archive metadata.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE arsips ADD FULLTEXT INDEX arsips_search_fulltext (judul, deskripsi, file_name_sistem)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('arsips');
    }
};
