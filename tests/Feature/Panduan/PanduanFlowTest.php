<?php

namespace Tests\Feature\Panduan;

use App\Models\Kategori;
use App\Models\Panduan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PanduanFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('panduan');
    }

    public function test_pembuat_uploads_panduan_and_kasubag_verifies_it(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $kasubag = User::where('role', 'kasubag')->firstOrFail();
        $kategori = Kategori::where('kode', 'PND')->firstOrFail();

        $file = UploadedFile::fake()->create('panduan-bimtek.pdf', 200, 'application/pdf');

        $this->actingAs($pembuat)->post(route('panduan.store'), [
            'judul_kegiatan' => 'Bimtek Penjaminan Mutu 2026',
            'kategori_id' => $kategori->id,
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-07',
            'deskripsi' => 'Panduan teknis pelaksanaan kegiatan.',
            'file' => $file,
        ])->assertRedirect();

        $panduan = Panduan::firstOrFail();
        $this->assertSame('menunggu_kasubag', $panduan->status);
        Storage::disk('panduan')->assertExists($panduan->file_path);

        // Non-kasubag cannot access verification endpoint.
        $this->actingAs($pembuat)
            ->post(route('panduan.verifikasi.process', $panduan), ['aksi' => 'setuju'])
            ->assertForbidden();

        // Revision without note must fail validation.
        $this->actingAs($kasubag)
            ->post(route('panduan.verifikasi.process', $panduan), ['aksi' => 'revisi'])
            ->assertSessionHasErrors('catatan_kasubag');

        // Kasubag approves panduan.
        $this->actingAs($kasubag)
            ->post(route('panduan.verifikasi.process', $panduan), [
                'aksi' => 'setuju',
                'catatan_kasubag' => 'Sudah sesuai jadwal dan sasaran.',
            ])->assertRedirect(route('panduan.verifikasi.index'));

        $panduan->refresh();
        $this->assertSame('disetujui', $panduan->status);
        $this->assertSame($kasubag->id, $panduan->verified_by);
    }
}
