<?php

namespace App\Http\Controllers;

use App\Models\EssentialReport;
use App\Models\Profilee;
use App\Services\ProfileeEssentialReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileeEssentialReportController extends Controller
{
    /**
     * Generate an Essential+ Report from the profilee's assessment data.
     */
    public function store(Request $request, Profilee $profilee, ProfileeEssentialReportService $service)
    {
        $result = $service->generate($profilee, $request->user());

        $redirect = redirect()->route('profilee.show', ['profilee' => $profilee, 'tab' => 'results']);

        return match ($result['status']) {
            'success' => $redirect->with('success', $result['message'])->with('essential_report_id', $result['report']->id),
            'blocked' => $redirect->with('report_blocked', $result['missing']),
            'failed' => $redirect->with('report_failed', ['id' => $result['report']->id, 'message' => $result['message']]),
            default => $redirect->with('error', $result['message']),
        };
    }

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
