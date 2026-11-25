<?php

namespace App\Services;

use App\Models\Anthropometric;
use App\Models\BodyComposition;
use App\Models\Profilee;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Assembles everything the Profilee detail tabs need and enforces workflow ordering:
 * Information -> Questionnaires -> Body Composition -> Anthropometrics -> Results.
 */
class ProfileeAssessmentService
{
    public const TABS = ['info', 'questionnaires', 'body-composition', 'anthropometrics', 'results'];

    public function __construct(private readonly QuestionnaireService $questionnaires) {}

    /**
     * Which workflow steps are open for this profilee.
     *
     * @return array{questionnaires: bool, 'body-composition': bool, anthropometrics: bool, results: bool}
     */
    public function unlocked(Profilee $profilee): array
    {
        $questionnairesDone = $profilee->questionnairesComplete();
        $hasBc = $profilee->hasBodyComposition();

        return [
            'questionnaires' => true,
            'body-composition' => $questionnairesDone,
            'anthropometrics' => $questionnairesDone && $hasBc,
            'results' => $questionnairesDone && $hasBc && $profilee->hasAnthropometrics(),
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
        $anthroHistory = $profilee->anthropometrics()->orderByDesc('measurement_date')->orderByDesc('id')->get();

        $bc = $this->pick($bcHistory, $request->query('bc'));
        $anthro = $this->pick($anthroHistory, $request->query('anthro'));
        $bc?->load('segmental');

        $today = Carbon::today();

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
            'anthro' => $anthro,
            'anthroHistory' => $anthroHistory,
            'latestAnthro' => $anthroHistory->first(),
            'today' => $today->toDateString(),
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

    private function pick($history, mixed $id): Anthropometric|BodyComposition|null
    {
        if ($id) {
            return $history->firstWhere('id', (int) $id) ?? $history->first();
        }

        return $history->first();
    }
}
