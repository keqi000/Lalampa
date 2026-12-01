<?php

namespace Tests\Feature\Laporan;

use App\Models\Arsip;
use App\Models\InstrumenReview;
use App\Models\Kategori;
use App\Models\LampiranBiodata;
use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('panduan');
        Storage::fake('lampiran_dokumen');
        Storage::fake('laporan_resmi');
        Storage::fake('arsip');
    }

    public function test_full_4_stage_laporan_lifecycle_with_external_biodata_and_spi_checklist(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $spi = User::where('role', 'spi')->firstOrFail();
        $kasubag = User::where('role', 'kasubag')->firstOrFail();
        $kepala = User::where('role', 'kepala_bpmp')->firstOrFail();
        $kategori = Kategori::where('kode', 'LAP')->firstOrFail();

        // 1. Approved Panduan Pra-Kegiatan.
        $panduan = Panduan::create([
            'kode_panduan' => 'BPMP/PND/2026/12/001',
            'judul_kegiatan' => 'Rapat Koordinasi Mutu Pendidikan',
            'kategori_id' => $kategori->id,
            'pembuat_id' => $pembuat->id,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'file_path' => '2026/12/sample.pdf',
            'file_name_original' => 'sample.pdf',
            'file_name_sistem' => 'BPMP_PND_RapatKoordinasi_2026-12_001.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'status' => 'disetujui',
            'verified_by' => $kasubag->id,
            'verified_at' => now(),
        ]);

        // 2. Pembuat creates standardized laporan linked to approved panduan.
        $this->actingAs($pembuat)->post(route('laporan.store'), [
            'panduan_id' => $panduan->id,
            'judul' => 'Laporan Rapat Koordinasi Mutu Pendidikan',
            'jenis_laporan' => 'Laporan Rapat Koordinasi',
            'kategori_id' => $kategori->id,
            'tanggal_laporan' => '2026-12-03',
            'dasar_hukum' => 'Surat Tugas Nomor 01/BPMP/2026',
            'pendahuluan' => 'Kegiatan koordinasi dilaksanakan bersama dinas pendidikan.',
            'tujuan' => 'Menyelaraskan target penjaminan mutu pendidikan daerah.',
            'pelaksanaan' => 'Kegiatan dilaksanakan selama dua hari di aula utama BPMP.',
            'hasil' => 'Tersusun rencana pendampingan untuk 40 satuan pendidikan.',
            'kesimpulan' => 'Seluruh target koordinasi tercapai sesuai jadwal.',
            'saran' => 'Perlu monitoring berkala setiap triwulan.',
            'after_save' => 'draft',
        ])->assertRedirect();

        $laporan = Laporan::firstOrFail();
        $this->assertSame($panduan->id, $laporan->panduan_id);
        $this->assertNotEmpty($laporan->biodata_token);

        // 3. Pembuat uploads supporting document (SPD) and activates external biodata link.
        $spdFile = UploadedFile::fake()->create('spd-tim.pdf', 80, 'application/pdf');
        $this->actingAs($pembuat)->post(route('laporan.lampiran.dokumen.store', $laporan), [
            'jenis_dokumen' => 'spd',
            'judul_dokumen' => 'SPD Tim Koordinasi',
            'file' => $spdFile,
        ])->assertRedirect();
        $this->assertDatabaseCount('lampiran_dokumens', 1);

        // Link closed initially -> external access blocked with 403.
        $this->get(route('eksternal.biodata.form', ['token' => $laporan->biodata_token]))
            ->assertStatus(403);

        // Enable external biodata link.
        $this->actingAs($pembuat)->put(route('laporan.lampiran.biodata.link', $laporan), [
            'biodata_link_active' => '1',
        ])->assertRedirect();

        // External participant submits biodata without logging in.
        $this->app['auth']->logout();
        $this->get(route('eksternal.biodata.form', ['token' => $laporan->biodata_token]))
            ->assertOk()
            ->assertSee($laporan->judul);

        $this->post(route('eksternal.biodata.submit', ['token' => $laporan->biodata_token]), [
            'nama_lengkap' => 'Peserta Eksternal Uji',
            'nip_nik' => '198801012015011001',
            'jabatan' => 'Pengawas Sekolah',
            'unit_kerja_instansi' => 'Dinas Pendidikan Provinsi',
            'peran_kegiatan' => 'Peserta',
        ])->assertOk()->assertSee('Biodata Anda Telah Diterima');

        $biodata = LampiranBiodata::firstOrFail();
        $this->assertSame('menunggu_verifikasi', $biodata->status_verifikasi);

        // Submitting laporan while biodata pending must be blocked.
        $this->actingAs($pembuat)
            ->post(route('laporan.submit', $laporan))
            ->assertSessionHasErrors('biodata');

        // Pembuat approves biodata and submits laporan to SPI.
        $this->actingAs($pembuat)->post(route('laporan.lampiran.biodata.approve-all', $laporan))
            ->assertRedirect();
        $this->assertSame('disetujui', $biodata->fresh()->status_verifikasi);

        $this->actingAs($pembuat)->post(route('laporan.submit', $laporan))
            ->assertRedirect(route('laporan.show', $laporan));
        $this->assertSame('menunggu_spi', $laporan->fresh()->status);

        // 4. SPI cannot approve when a mandatory instrument is incomplete.
        $instrumens = InstrumenReview::activeOrdered()->get();
        $incompleteChecklist = [];
        foreach ($instrumens as $ins) {
            $incompleteChecklist[$ins->id] = [
                'is_lengkap' => $ins->kode === 'INS-01' ? '0' : '1',
                'catatan_item' => $ins->kode === 'INS-01' ? 'Tanggal perlu diperjelas' : '',
            ];
        }

        $this->actingAs($spi)->post(route('persetujuan.process', $laporan), [
            'aksi' => 'setuju',
            'checklist' => $incompleteChecklist,
        ])->assertSessionHasErrors('aksi');

        // SPI marks all instruments complete and approves to Kasubag.
        $completeChecklist = [];
        foreach ($instrumens as $ins) {
            $completeChecklist[$ins->id] = ['is_lengkap' => '1', 'catatan_item' => ''];
        }

        $this->actingAs($spi)->post(route('persetujuan.process', $laporan), [
            'aksi' => 'setuju',
            'catatan' => 'Seluruh instrumen kelengkapan telah terpenuhi.',
            'checklist' => $completeChecklist,
        ])->assertRedirect(route('persetujuan.index'));

        $this->assertSame('menunggu_kasubag', $laporan->fresh()->status);

        // 5. Kasubag approves to Kepala BPMP.
        $this->actingAs($kasubag)->post(route('persetujuan.process', $laporan), [
            'aksi' => 'setuju',
            'catatan' => 'Diteruskan ke Kepala BPMP untuk pengesahan.',
        ])->assertRedirect(route('persetujuan.index'));

        $this->assertSame('menunggu_kepala', $laporan->fresh()->status);

        // 6. Kepala BPMP approves final -> PDF generated & auto-archived in arsips.
        $this->actingAs($kepala)->post(route('persetujuan.process', $laporan), [
            'aksi' => 'setuju',
            'catatan' => 'Disahkan resmi.',
        ])->assertRedirect(route('persetujuan.index'));

        $laporan->refresh();
        $this->assertSame('disetujui', $laporan->status);
        $this->assertNotNull($laporan->approved_at);
        $this->assertNotNull($laporan->generated_pdf_path);
        Storage::disk('laporan_resmi')->assertExists($laporan->generated_pdf_path);

        $arsip = Arsip::where('laporan_id', $laporan->id)->first();
        $this->assertNotNull($arsip);
        Storage::disk('arsip')->assertExists($arsip->file_path);

        // PDF preview works and returns PDF content type.
        $this->actingAs($pembuat)
            ->get(route('laporan.pdf.preview', $laporan))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
