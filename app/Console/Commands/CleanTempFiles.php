<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CleanTempFiles extends Command
{
    protected $signature = 'bpmp:clean-temp {--hours=24 : Hapus berkas sementara lebih lama dari jam ini}';

    protected $description = 'Membersihkan berkas PDF sementara di direktori storage/app/private/temp';

    public function handle(): int
    {
        $dir = storage_path('app/private/temp');
        if (! File::isDirectory($dir)) {
            $this->info('Direktori sementara belum ada.');

            return self::SUCCESS;
        }

        $cutoff = now()->subHours((int) $this->option('hours'))->getTimestamp();
        $deleted = 0;

        foreach (File::files($dir) as $file) {
            if ($file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        $this->info("Berhasil menghapus {$deleted} berkas sementara.");

        return self::SUCCESS;
    }
}
