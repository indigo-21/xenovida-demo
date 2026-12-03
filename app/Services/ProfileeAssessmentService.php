<?php

namespace App\Services;

use App\Models\BodyComposition;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Assembles everything the Profilee detail tabs need and enforces workflow ordering:
 * Information -> Questionnaires -> Measurement -> Body Composition -> Results.
 */
class ProfileeAssessmentService
{
    public const TABS = ['info', 'questionnaires', 'measurement', 'body-composition', 'results'];

    public function __construct(
        private readonly QuestionnaireService $questionnaires,
        private readonly EssentialReportReadiness $reportReadiness,
    ) {}

    /**
     * Which workflow steps are open for this profilee.
     *
     * @return array{questionnaires: bool, measurement: bool, 'body-composition': bool, results: bool}
     */
    public function unlocked(Profilee $profilee): array
    {
        $questionnairesDone = $profilee->questionnairesComplete();
        $hasMeasurement = $profilee->hasMeasurements();

        return [
            'questionnaires' => true,
            'measurement' => $questionnairesDone,
            'body-composition' => $questionnairesDone && $hasMeasurement,
            'results' => $questionnairesDone && $hasMeasurement && $profilee->hasBodyComposition(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(Profilee $profilee, Request $request): array
    {
        $unlocked = $this->unlocked($profilee);

        $tab = $request->query('tab', 'info');
        if (! in_array($tab, self::TABS, true) || ($tab !== 'info' && ! ($unlocked[$tab] ?? false))) {
            $tab = $tab === 'info' || ! in_array($tab, self::TABS, true) ? 'info' : 'questionnaires';
        }

        $responses = $profilee->questionnaireResponses()->get()->keyBy('type');
        $definitions = [];
        $defaults = [];
        foreach (array_keys(QuestionnaireDefinitions::TYPES) as $type) {
            $definitions[$type] = $this->questionnaires->definition($type);
            $defaults[$type] = $this->questionnaires->defaults($definitions[$type], $profilee);
        }

        $questionnaire = $request->query('q');
        if (! isset($definitions[$questionnaire])) {
            // Open the first questionnaire that is still outstanding.
            $questionnaire = collect($profilee->questionnaireStatus())->filter(fn ($done) => ! $done)->keys()->first() ?? 'initial';
        }

        $latestBc = $profilee->latestBodyComposition();
        $bcHistory = $profilee->bodyCompositions()->orderByDesc('measurement_date')->orderByDesc('id')->get();
        $measurementHistory = $profilee->measurements()->orderByDesc('measurement_date')->orderByDesc('id')->get();

        $bc = $this->pick($bcHistory, $request->query('bc'));
        $measurement = $this->pick($measurementHistory, $request->query('measurement'));
        $bc?->load('segmental');

        $today = Carbon::today();
        $essentialReports = $profilee->essentialReports()->with('generator')->latest()->latest('id')->get();

        return [
            'profilee' => $profilee,
            'tab' => $tab,
            'unlocked' => $unlocked,
            'questionnaireStatus' => $profilee->questionnaireStatus(),
            'questionnaire' => $questionnaire,
            'questionnaireTypes' => QuestionnaireDefinitions::TYPES,
            'definitions' => $definitions,
            'defaults' => $defaults,
            'responses' => $responses,
            'context' => $this->context($responses),
            'bc' => $bc,
            'bcHistory' => $bcHistory,
            'latestBc' => $latestBc,
            'bcAge' => BodyCompositionCalculator::age($profilee->dob, $today),
            'measurement' => $measurement,
            'measurementHistory' => $measurementHistory,
            'latestMeasurement' => $measurementHistory->first(),
            'today' => $today->toDateString(),
            'essentialReports' => $essentialReports,
            'hasEssentialReport' => $essentialReports->contains(fn ($r) => $r->isSuccess()),
            // Pre-flight result for the Generate button; the server re-checks on click.
            'reportReadiness' => $unlocked['results'] ? $this->reportReadiness->check($profilee) : null,
        ];
    }

    /**
     * Lifestyle and health indicators from questionnaire answers, shown read-only in later steps.
     *
     * @return array<string, mixed>
     */
    private function context($responses): array
    {
        $ghlq = $responses->get('ghlq')?->answers ?? [];
        $diet = $responses->get('diet')?->scores ?? [];
        $gppaq = $responses->get('gppaq')?->scores ?? [];

        $label = fn (?string $v) => $v ? ucwords(str_replace('_', ' ', $v)) : null;

        return array_filter([
            'Smoker' => match ($ghlq['smoke'] ?? null) {
                'yes' => 'Yes'.(isset($ghlq['cigarettes_per_day']) ? " ({$ghlq['cigarettes_per_day']}/day)" : ''),
                'stopped' => 'Ex-smoker',
                'never' => 'Never smoked',
                default => null,
            },
            'Alcohol' => isset($ghlq['alcohol']) ? ucfirst($ghlq['alcohol']) : null,
            'General health' => $label($ghlq['general_health'] ?? null),
            'Sleep quality' => $label($ghlq['sleep_quality'] ?? null),
            'Physical Activity Index' => $gppaq['pai'] ?? null,
            'Diet score (total)' => isset($diet['total']) ? number_format($diet['total'], 2) : null,
        ], fn ($v) => $v !== null);
    }

    private function pick($history, mixed $id): Measurement|BodyComposition|null
    {
        if ($id) {
            return $history->firstWhere('id', (int) $id) ?? $history->first();
        }

        return $history->first();
    }
}
