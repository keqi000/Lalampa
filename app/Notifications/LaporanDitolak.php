<?php

namespace App\Notifications;

use App\Models\Laporan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LaporanDitolak extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Laporan $laporan,
        public string $tahapLabel,
        public string $catatan
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Laporan Ditolak ({$this->tahapLabel}): {$this->laporan->kode_laporan}")
            ->greeting("Yth. {$notifiable->name},")
            ->line("Laporan \"{$this->laporan->judul}\" ({$this->laporan->kode_laporan}) ditolak oleh {$this->tahapLabel}.")
            ->line("Catatan penolakan: {$this->catatan}")
            ->action('Lihat Detail Laporan', route('laporan.show', $this->laporan));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kategori' => 'laporan',
            'judul' => "Laporan ditolak oleh {$this->tahapLabel}",
            'pesan' => "{$this->laporan->judul}: {$this->catatan}",
            'url' => route('laporan.show', $this->laporan),
        ];
    }
}
