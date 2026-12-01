<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Panduan;
use App\Models\User;
use App\Notifications\AkunBaruDibuat;
use App\Notifications\LaporanDirevisi;
use App\Notifications\LaporanDisetujui;
use App\Notifications\LaporanDitolak;
use App\Notifications\LaporanMenungguReview;
use App\Notifications\PanduanDiverifikasi;
use App\Notifications\PanduanMenungguVerifikasi;
use Illuminate\Support\Facades\Notification;

class NotifikasiService
{
    public function kirimAkunBaru(User $user, string $plainPassword): void
    {
        $user->notify(new AkunBaruDibuat($plainPassword));
    }

    public function kirimPanduanMenungguKasubag(Panduan $panduan): void
    {
        $kasubags = User::active()->role('kasubag')->get();
        if ($kasubags->isNotEmpty()) {
            Notification::send($kasubags, new PanduanMenungguVerifikasi($panduan));
        }
    }

    public function kirimPanduanDiverifikasi(Panduan $panduan): void
    {
        if ($panduan->pembuat) {
            $panduan->pembuat->notify(new PanduanDiverifikasi($panduan));
        }
    }

    public function kirimLaporanMenungguReview(Laporan $laporan, string $roleTarget, string $tahapLabel): void
    {
        $reviewers = User::active()->role($roleTarget)->get();
        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new LaporanMenungguReview($laporan, $tahapLabel));
        }
    }

    public function kirimLaporanDisetujui(Laporan $laporan, string $tahapLabel, bool $isFinal = false): void
    {
        if ($laporan->pembuat) {
            $laporan->pembuat->notify(new LaporanDisetujui($laporan, $tahapLabel, $isFinal));
        }
    }

    public function kirimLaporanDirevisi(Laporan $laporan, string $tahapLabel, string $catatan, array $instrumenKurang = []): void
    {
        if ($laporan->pembuat) {
            $laporan->pembuat->notify(new LaporanDirevisi($laporan, $tahapLabel, $catatan, $instrumenKurang));
        }
    }

    public function kirimLaporanDitolak(Laporan $laporan, string $tahapLabel, string $catatan): void
    {
        if ($laporan->pembuat) {
            $laporan->pembuat->notify(new LaporanDitolak($laporan, $tahapLabel, $catatan));
        }
    }
}
