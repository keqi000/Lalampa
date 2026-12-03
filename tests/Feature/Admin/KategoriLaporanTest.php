<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_category_manager_only_shows_report_categories(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertSee('Kategori Laporan')
            ->assertSee('Laporan Kegiatan')
            ->assertDontSee('Arsip Umum &amp; Persuratan')
            ->assertDontSee('Panduan Kegiatan');
    }

    public function test_admin_can_create_a_report_category_under_another_report_category(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $parent = Kategori::where('kode', 'MONEV')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.kategori.store'), [
                'nama' => 'Evaluasi Program',
                'kode' => 'EVP',
                'parent_id' => $parent->id,
                'urutan' => 8,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('kategoris', [
            'nama' => 'Evaluasi Program',
            'kode' => 'EVP',
            'parent_id' => $parent->id,
            'untuk_laporan' => true,
        ]);
    }

    public function test_report_creation_rejects_non_report_categories(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $archiveCategory = Kategori::where('kode', 'ARK')->firstOrFail();

        $this->actingAs($pembuat)
            ->post(route('laporan.store'), [
                'judul' => 'Laporan Uji Kategori',
                'jenis_laporan' => 'Laporan Rapat',
                'kategori_id' => $archiveCategory->id,
                'tanggal_laporan' => '2026-12-03',
                'pendahuluan' => 'Pendahuluan',
                'tujuan' => 'Tujuan',
                'pelaksanaan' => 'Pelaksanaan',
                'hasil' => 'Hasil',
                'kesimpulan' => 'Kesimpulan',
                'after_save' => 'draft',
            ])
            ->assertSessionHasErrors('kategori_id');
    }

    public function test_application_uses_wita_for_timestamps(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
        $this->assertSame('Asia/Makassar', now()->timezoneName);

        $auditLog = AuditLog::record('test.timezone', null, 'Memastikan zona waktu audit.');

        $this->assertSame('Asia/Makassar', $auditLog->fresh()->created_at->timezoneName);
    }
}
