<?php

namespace App\Http\Middleware;

use App\Models\Laporan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateBiodataToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token');

        $laporan = Laporan::with(['kategori', 'pembuat'])
            ->where('biodata_token', $token)
            ->first();

        if (! $laporan) {
            return response()->view('eksternal.biodata-tutup', [
                'reason' => 'Tautan pengisian biodata tidak ditemukan atau sudah diperbarui oleh pembuat laporan.',
                'laporan' => null,
            ], 404);
        }

        if (! $laporan->isBiodataLinkOpen()) {
            $reason = match (true) {
                ! $laporan->isEditable() => 'Laporan sudah masuk tahap pemeriksaan sehingga pengisian biodata ditutup.',
                $laporan->biodata_link_expires_at && $laporan->biodata_link_expires_at->isPast() => 'Masa berlaku tautan pengisian biodata telah berakhir.',
                default => 'Tautan pengisian biodata sedang ditutup oleh pembuat laporan.',
            };

            return response()->view('eksternal.biodata-tutup', [
                'reason' => $reason,
                'laporan' => $laporan,
            ], 403);
        }

        $request->attributes->set('biodata_laporan', $laporan);

        return $next($request);
    }
}
