<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardActivityPaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_has_a_password_visibility_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Tampilkan')
            ->assertSee('aria-controls="password"', false)
            ->assertSee('showPassword ? \'text\' : \'password\'', false);
    }

    public function test_user_dashboard_paginates_activity_without_exposing_other_users_logs(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $otherUser = User::where('role', 'spi')->firstOrFail();

        $this->createLogs($pembuat, 'pembuat-activity', 9);
        $this->createLogs($otherUser, 'other-user-secret', 1);

        $this->actingAs($pembuat)
            ->get(route('dashboard', ['per_page' => 5, 'activity_page' => 2]))
            ->assertOk()
            ->assertSee('pembuat-activity-0')
            ->assertDontSee('other-user-secret-0');
    }

    public function test_admin_dashboard_audit_activity_is_paginated(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->createLogs($admin, 'admin-dashboard-activity', 13);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['per_page' => 5, 'audit_page' => 2]))
            ->assertOk()
            ->assertSee('admin-dashboard-activity-7')
            ->assertDontSee('admin-dashboard-activity-12');
    }

    public function test_pagination_shows_five_pages_starting_with_the_current_page_and_short_range_summary(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $this->createLogs($pembuat, 'pagination-window-activity', 62);

        $this->actingAs($pembuat)
            ->get(route('dashboard', ['per_page' => 10, 'activity_page' => 3]))
            ->assertOk()
            ->assertSee('21-30 of 62')
            ->assertSee('>3</span>', false)
            ->assertSee('>7</a>', false)
            ->assertDontSee('>2</a>', false)
            ->assertDontSee('>8</a>', false)
            ->assertDontSee('Showing 21 to 30 of 62 results');
    }

    public function test_admin_audit_log_page_is_paginated(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->createLogs($admin, 'admin-audit-log', 31);

        $this->actingAs($admin)
            ->get(route('admin.audit-log.index', ['per_page' => 5, 'page' => 2]))
            ->assertOk()
            ->assertSee('admin-audit-log-25</td>', false)
            ->assertDontSee('admin-audit-log-30</td>', false)
            ->assertSee('value="5" selected', false);
    }

    public function test_admin_can_filter_audit_log_by_action(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        foreach (['login.success', 'arsip.download'] as $action) {
            for ($i = 0; $i < 2; $i++) {
                AuditLog::create([
                    'user_id' => $admin->id,
                    'action' => $action,
                    'keterangan' => "{$action}-{$i}",
                    'created_at' => now()->addSeconds($i),
                ]);
            }
        }

        $this->actingAs($admin)
            ->get(route('admin.audit-log.index', ['action' => 'login.success']))
            ->assertOk()
            ->assertSee('login.success-0')
            ->assertDontSee('arsip.download-0');
    }

    public function test_sidebar_shows_counts_for_reports_and_guides_still_in_process(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $kategori = Kategori::where('kode', 'LAP')->firstOrFail();

        Laporan::create([
            'kode_laporan' => 'BPMP/LAP/2026/12/901',
            'judul' => 'Laporan yang Masih Diproses',
            'jenis_laporan' => 'Laporan Kegiatan',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'pendahuluan' => 'Pendahuluan',
            'tujuan' => 'Tujuan',
            'pelaksanaan' => 'Pelaksanaan',
            'hasil' => 'Hasil',
            'kesimpulan' => 'Kesimpulan',
            'tanggal_laporan' => '2026-12-03',
            'tahun' => 2026,
            'bulan' => 12,
            'status' => 'draft',
        ]);
        Laporan::create([
            'kode_laporan' => 'BPMP/LAP/2026/12/902',
            'judul' => 'Laporan yang Sudah Ditolak',
            'jenis_laporan' => 'Laporan Kegiatan',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'pendahuluan' => 'Pendahuluan',
            'tujuan' => 'Tujuan',
            'pelaksanaan' => 'Pelaksanaan',
            'hasil' => 'Hasil',
            'kesimpulan' => 'Kesimpulan',
            'tanggal_laporan' => '2026-12-03',
            'tahun' => 2026,
            'bulan' => 12,
            'status' => 'ditolak',
        ]);
        Panduan::create([
            'kode_panduan' => 'BPMP/PND/2026/12/901',
            'judul_kegiatan' => 'Panduan yang Menunggu Verifikasi',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-04',
            'file_path' => 'panduan/901.pdf',
            'file_name_original' => 'panduan.pdf',
            'file_name_sistem' => 'panduan_901.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => 'menunggu_kasubag',
        ]);
        Panduan::create([
            'kode_panduan' => 'BPMP/PND/2026/12/902',
            'judul_kegiatan' => 'Panduan yang Sudah Disetujui',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-04',
            'file_path' => 'panduan/902.pdf',
            'file_name_original' => 'panduan.pdf',
            'file_name_sistem' => 'panduan_902.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => 'disetujui',
        ]);

        $response = $this->actingAs($pembuat)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertMatchesRegularExpression('/data-sidebar-count="laporan"\s+data-count="1"/', $response->getContent());
        $this->assertMatchesRegularExpression('/data-sidebar-count="panduan"\s+data-count="1"/', $response->getContent());
    }

    private function createLogs(User $user, string $prefix, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => "{$prefix}-{$i}",
                'keterangan' => "{$prefix}-{$i}",
                'created_at' => now()->addSeconds($i),
            ]);
        }
    }
}
