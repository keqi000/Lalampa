<?php

namespace App\Notifications;

use App\Models\Panduan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PanduanMenungguVerifikasi extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject("Verifikasi Panduan Baru: {$this->panduan->kode_panduan}")
            ->greeting("Yth. {$notifiable->name},")
            ->line("Terdapat panduan pra-kegiatan yang menunggu verifikasi Anda: {$this->panduan->judul_kegiatan}.")
            ->line("Kode panduan: {$this->panduan->kode_panduan}")
            ->line("Pengaju: {$this->panduan->pembuat?->name}")
            ->action('Periksa Panduan', route('panduan.show', $this->panduan));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kategori' => 'panduan',
            'judul' => 'Panduan menunggu verifikasi Kasubag',
            'pesan' => "{$this->panduan->judul_kegiatan} ({$this->panduan->kode_panduan}) diajukan oleh {$this->panduan->pembuat?->name}.",
            'url' => route('panduan.show', $this->panduan),
        ];
    }
}
