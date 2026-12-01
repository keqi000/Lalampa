<?php

namespace App\Notifications;

use App\Models\Laporan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LaporanDisetujui extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Laporan $laporan,
        public string $tahapLabel,
        public bool $isFinal = false
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->isFinal
            ? "Laporan Resmi Disahkan: {$this->laporan->kode_laporan}"
            : "Laporan Disetujui {$this->tahapLabel}: {$this->laporan->kode_laporan}";

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Yth. {$notifiable->name},")
            ->line("Laporan \"{$this->laporan->judul}\" ({$this->laporan->kode_laporan}) telah disetujui pada tahap {$this->tahapLabel}.");

        if ($this->isFinal) {
            $mail->line('Lembar Pengesahan final dan berkas PDF resmi telah dibuat serta otomatis masuk ke Arsip BPMP.');
        }

        return $mail->action('Lihat Laporan', route('laporan.show', $this->laporan));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kategori' => 'laporan',
            'judul' => $this->isFinal ? 'Laporan disahkan dan masuk Arsip Resmi' : "Laporan disetujui {$this->tahapLabel}",
            'pesan' => "{$this->laporan->judul} ({$this->laporan->kode_laporan}) telah disetujui.",
            'url' => route('laporan.show', $this->laporan),
        ];
    }
}
