<?php

namespace App\Http\Controllers\Eksternal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Laporan\StoreBiodataEksternalRequest;
use App\Models\Laporan;
use App\Models\LampiranType;
use App\Services\BiodataLinkService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BiodataEksternalController extends Controller
{
    public function __construct(
        private BiodataLinkService $biodataLinkService
    ) {}

    public function showForm(Request $request): View
    {
        /** @var Laporan $laporan */
        $laporan = $request->attributes->get('biodata_laporan');
        $biodataType = LampiranType::where('slug', 'biodata')->firstOrFail();

        return view('eksternal.biodata-form', compact('laporan', 'biodataType'));
    }

    public function submit(StoreBiodataEksternalRequest $request): View
    {
        /** @var Laporan $laporan */
        $laporan = $request->attributes->get('biodata_laporan');

        $biodata = $this->biodataLinkService->storeExternalSubmission(
            $laporan,
            $request->validated(),
            $request->ip()
        );

        return view('eksternal.biodata-sukses', compact('laporan', 'biodata'));
    }
}
