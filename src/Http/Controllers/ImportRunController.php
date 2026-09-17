<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Yarm\Yarm\Models\ImportRun;
use Yarm\Yarm\Services\ImportRunService;

class ImportRunController extends Controller
{
    public function __construct(private readonly ImportRunService $importRunService)
    {
        $this->middleware('can:import-ref');
    }

    public function show(int $id)
    {
        $importRun = ImportRun::findOrFail($id);
        $this->importRunService->authorize($importRun);

        return view('yarm::ydbviews.import.run', compact('importRun'));
    }

    public function downloadSkipped(int $id)
    {
        $importRun = ImportRun::findOrFail($id);

        return $this->importRunService->downloadSkippedResponse($importRun);
    }
}
