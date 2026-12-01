<?php

namespace App\Notifications;

use App\Models\Laporan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LaporanMenungguReview extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Laporan $laporan,
        public string $tahapLabel
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Antrian Review Laporan ({$this->tahapLabel}): {$this->laporan->kode_laporan}")
            ->greeting("Yth. {$notifiable->name},")
            ->line("Laporan \"{$this->laporan->judul}\" ({$this->laporan->kode_laporan}) menunggu pemeriksaan pada tahap {$this->tahapLabel}.")
            ->line("Pembuat laporan: {$this->laporan->pembuat?->name}")
            ->action('Buka Halaman Telaah', route('persetujuan.show', $this->laporan));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kategori' => 'persetujuan',
            'judul' => "Laporan menunggu telaah {$this->tahapLabel}",
            'pesan' => "{$this->laporan->judul} ({$this->laporan->kode_laporan}) siap diperiksa.",
            'url' => route('persetujuan.show', $this->laporan),
        ];
    }
}
