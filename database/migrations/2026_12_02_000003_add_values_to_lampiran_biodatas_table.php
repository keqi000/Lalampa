<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lampiran_biodatas', function (Blueprint $table) {
            $table->json('values')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lampiran_biodatas', function (Blueprint $table) {
            $table->dropColumn('values');
        });
    }
};
