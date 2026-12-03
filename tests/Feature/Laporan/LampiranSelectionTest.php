<?php

namespace Tests\Feature\Laporan;

use App\Models\Kategori;
use App\Models\LampiranType;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LampiranSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_report_creation_saves_only_selected_attachments_and_starts_at_first_selected_step(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $kategori = Kategori::where('kode', 'LAP')->firstOrFail();

        $this->actingAs($pembuat)
            ->get(route('laporan.create'))
            ->assertOk()
            ->assertSee('name="lampiran_types[]" value="rapat_rutin"', false)
            ->assertSee('name="lampiran_types[]" value="dokumen"', false);

        $response = $this->post(route('laporan.store'), $this->validLaporanData($kategori, [
            'lampiran_types' => ['monev'],
            'after_save' => 'lampiran',
        ]));

        $laporan = Laporan::firstOrFail();
        $response->assertRedirect(route('laporan.lampiran.dynamic', [$laporan, 'monev']));
        $this->assertSame(['monev'], $laporan->lampiran_types);

        $this->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Lampiran Monev')
            ->assertSee(route('laporan.lampiran.dynamic', [$laporan, 'monev']), false)
            ->assertDontSee(route('laporan.lampiran.rapat-rutin', $laporan), false)
            ->assertDontSee(route('laporan.lampiran.biodata', $laporan), false);

        $this->post(route('laporan.lampiran.dynamic.store', [$laporan, 'monev']), [
            'values' => [
                'periode_mulai' => '2026-12-01',
                'periode_selesai' => '2026-12-03',
                'indikator' => [[
                    'indikator' => 'Kehadiran',
                    'target' => '20 peserta',
                    'realisasi' => '18 peserta',
                    'persentase' => '90%',
                    'status' => 'Sebagian',
                ]],
                'analisis' => 'Capaian kegiatan.',
                'rekomendasi' => 'Lakukan tindak lanjut.',
            ],
        ])->assertRedirect();

        $type = LampiranType::where('slug', 'monev')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.lampiran-types.update', $type), [
            'label' => 'Lampiran Monev yang Diperbarui',
            'fields_json' => json_encode([
                ['key' => 'ringkasan_baru', 'label' => 'Ringkasan Baru', 'type' => 'textarea', 'required' => true],
            ]),
            'sort_order' => $type->sort_order,
            'is_active' => true,
        ])->assertRedirect();

        $laporan->refresh();
        $pdfLampiran = view('pdf.lampiran', ['laporan' => $laporan])->render();
        $this->assertStringContainsString('Lampiran Monev yang Diperbarui', $pdfLampiran);
        $this->assertStringContainsString('Analisis Capaian', $pdfLampiran);
        $this->assertStringContainsString('Kehadiran', $pdfLampiran);
        $this->assertStringNotContainsString('Berita Acara Rapat', $pdfLampiran);
        $this->assertStringNotContainsString('Daftar Biodata Peserta', $pdfLampiran);
    }

    public function test_admin_can_create_a_configurable_attachment_type_for_report_creators(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $fields = [
            ['key' => 'nama_lokasi', 'label' => 'Nama Lokasi', 'type' => 'text', 'required' => true],
            ['key' => 'jumlah_peserta', 'label' => 'Jumlah Peserta', 'type' => 'number', 'required' => false],
        ];

        $this->actingAs($admin)
            ->get(route('admin.lampiran-types.index'))
            ->assertOk()
            ->assertSee('Pengaturan Jenis Lampiran')
            ->assertSee('Tambah Isian')
            ->assertSee('Teks singkat')
            ->assertDontSee('Definisi Field (JSON)')
            ->assertDontSee('Key / Slug');

        $this->post(route('admin.lampiran-types.store'), [
            'label' => 'Lampiran Kunjungan Lapangan',
            'fields_json' => json_encode($fields),
            'sort_order' => 10,
            'is_active' => true,
        ])->assertRedirect();

        $type = LampiranType::where('slug', 'lampiran_kunjungan_lapangan')->firstOrFail();
        $this->assertSame($fields, $type->fields);
        $this->actingAs(User::where('role', 'pembuat')->firstOrFail())
            ->get(route('laporan.create'))
            ->assertOk()
            ->assertSee('name="lampiran_types[]" value="lampiran_kunjungan_lapangan"', false)
            ->assertSee('Lampiran Kunjungan Lapangan');
    }

    public function test_creation_without_selected_attachments_goes_to_summary_and_edit_can_clear_selection(): void
    {
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $kategori = Kategori::where('kode', 'LAP')->firstOrFail();

        $emptyResponse = $this->actingAs($pembuat)->post(route('laporan.store'), $this->validLaporanData($kategori, [
            'after_save' => 'lampiran',
        ]));
        $emptyLaporan = Laporan::firstOrFail();
        $emptyResponse->assertRedirect(route('laporan.show', $emptyLaporan));
        $this->assertSame([], $emptyLaporan->lampiran_types);
        $this->get(route('laporan.show', $emptyLaporan))
            ->assertOk()
            ->assertDontSee(route('laporan.lampiran.biodata', $emptyLaporan), false);

        $this->post(route('laporan.store'), $this->validLaporanData($kategori, [
            'lampiran_types' => ['biodata'],
            'after_save' => 'draft',
        ]))->assertRedirect();

        $laporan = Laporan::where('id', '>', $emptyLaporan->id)->firstOrFail();
        $this->actingAs($pembuat)->put(route('laporan.update', $laporan), $this->validLaporanData($kategori))
            ->assertRedirect(route('laporan.edit', $laporan));

        $this->assertSame([], $laporan->fresh()->lampiran_types);
    }

    public function test_dynamic_attachment_files_can_be_downloaded_from_the_report(): void
    {
        Storage::fake('lampiran_dokumen');
        $pembuat = User::where('role', 'pembuat')->firstOrFail();
        $kategori = Kategori::where('kode', 'LAP')->firstOrFail();
        $this->actingAs($pembuat)->post(route('laporan.store'), $this->validLaporanData($kategori, [
            'lampiran_types' => ['dokumen'],
        ]))->assertRedirect();

        $laporan = Laporan::firstOrFail();
        $this->post(route('laporan.lampiran.dynamic.store', [$laporan, 'dokumen']), [
            'values' => [
                'jenis_dokumen' => 'spd',
                'judul_dokumen' => 'SPD Kegiatan',
                'file' => UploadedFile::fake()->createWithContent('spd.pdf', '%PDF-1.4 test document'),
                'keterangan' => 'Dokumen perjalanan.',
            ],
        ])->assertRedirect();

        $entry = $laporan->lampiranEntries()->firstOrFail();
        $this->assertSame('Lampiran Dokumen Upload', $entry->type->label);
        $this->assertNotEmpty($entry->field_schema);
        $this->get(route('laporan.lampiran.dynamic.file', [$laporan, $entry, 'file']))
            ->assertDownload('spd.pdf');
    }

    private function validLaporanData(Kategori $kategori, array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Laporan Uji Pilihan Lampiran',
            'jenis_laporan' => 'Laporan Kegiatan',
            'kategori_id' => $kategori->id,
            'tanggal_laporan' => '2026-12-03',
            'pendahuluan' => 'Pendahuluan uji.',
            'tujuan' => 'Tujuan uji.',
            'pelaksanaan' => 'Pelaksanaan uji.',
            'hasil' => 'Hasil uji.',
            'kesimpulan' => 'Kesimpulan uji.',
        ], $overrides);
    }
}
