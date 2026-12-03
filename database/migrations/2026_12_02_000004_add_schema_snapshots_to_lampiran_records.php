<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lampiran_entries', function (Blueprint $table) {
            $table->json('field_schema')->nullable();
        });

        Schema::table('lampiran_biodatas', function (Blueprint $table) {
            $table->json('field_schema')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lampiran_biodatas', function (Blueprint $table) {
            $table->dropColumn('field_schema');
        });

        Schema::table('lampiran_entries', function (Blueprint $table) {
            $table->dropColumn('field_schema');
        });
    }
};
