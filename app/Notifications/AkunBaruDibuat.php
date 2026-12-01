<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AkunBaruDibuat extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $plainPassword
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun BPMP Arsip & Laporan Telah Dibuat')
            ->greeting("Halo {$notifiable->name},")
            ->line('Administrator telah mendaftarkan akun Anda pada Sistem Pengelolaan Berkas BPMP.')
            ->line("Email masuk: {$notifiable->email}")
            ->line("Kata sandi sementara: {$this->plainPassword}")
            ->line('Segera ubah kata sandi Anda melalui menu Profil setelah masuk pertama kali.')
            ->action('Masuk ke Sistem', route('login'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kategori' => 'akun',
            'judul' => 'Akun internal telah aktif',
            'pesan' => 'Selamat datang di BPMP Arsip & Laporan. Segera ganti kata sandi sementara Anda pada menu Profil.',
            'url' => route('profil.edit'),
        ];
    }
}
