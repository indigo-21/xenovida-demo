<?php

namespace App\Http\Controllers;

use App\Exceptions\TanitaImportException;
use App\Http\Requests\ProfileeBodyCompositionImportRequest;
use App\Models\Profilee;
use App\Services\BodyCompositionImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProfileeBodyCompositionImportController extends Controller
{
    /**
     * Read a Tanita MC-780 file and return the values for the Body Composition form.
     * Read-only: nothing is saved and the upload is not kept.
     */
    public function store(ProfileeBodyCompositionImportRequest $request, Profilee $profilee, BodyCompositionImportService $service): JsonResponse
    {
        abort_unless(
            $profilee->questionnairesComplete() && $profilee->hasMeasurements(),
            403,
            'Complete the questionnaires and Measurement before Body Composition.'
        );

        $file = $request->file('file');

        try {
            $result = $service->import($file->getRealPath(), $file->getClientOriginalExtension(), $profilee->latestMeasurement());
        } catch (TanitaImportException $e) {
            Log::warning('Tanita import rejected', ['profilee_id' => $profilee->id, 'file' => $file->getClientOriginalName(), 'reason' => $e->getMessage(), 'missing' => $e->missing]);

            return response()->json([
                'ok' => false,
                'title' => 'Unable to import file.',
                'message' => $e->getMessage(),
                'missing' => $e->missing,
            ], 422);
        }

        return response()->json($result + [
            'ok' => true,
            'file' => $file->getClientOriginalName(),
            'message' => "Imported {$result['count']} values. Review them below, then click Save.",
        ]);
    }
}
