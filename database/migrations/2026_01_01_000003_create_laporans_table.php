<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_laporan', 50)->unique();
            $table->foreignId('panduan_id')->nullable()->constrained('panduans')->nullOnDelete();
            $table->string('judul', 255);
            $table->string('jenis_laporan', 100);
            $table->foreignId('kategori_id')->constrained('kategoris')->restrictOnDelete();
            $table->foreignId('pembuat_id')->constrained('users')->restrictOnDelete();

            $table->text('dasar_hukum')->nullable();
            $table->longText('pendahuluan');
            $table->longText('tujuan');
            $table->longText('pelaksanaan');
            $table->longText('hasil');
            $table->longText('kesimpulan');
            $table->longText('saran')->nullable();

            $table->string('biodata_token', 64)->nullable()->unique();
            $table->boolean('biodata_link_active')->default(false);
            $table->timestamp('biodata_link_expires_at')->nullable();

            $table->date('tanggal_laporan');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->enum('status', [
                'draft',
                'menunggu_spi',
                'menunggu_kasubag',
                'menunggu_kepala',
                'disetujui',
                'ditolak',
                'revisi',
            ])->default('draft');
            $table->unsignedTinyInteger('tahap_saat_ini')->default(1);
            $table->string('generated_pdf_path', 255)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'tahun', 'bulan']);
            $table->index(['pembuat_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporans');
    }
};
