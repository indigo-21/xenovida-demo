<?php

namespace App\Http\Controllers;

use App\Models\EssentialReport;
use App\Models\Profilee;
use Illuminate\Support\Facades\Storage;

class ProfileeEssentialReportController extends Controller
{
    /**
     * Report metadata, request and response payloads, and any error details.
     */
    public function show(Profilee $profilee, EssentialReport $essentialReport)
    {
        return view('pages.profilee.essential-report.show', [
            'profilee' => $profilee,
            'report' => $essentialReport->load('generator'),
        ]);
    }

    /**
     * Download the locally stored PDF.
     */
    public function download(Profilee $profilee, EssentialReport $essentialReport)
    {
        $disk = Storage::disk(config('essential-report.disk'));

        abort_unless($essentialReport->hasDocument() && $disk->exists($essentialReport->pdf_path), 404, 'The PDF for this report is not available.');

        return $disk->download($essentialReport->pdf_path, $essentialReport->downloadName(), ['Content-Type' => 'application/pdf']);
    }
}
