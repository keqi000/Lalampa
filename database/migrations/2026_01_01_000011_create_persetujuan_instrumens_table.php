<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan_instrumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('persetujuan_id')->constrained('persetujuans')->cascadeOnDelete();
            $table->foreignId('instrumen_review_id')->constrained('instrumen_reviews')->restrictOnDelete();
            $table->boolean('is_lengkap');
            $table->string('catatan_item', 255)->nullable();
            $table->timestamps();

            $table->unique(['persetujuan_id', 'instrumen_review_id'], 'persetujuan_instrumen_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan_instrumens');
    }
};
