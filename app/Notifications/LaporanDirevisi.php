<?php

namespace App\Notifications;

use App\Models\Laporan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LaporanDirevisi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Laporan $laporan,
        public string $tahapLabel,
        public string $catatan,
        public array $instrumenKurang = []
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Permintaan Revisi Laporan ({$this->tahapLabel}): {$this->laporan->kode_laporan}")
            ->greeting("Yth. {$notifiable->name},")
            ->line("Laporan \"{$this->laporan->judul}\" ({$this->laporan->kode_laporan}) memerlukan perbaikan berdasarkan telaah {$this->tahapLabel}.")
            ->line("Catatan pemeriksa: {$this->catatan}");

        if ($this->instrumenKurang !== []) {
            $mail->line('Butir instrumen SPI yang belum lengkap:');
            foreach ($this->instrumenKurang as $item) {
                $mail->line("- {$item}");
            }
        }

        return $mail->action('Perbaiki Laporan', route('laporan.edit', $this->laporan));
    }

    public function toArray(object $notifiable): array
    {
        $suffix = $this->instrumenKurang !== []
            ? ' (' . count($this->instrumenKurang) . ' butir instrumen SPI perlu dilengkapi)'
            : '';

        return [
            'kategori' => 'laporan',
            'judul' => "Revisi diminta oleh {$this->tahapLabel}",
            'pesan' => "{$this->laporan->judul}: {$this->catatan}{$suffix}",
            'url' => route('laporan.edit', $this->laporan),
        ];
    }
}
