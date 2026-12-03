<?php

namespace Tests\Feature\Arsip;

use App\Models\Arsip;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArsipFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('arsip');
    }

    public function test_user_can_upload_search_and_download_private_arsip(): void
    {
        $user = User::where('role', 'pembuat')->firstOrFail();
        $kategori = Kategori::where('kode', 'ARK')->firstOrFail();

        $file = UploadedFile::fake()->create('surat-edaran.pdf', 120, 'application/pdf');

        $response = $this->actingAs($user)->post(route('arsip.store'), [
            'judul' => 'Surat Edaran Evaluasi Mutu',
            'deskripsi' => 'Edaran resmi pelaksanaan evaluasi semester genap.',
            'kategori_id' => $kategori->id,
            'tahun' => 2026,
            'bulan' => 12,
            'file' => $file,
        ]);

        $arsip = Arsip::firstOrFail();
        $response->assertRedirect(route('arsip.show', $arsip));
        $this->assertSame('BPMP/ARK/2026/12/001', $arsip->kode_berkas);
        $this->assertStringStartsWith('BPMP_ARK_SuratEdaranEvaluasiMutu_2026-12_001', $arsip->file_name_sistem);
        Storage::disk('arsip')->assertExists($arsip->file_path);

        $laporan = Laporan::create([
            'kode_laporan' => 'BPMP/LAP/2026/12/001',
            'judul' => 'Laporan Evaluasi Mutu',
            'jenis_laporan' => 'Laporan Kegiatan',
            'kategori_id' => Kategori::where('kode', 'LAP')->firstOrFail()->id,
            'pembuat_id' => $user->id,
            'pendahuluan' => 'Pendahuluan laporan.',
            'tujuan' => 'Tujuan laporan.',
            'pelaksanaan' => 'Pelaksanaan laporan.',
            'hasil' => 'Hasil laporan.',
            'kesimpulan' => 'Kesimpulan laporan.',
            'tanggal_laporan' => '2026-12-03',
            'tahun' => 2026,
            'bulan' => 12,
            'status' => 'disetujui',
        ]);
        $reportArchive = Arsip::create([
            'kode_berkas' => 'BPMP/LAP/2026/12/001',
            'judul' => 'Laporan Evaluasi Mutu',
            'kategori_id' => $laporan->kategori_id,
            'user_id' => $user->id,
            'laporan_id' => $laporan->id,
            'file_path' => '2026/12/laporan.pdf',
            'file_name_original' => 'laporan.pdf',
            'file_name_sistem' => 'BPMP_LAP_EvaluasiMutu_2026-12_001.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 2048,
            'tahun' => 2026,
            'bulan' => 12,
        ]);

        $this->actingAs($user)
            ->get(route('arsip.index', ['q' => 'Evaluasi Mutu']))
            ->assertOk()
            ->assertSee('Arsip Laporan BPMP')
            ->assertSee('data-ajax-filter="arsips"', false)
            ->assertSee('data-filter-reset="arsips"', false)
            ->assertSee($reportArchive->kode_berkas)
            ->assertDontSee('Surat Edaran Evaluasi Mutu');

        $this->actingAs($user)
            ->get(route('arsip.download', $arsip))
            ->assertOk();

        $this->assertSame(1, $arsip->fresh()->download_count);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'arsip.download',
            'subject_id' => $arsip->id,
        ]);
    }
}
