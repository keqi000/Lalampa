<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->json('lampiran_types')->nullable();
        });

        DB::table('laporans')->update([
            'lampiran_types' => json_encode(array_keys(config('bpmp.jenis_lampiran_laporan'))),
        ]);
    }

    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->dropColumn('lampiran_types');
        });
    }
};
