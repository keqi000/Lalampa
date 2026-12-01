<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panduans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_panduan', 50)->unique();
            $table->string('judul_kegiatan', 255);
            $table->foreignId('kategori_id')->constrained('kategoris')->restrictOnDelete();
            $table->foreignId('pembuat_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('deskripsi')->nullable();
            $table->string('file_path', 255);
            $table->string('file_name_original', 255);
            $table->string('file_name_sistem', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->enum('status', ['menunggu_kasubag', 'disetujui', 'revisi', 'ditolak'])->default('menunggu_kasubag');
            $table->text('catatan_kasubag')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['pembuat_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panduans');
    }
};
