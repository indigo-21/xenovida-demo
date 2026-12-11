<?php

namespace App\Services;

use App\Models\BodyComposition;
use App\Models\EssentialReport;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Models\ProfileeReport;
use App\Models\User;
use App\Support\Reports\ReportSections;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Lifecycle of a clinician-authored Essential+ Report: save a draft (no API call), then generate,
 * which sends the assessment to the provider and locks the report on success.
 */
class ProfileeReportService
{
    public function __construct(
        private readonly ProfileeReportDataService $data,
        private readonly ProfileeEssentialReportService $essential,
    ) {}

    /** The assessment records a new report starts from: the latest of each. */
    public function defaultRecords(Profilee $profilee): array
    {
        return ['measurement' => $profilee->latestMeasurement(), 'body_composition' => $profilee->latestBodyComposition()];
    }

    /**
     * Figures for the report body. A generated report shows the frozen copy it was generated with,
     * so later edits to the assessment never change a finished report.
     *
     * @return array<string, mixed>
     */
    public function dataFor(Profilee $profilee, ?ProfileeReport $report, ?Measurement $measurement = null, ?BodyComposition $bodyComposition = null, ?array $ranges = null): array
    {
        if ($report?->snapshot()) {
            return $report->snapshot();
        }

        $measurement ??= $report?->measurement ?? $profilee->latestMeasurement();
        $bodyComposition ??= $report?->bodyComposition ?? $profilee->latestBodyComposition();

        return $this->data->build($profilee, $measurement, $bodyComposition, $ranges ?? $this->rangesOf($report));
    }

    /** @return array<string, array{min: float|null, max: float|null}> */
    public function rangesOf(?ProfileeReport $report): array
    {
        return [
            'fat_mass_kg' => $report?->customRange('fat_mass_kg') ?? ['min' => null, 'max' => null],
            'muscle_mass_kg' => $report?->customRange('muscle_mass_kg') ?? ['min' => null, 'max' => null],
        ];
    }

    /**
     * Create or update a draft with everything the clinician entered. Never contacts the provider.
     *
     * @param  array<string, mixed>  $input  validated request data
     */
    public function save(Profilee $profilee, ?ProfileeReport $report, array $input, User $user): ProfileeReport
    {
        if ($report && ! $report->isEditable()) {
            throw new LogicException('A generated report is locked and cannot be edited.');
        }

        $defaults = $this->defaultRecords($profilee);

        return DB::transaction(function () use ($profilee, $report, $input, $user, $defaults) {
            $attributes = [
                'measurement_id' => $input['measurement_id'] ?? $report?->measurement_id ?? $defaults['measurement']?->id,
                'body_composition_id' => $input['body_composition_id'] ?? $report?->body_composition_id ?? $defaults['body_composition']?->id,
                'metadata' => array_merge($report?->metadata ?? [], ['ranges' => $this->cleanRanges($input['ranges'] ?? [])]),
                'updated_by' => $user->id,
            ];

            if ($report) {
                $report->update($attributes);
            } else {
                $report = ProfileeReport::create($attributes + [
                    'profilee_id' => $profilee->id,
                    'report_type' => ProfileeReport::TYPE,
                    'status' => ProfileeReport::STATUS_DRAFT,
                    'version' => 1,
                    'created_by' => $user->id,
                ]);
            }

            $this->saveSections($report, (array) ($input['sections'] ?? []));
            $this->saveSummaries($report, (array) ($input['summaries'] ?? []));

            return $report->load(['sections', 'summaries']);
        });
    }

    /**
     * Send the report to the provider. On success the report becomes Generated and is locked with a
     * frozen copy of its figures; any other outcome leaves it editable so it can be corrected and retried.
     *
     * @return array{status: string, message: string, missing: array<string, list<string>>, essential: EssentialReport|null}
     */
    public function generate(ProfileeReport $report, User $user): array
    {
        if (! $report->isEditable()) {
            throw new LogicException('This report has already been generated.');
        }

        $profilee = $report->profilee;
        $result = $this->essential->generate($profilee, $user, $report);

        $outcome = ['status' => $result['status'], 'message' => $result['message'], 'missing' => $result['missing'], 'essential' => $result['report']];

        if ($result['status'] === 'success') {
            $essential = $result['report'];
            $report->update([
                'status' => ProfileeReport::STATUS_GENERATED,
                'document_path' => $essential->pdf_path,
                'generated_at' => now(),
                'generated_by' => $user->id,
                'locked_at' => now(),
                'updated_by' => $user->id,
                'metadata' => array_merge($report->metadata ?? [], [
                    'snapshot' => $this->data->build($profilee, $report->measurement, $report->bodyComposition, $this->rangesOf($report)),
                ]),
            ]);
        } elseif ($result['status'] === 'failed') {
            $report->update(['status' => ProfileeReport::STATUS_FAILED, 'updated_by' => $user->id]);
        }

        return $outcome;
    }

    /** A generated report is locked, so editing it means starting a new draft version from its content. */
    public function revise(ProfileeReport $report, User $user): ProfileeReport
    {
        return DB::transaction(function () use ($report, $user) {
            $metadata = $report->metadata ?? [];
            unset($metadata['snapshot']);

            $copy = ProfileeReport::create([
                'profilee_id' => $report->profilee_id,
                'report_type' => $report->report_type,
                'status' => ProfileeReport::STATUS_DRAFT,
                'version' => ProfileeReport::where('profilee_id', $report->profilee_id)->max('version') + 1,
                'parent_id' => $report->id,
                'measurement_id' => $report->measurement_id,
                'body_composition_id' => $report->body_composition_id,
                'metadata' => $metadata,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            foreach ($report->sections as $section) {
                $copy->sections()->create($section->only(['section', 'clinician_notes', 'recommendations', 'additional_commentary']));
            }
            foreach ($report->summaries as $summary) {
                $copy->summaries()->create($summary->only(['sort_order', 'summary_text']));
            }

            return $copy;
        });
    }

    // ---------------------------------------------------------------- persistence helpers

    /** @param array<string, array<string, mixed>> $sections */
    private function saveSections(ProfileeReport $report, array $sections): void
    {
        foreach (ReportSections::keys() as $key) {
            $row = $sections[$key] ?? null;
            if ($row === null) {
                continue;
            }

            // One narrative per section; only Diet keeps 'Things you wish to change' in additional_commentary.
            $values = [
                'clinician_notes' => $this->text($row['clinician_notes'] ?? null),
                'recommendations' => null,
                'additional_commentary' => $key === 'diet' ? $this->text($row['additional_commentary'] ?? null) : null,
            ];

            $existing = $report->sections()->where('section', $key)->first();
            if (! array_filter($values)) {
                $existing?->delete();   // nothing left to keep for this section

                continue;
            }

            $report->sections()->updateOrCreate(['section' => $key], $values);
        }
    }

    /** Rows are rewritten in the submitted order: 1, 2, 3 ... */
    private function saveSummaries(ProfileeReport $report, array $summaries): void
    {
        $report->summaries()->delete();

        $order = 0;
        foreach ($summaries as $text) {
            $text = $this->text($text);
            if ($text === null) {
                continue;
            }
            $report->summaries()->create(['sort_order' => ++$order, 'summary_text' => $text]);
        }
    }

    /** @return array<string, array{min: float|null, max: float|null}> */
    private function cleanRanges(array $ranges): array
    {
        $clean = [];
        foreach (['fat_mass_kg', 'muscle_mass_kg'] as $metric) {
            $min = $ranges[$metric]['min'] ?? null;
            $max = $ranges[$metric]['max'] ?? null;
            $clean[$metric] = [
                'min' => ($min === null || $min === '') ? null : (float) $min,
                'max' => ($max === null || $max === '') ? null : (float) $max,
            ];
        }

        return $clean;
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : null;

        return $value === '' ? null : $value;
    }
}
