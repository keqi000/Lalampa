<?php

namespace Tests\Feature\Ui;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllPagesRenderAndContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_guest_internal_and_admin_pages_render_valid_accessible_html(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $spi = User::where('role', 'spi')->firstOrFail();
        $kasubag = User::where('role', 'kasubag')->firstOrFail();
        $kepala = User::where('role', 'kepala_bpmp')->firstOrFail();
        $kategori = Kategori::firstOrFail();

        $panduan = Panduan::create([
            'kode_panduan' => 'BPMP/PND/2026/12/099',
            'judul_kegiatan' => 'Kegiatan Uji Rendering Antarmuka',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'file_path' => '2026/12/dummy.pdf',
            'file_name_original' => 'dummy.pdf',
            'file_name_sistem' => 'BPMP_PND_Uji_2026-12_099.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => 'disetujui',
            'verified_by' => $kasubag->id,
            'verified_at' => now(),
        ]);

        $laporan = Laporan::create([
            'kode_laporan' => 'BPMP/LAP/2026/12/099',
            'panduan_id' => $panduan->id,
            'judul' => 'Laporan Uji Rendering Antarmuka',
            'jenis_laporan' => 'Laporan Kegiatan',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'pendahuluan' => 'Pendahuluan uji.',
            'tujuan' => 'Tujuan uji.',
            'pelaksanaan' => 'Pelaksanaan uji.',
            'hasil' => 'Hasil uji.',
            'kesimpulan' => 'Kesimpulan uji.',
            'biodata_token' => str_repeat('a', 64),
            'biodata_link_active' => true,
            'tanggal_laporan' => '2026-12-02',
            'tahun' => 2026,
            'bulan' => 12,
            'status' => 'draft',
            'tahap_saat_ini' => 1,
        ]);

        // Guest & External routes.
        foreach (['/login', '/forgot-password', '/isi-biodata/' . $laporan->biodata_token] as $url) {
            $this->assertCleanHtml($this->get($url)->assertOk()->getContent(), $url);
        }

        // Pembuat routes (draft editable).
        $pembuatUrls = [
            '/dashboard',
            '/arsip',
            '/arsip/create',
            '/panduan',
            '/panduan/create',
            '/panduan/' . $panduan->id,
            '/laporan',
            '/laporan/create',
            '/laporan/' . $laporan->id,
            '/laporan/' . $laporan->id . '/edit',
            '/laporan/' . $laporan->id . '/lampiran/rapat-rutin',
            '/laporan/' . $laporan->id . '/lampiran/rapat-tidak-rutin',
            '/laporan/' . $laporan->id . '/lampiran/monev',
            '/laporan/' . $laporan->id . '/lampiran/biodata',
            '/laporan/' . $laporan->id . '/lampiran/dokumen',
            '/notifikasi',
            '/profil',
        ];
        foreach ($pembuatUrls as $url) {
            $this->assertCleanHtml($this->actingAs($pembuat)->get($url)->assertOk()->getContent(), $url);
        }

        // Move laporan to SPI stage to check reviewer pages.
        $laporan->update(['status' => 'menunggu_spi', 'submitted_at' => now()]);
        foreach ([$spi, $kasubag, $kepala] as $reviewer) {
            $this->assertCleanHtml($this->actingAs($reviewer)->get('/dashboard')->assertOk()->getContent(), "/dashboard ({$reviewer->role})");
            $this->assertCleanHtml($this->actingAs($reviewer)->get('/persetujuan')->assertOk()->getContent(), "/persetujuan ({$reviewer->role})");
            $this->assertCleanHtml($this->actingAs($reviewer)->get('/persetujuan/' . $laporan->id)->assertOk()->getContent(), "/persetujuan/show ({$reviewer->role})");
        }
        $this->assertCleanHtml($this->actingAs($kasubag)->get('/panduan/verifikasi')->assertOk()->getContent(), '/panduan/verifikasi');

        // Admin panel routes.
        $adminUrls = [
            '/admin',
            '/admin/users',
            '/admin/users/create',
            '/admin/users/' . $pembuat->id . '/edit',
            '/admin/kategori',
            '/admin/instrumen',
            '/admin/arsip',
            '/admin/laporan',
            '/admin/konfigurasi',
            '/admin/audit-log',
        ];
        foreach ($adminUrls as $url) {
            $this->assertCleanHtml($this->actingAs($admin)->get($url)->assertOk()->getContent(), $url);
        }
    }

    private function assertCleanHtml(string $html, string $label): void
    {
        $this->assertStringContainsString('<html lang="id">', $html, "Missing lang on {$label}");
        $this->assertStringContainsString('<main id="main-content"', $html, "Missing main landmark on {$label}");
        $this->assertStringContainsString('<h1', $html, "Missing h1 on {$label}");
        $this->assertSame(1, substr_count($html, '<h1'), "Expected exactly one h1 on {$label}");
        $this->assertStringNotContainsString('user-scalable=no', $html, "Zoom blocked on {$label}");
        $this->assertStringNotContainsString('maximum-scale=1', $html, "Zoom blocked on {$label}");
        $this->assertStringNotContainsString('—', $html, "Em dash found in rendered HTML on {$label}");
    }
}
