<?php

namespace App\Services;

use App\Models\EssentialReport;
use App\Models\Profilee;
use App\Models\ProfileeReport;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Orchestrates one Essential+ Report: readiness check -> map -> submit -> download PDF -> audit record.
 */
class ProfileeEssentialReportService
{
    public function __construct(
        private readonly EssentialReportReadiness $readiness,
        private readonly EssentialReportService $api,
    ) {}

    /**
     * @return array{status: 'blocked'|'not_configured'|'busy'|'success'|'failed', report: EssentialReport|null, missing: array<string, list<string>>, message: string}
     */
    public function generate(Profilee $profilee, ?User $user, ?ProfileeReport $profileeReport = null): array
    {
        if (! $this->api->isConfigured()) {
            Log::error('Essential+ Report requested but the API is not configured (XV_API_URL / XV_API_KEY).', ['profilee_id' => $profilee->id]);

            return $this->result('not_configured', null, [], 'The Essential+ Report API is not configured. Set XV_API_URL and XV_API_KEY in the environment.');
        }

        $check = $this->readiness->check($profilee, $profileeReport?->measurement, $profileeReport?->bodyComposition);
        if (! $check['ready']) {
            Log::notice('Essential+ Report blocked: assessment incomplete', ['profilee_id' => $profilee->id, 'sections' => array_keys($check['missing'])]);

            return $this->result('blocked', null, $check['missing'], EssentialReportReadiness::message($check['missing']));
        }

        // Each successful request is billed: do not start a second one while one is in flight.
        $inFlight = EssentialReport::where('profilee_id', $profilee->id)
            ->where('status', EssentialReport::STATUS_PENDING)
            ->where('created_at', '>=', now()->subSeconds((int) config('essential-report.pending_lock_seconds')))
            ->exists();
        if ($inFlight) {
            return $this->result('busy', null, [], 'A report is already being generated for this profilee. Please wait a moment and refresh.');
        }

        $payload = $check['payload'];
        $report = EssentialReport::create([
            'profilee_id' => $profilee->id,
            'profilee_report_id' => $profileeReport?->id,
            'report_type' => EssentialReport::TYPE,
            'patient_reference' => $payload['patient_reference'],
            'measurement_date' => $payload['measurement_date'],
            'report_reference' => $payload['patient_reference'].'/'.$payload['measurement_date'],
            'request_payload' => $payload,
            'mapping_notes' => $check['notes'] ?: null,
            'status' => EssentialReport::STATUS_PENDING,
            'generated_by' => $user?->id,
        ]);

        try {
            $result = $this->api->submit($payload);
        } catch (Throwable $e) {
            Log::error('Essential+ Report submission crashed', ['report_id' => $report->id, 'exception' => $e::class, 'message' => $e->getMessage()]);

            return $this->fail($report, 0, 'An unexpected error occurred while contacting the Essential+ Report API.', [], null);
        }

        if (! $result['ok']) {
            return $this->fail($report, $result['status'], $result['message'], $result['errors'], $result['data']);
        }

        return $this->succeed($report, $result);
    }

    /**
     * @param  array{status: int, data: array, message: string}  $result
     */
    private function succeed(EssentialReport $report, array $result): array
    {
        $data = $result['data'];
        $notes = $report->mapping_notes ?? [];

        // Keep our own copy: the provider's link is valid for 24 hours and the file for 7 days.
        $pdfPath = null;
        $download = $this->api->download($data['report_url']);
        if ($download['ok']) {
            $pdfPath = trim(config('essential-report.directory'), '/').'/'.$report->profilee_id.'/'.Str::uuid().'.pdf';
            Storage::disk(config('essential-report.disk'))->put($pdfPath, $download['body']);
        } else {
            $notes[] = 'The report was generated, but the PDF could not be saved locally: '.$download['message'];
        }

        // Do not keep the signed link: it is a credential-like URL and expires anyway.
        $stored = $data;
        if (isset($stored['report_url'])) {
            $stored['report_url'] = preg_replace('/\?.*$/', '?[signature removed]', $stored['report_url']);
        }

        $report->update([
            'status' => EssentialReport::STATUS_SUCCESS,
            'http_status' => $result['status'],
            'response_payload' => $stored,
            'warnings' => ($data['warnings'] ?? []) ?: null,
            'mapping_notes' => $notes ?: null,
            'pdf_path' => $pdfPath,
            'generated_at' => now(),
            'error_message' => null,
            'report_reference' => ($data['patient_reference_number'] ?? $report->patient_reference).'/'.($data['measurement_date'] ?? $report->measurement_date?->toDateString()),
        ]);

        return $this->result('success', $report->fresh(), [], $pdfPath
            ? 'Essential+ Report generated.'
            : 'Essential+ Report generated, but the PDF could not be saved. See the report details.');
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    private function fail(EssentialReport $report, int $status, string $message, array $errors, ?array $response): array
    {
        $report->update([
            'status' => EssentialReport::STATUS_FAILED,
            'http_status' => $status ?: null,
            'error_message' => $message,
            'errors' => $errors ?: null,
            'response_payload' => $response,
            'generated_at' => now(),
        ]);

        return $this->result('failed', $report->fresh(), [], $message);
    }

    /**
     * @param  array<string, list<string>>  $missing
     */
    private function result(string $status, ?EssentialReport $report, array $missing, string $message): array
    {
        return compact('status', 'report', 'missing', 'message');
    }
}
