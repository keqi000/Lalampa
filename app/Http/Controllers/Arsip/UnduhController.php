<?php

namespace App\Http\Controllers\Arsip;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Services\ArsipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnduhController extends Controller
{
    public function __construct(
        private ArsipService $arsipService
    ) {}

    public function download(Request $request, Arsip $arsip): StreamedResponse
    {
        $this->authorize('view', $arsip);

        if (! $this->arsipService->fileExists($arsip)) {
            abort(404, 'Berkas fisik tidak ditemukan pada penyimpanan arsip.');
        }

        $this->arsipService->recordDownload($arsip, $request->user());

        return Storage::disk('arsip')->download($arsip->file_path, $arsip->file_name_sistem);
    }

    public function preview(Arsip $arsip): StreamedResponse
    {
        $this->authorize('view', $arsip);

        if (! $this->arsipService->fileExists($arsip)) {
            abort(404, 'Berkas fisik tidak ditemukan pada penyimpanan arsip.');
        }

        return Storage::disk('arsip')->response($arsip->file_path, $arsip->file_name_sistem, [
            'Content-Type' => $arsip->mime_type,
            'Content-Disposition' => 'inline; filename="' . $arsip->file_name_sistem . '"',
        ]);
    }
}
