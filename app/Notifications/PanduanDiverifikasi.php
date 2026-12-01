<?php

namespace App\Notifications;

use App\Models\Panduan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PanduanDiverifikasi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Panduan $panduan
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $status = $this->panduan->statusLabel();
        $mail = (new MailMessage)
            ->subject("Hasil Verifikasi Panduan ({$status}): {$this->panduan->kode_panduan}")
            ->greeting("Yth. {$notifiable->name},")
            ->line("Panduan kegiatan \"{$this->panduan->judul_kegiatan}\" telah diverifikasi oleh Kasubag dengan status: {$status}.");

        if ($this->panduan->catatan_kasubag) {
            $mail->line("Catatan Kasubag: {$this->panduan->catatan_kasubag}");
        }

        if ($this->panduan->status === 'disetujui') {
            $mail->line('Panduan ini kini otomatis tersedia untuk ditautkan sebagai lampiran saat Anda membuat laporan kegiatan.');
        }

        return $mail->action('Lihat Detail Panduan', route('panduan.show', $this->panduan));
    }

    public function toArray(object $notifiable): array
    {
        $status = $this->panduan->statusLabel();
        $pesan = "Panduan {$this->panduan->judul_kegiatan} berstatus {$status}.";
        if ($this->panduan->catatan_kasubag) {
            $pesan .= " Catatan: {$this->panduan->catatan_kasubag}";
        }

        return [
            'kategori' => 'panduan',
            'judul' => "Panduan {$status}",
            'pesan' => $pesan,
            'url' => route('panduan.show', $this->panduan),
        ];
    }
}
