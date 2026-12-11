<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileeReportRequest;
use App\Models\BodyComposition;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Models\ProfileeReport;
use App\Services\ProfileeReportService;
use App\Support\Reports\ReportSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileeReportController extends Controller
{
    public function __construct(private readonly ProfileeReportService $reports) {}

    /** The builder for a new report, pre-filled from the profilee's assessment. */
    public function create(Profilee $profilee)
    {
        $this->guardAssessment($profilee);

        return $this->form($profilee, null);
    }

    /** Save a draft, refresh the data, or generate (decided by the button pressed). */
    public function store(ProfileeReportRequest $request, Profilee $profilee): RedirectResponse
    {
        $this->guardAssessment($profilee);

        $report = $this->reports->save($profilee, null, $request->validated(), $request->user());

        return $this->afterSave($request, $profilee, $report);
    }

    /** Read-only view of a report, including the clinician's notes. */
    public function show(Profilee $profilee, ProfileeReport $report)
    {
        $report->load(['sections', 'summaries', 'generator', 'creator', 'measurement', 'bodyComposition', 'essentialReports']);

        return view('pages.profilee.report.show', [
            'profilee' => $profilee,
            'report' => $report,
            'data' => $this->reports->dataFor($profilee, $report),
            'content' => $report->sectionContent(),
            'summaries' => $report->summaries->pluck('summary_text')->all(),
            'ranges' => $this->reports->rangesOf($report),
        ]);
    }

    public function edit(Profilee $profilee, ProfileeReport $report)
    {
        if (! $report->isEditable()) {
            return redirect()->route('profilee.report.show', [$profilee, $report])
                ->with('error', 'This report has been generated and is locked. Use Edit in the reports list to start a new version.');
        }

        $this->guardAssessment($profilee);

        return $this->form($profilee, $report);
    }

    public function update(ProfileeReportRequest $request, Profilee $profilee, ProfileeReport $report): RedirectResponse
    {
        if (! $report->isEditable()) {
            return redirect()->route('profilee.report.show', [$profilee, $report])
                ->with('error', 'This report has been generated and is locked, so it was not changed.');
        }

        $this->guardAssessment($profilee);

        $report = $this->reports->save($profilee, $report, $request->validated(), $request->user());

        return $this->afterSave($request, $profilee, $report);
    }

    /** "Edit" on a generated report: its content is locked, so continue from a new draft version. */
    public function revise(Request $request, Profilee $profilee, ProfileeReport $report): RedirectResponse
    {
        abort_unless($report->isGenerated(), 404);

        $draft = $this->reports->revise($report, $request->user());

        return redirect()->route('profilee.report.edit', [$profilee, $draft])
            ->with('success', "A new draft (version {$draft->version}) was created from the generated report. The original is unchanged.");
    }

    public function download(Profilee $profilee, ProfileeReport $report)
    {
        $disk = Storage::disk(config('essential-report.disk'));

        abort_unless($report->hasDocument() && $disk->exists($report->document_path), 404, 'The PDF for this report is not available.');

        return $disk->download($report->document_path, $report->documentName(), ['Content-Type' => 'application/pdf']);
    }

    // ---------------------------------------------------------------------------------

    private function afterSave(Request $request, Profilee $profilee, ProfileeReport $report): RedirectResponse
    {
        $edit = redirect()->route('profilee.report.edit', [$profilee, $report]);

        return match ($request->input('action')) {
            'refresh' => $edit->with('success', 'The report data was refreshed from the selected records. Your notes were kept as a draft.'),
            'generate' => $this->generate($request, $profilee, $report),
            default => $edit->with('success', 'Report saved as a draft. Nothing was sent to the Essential+ provider.'),
        };
    }

    private function generate(Request $request, Profilee $profilee, ProfileeReport $report): RedirectResponse
    {
        $result = $this->reports->generate($report, $request->user());
        $edit = redirect()->route('profilee.report.edit', [$profilee, $report]);

        return match ($result['status']) {
            'success' => redirect()->route('profilee.report.show', [$profilee, $report])->with('success', $result['message']),
            'blocked' => $edit->with('report_blocked', $result['missing'])->with('success', 'Your notes were saved as a draft.'),
            'failed' => $edit->with('report_failed', ['id' => $result['essential']->id, 'message' => $result['message']])->with('success', 'Your notes were saved as a draft.'),
            default => $edit->with('error', $result['message']),
        };
    }

    private function form(Profilee $profilee, ?ProfileeReport $report)
    {
        $measurements = $profilee->measurements()->orderByDesc('measurement_date')->orderByDesc('id')->get();
        $bodyCompositions = $profilee->bodyCompositions()->orderByDesc('measurement_date')->orderByDesc('id')->get();

        $measurement = $this->chosen($measurements, old('measurement_id', $report?->measurement_id));
        $bodyComposition = $this->chosen($bodyCompositions, old('body_composition_id', $report?->body_composition_id));

        $ranges = old('ranges') !== null
            ? array_replace_recursive($this->reports->rangesOf($report), array_map(fn ($r) => array_map(fn ($v) => $v === '' ? null : (float) $v, (array) $r), (array) old('ranges')))
            : $this->reports->rangesOf($report);

        $content = $report?->load(['sections', 'summaries'])->sectionContent() ?? [];
        $oldSections = old('sections');
        if (is_array($oldSections)) {
            $content = collect(ReportSections::keys())->mapWithKeys(fn ($k) => [$k => (object) ($oldSections[$k] ?? [])])->all();
        }

        $summaries = old('summaries') ?? ($report?->summaries->pluck('summary_text')->all() ?? []);

        return view('pages.profilee.report.form', [
            'profilee' => $profilee,
            'report' => $report,
            'data' => $this->reports->dataFor($profilee, $report, $measurement, $bodyComposition, $ranges),
            'content' => $content,
            'summaries' => array_values($summaries),
            'ranges' => $ranges,
            'measurements' => $measurements,
            'bodyCompositions' => $bodyCompositions,
            'measurementId' => $measurement?->id,
            'bodyCompositionId' => $bodyComposition?->id,
        ]);
    }

    /** The selected record, or the latest when none (or an unknown id) was selected. */
    private function chosen($records, mixed $id): Measurement|BodyComposition|null
    {
        return ($id ? $records->firstWhere('id', (int) $id) : null) ?? $records->first();
    }

    private function guardAssessment(Profilee $profilee): void
    {
        abort_unless(
            $profilee->questionnairesComplete() && $profilee->hasMeasurements() && $profilee->hasBodyComposition(),
            403,
            'Complete the questionnaires, Measurement and Body Composition before creating a report.'
        );
    }
}
