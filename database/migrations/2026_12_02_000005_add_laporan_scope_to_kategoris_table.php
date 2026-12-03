<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->boolean('untuk_laporan')->default(false)->after('urutan');
        });

        $categoryIds = DB::table('kategoris')
            ->where(function ($query) {
                $query->whereIn('kode', ['LAP', 'MONEV', 'RPT'])
                    ->orWhere('kode', 'like', 'LAP-%')
                    ->orWhere('kode', 'like', 'MNV-%')
                    ->orWhere('kode', 'like', 'RPT-%');
            })
            ->pluck('id')
            ->merge(DB::table('laporans')->whereNotNull('kategori_id')->pluck('kategori_id'))
            ->unique()
            ->values();

        $parentIds = DB::table('kategoris')->pluck('parent_id', 'id');
        $reportCategoryIds = $categoryIds->all();
        $knownIds = array_fill_keys($reportCategoryIds, true);

        for ($index = 0; $index < count($reportCategoryIds); $index++) {
            $categoryId = $reportCategoryIds[$index];
            $parentId = $parentIds->get($categoryId);
            while ($parentId !== null && ! isset($knownIds[$parentId])) {
                $knownIds[$parentId] = true;
                $reportCategoryIds[] = $parentId;
                $parentId = $parentIds->get($parentId);
            }
        }

        if ($reportCategoryIds !== []) {
            DB::table('kategoris')->whereIn('id', $reportCategoryIds)->update(['untuk_laporan' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('kategoris', function (Blueprint $table) {
            $table->dropColumn('untuk_laporan');
        });
    }
};
