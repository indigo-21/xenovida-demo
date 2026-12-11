<?php

namespace App\Services;

use App\Models\BodyComposition;
use App\Models\BodyCompositionSegmental as Seg;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use App\Support\Reports\ReferenceRanges as R;
use Carbon\Carbon;

/**
 * Collects everything the Essential+ Report shows from the stored assessment, so nothing is entered twice.
 * Pure read: it never writes. Heart Age, 10-year cardiovascular risk and the healthy-person benchmark are
 * calculated only by the provider (QRISK3) and are marked as such. Slider scales: App\Support\Reports\ReferenceRanges.
 */
class ProfileeReportDataService
{
    /** Shown wherever a figure only exists in the provider's generated PDF. */
    public const PROVIDER_NOTE = 'Calculated by the Essential+ provider when the report is generated.';

    /**
     * @param  array<string, array{min: float|null, max: float|null}>  $customRanges  clinician reference ranges by metric
     * @return array<string, mixed>
     */
    public function build(Profilee $profilee, ?Measurement $measurement, ?BodyComposition $bc, array $customRanges = []): array
    {
        $responses = $profilee->questionnaireResponses()->get()->keyBy('type');
        $answers = fn (string $type): array => (array) ($responses->get($type)?->answers ?? []);
        $scores = fn (string $type): array => (array) ($responses->get($type)?->scores ?? []);
        $ghlq = $answers('ghlq');

        $gender = $bc?->gender ?? $profilee->assessmentGender();
        $age = $bc?->age !== null ? (int) $bc->age : BodyCompositionCalculator::age($profilee->dob, Carbon::today());
        $seg = $bc?->segmental;

        $weight = $this->num($bc?->weight_kg);
        $bmi = $this->num($bc?->bmi);
        $hba1c = $this->hba1c($measurement);

        return [
            'meta' => [
                'name' => $profilee->full_name,
                'dob' => $profilee->dob?->toDateString(),
                'age' => $age,
                'gender' => $gender,
                'measurement_date' => $measurement?->measurement_date?->toDateString(),
                'body_composition_date' => $bc?->measurement_date?->toDateString(),
            ],
            'overview' => $this->overview($answers('initial')),
            // Slider scales: documentation/.slider-bar-reference.md (see App\Support\Reports\ReferenceRanges).
            // Rows the reference gives no scale for show the value only.
            'body' => [
                'body_type' => $bc?->body_type,
                'metrics' => [
                    $this->metric('Height', $this->num($bc?->height_cm), 'cm'),
                    $this->metric('Total weight', $weight, 'kg'),
                    $this->metric('Body mass index (BMI)', $bmi, 'kg/m²', 1, R::bmi()),
                    $this->massMetric('fat_mass_kg', 'Fat mass', $this->num($bc?->fat_mass_kg), $customRanges,
                        $weight !== null ? R::fatMassKg($weight, $gender, $age) : null),
                    $this->massMetric('muscle_mass_kg', 'Muscle mass', $this->num($bc?->muscle_mass_kg), $customRanges,
                        $weight !== null ? R::muscleMassKg($weight, $gender, $age) : null),
                    $this->metric('Bone mass', $this->num($bc?->bone_mass_kg), 'kg', 1, null, ['no_scale' => 'The slider reference defines no range for bone mass.']),
                    $this->metric('Fat mass', $this->num($bc?->body_fat_percentage), '%', 1, R::bodyFatPercentage($gender, $age), ['key' => 'fat_percentage']),
                    $this->metric('Muscle mass', $this->num($bc?->muscle_mass_percentage), '%', 1, R::muscleMassPercentage($gender, $age), ['key' => 'muscle_percentage']),
                ],
            ],
            'distribution' => [
                'metrics' => [
                    $this->metric('Skeletal muscle mass', $this->num($bc?->skeletal_muscle_mass_kg), 'kg'),
                    $this->metric('Fat-free mass', $this->num($bc?->fat_free_mass_kg), 'kg'),
                    $this->metric('Fat-free mass index (FFMI)', $this->num($bc?->ffmi), 'kg/m²', 1, R::ffmi($gender)),
                    $this->metric('Hips', $this->num($measurement?->hip_circumference), 'cm'),
                    $this->metric('Waist', $this->num($measurement?->waist_circumference), 'cm', 1, R::waist($gender)),
                    $this->metric('Waist-to-hip ratio', $this->num($measurement?->waist_to_hip_ratio), '', 3, R::waistToHip()),
                    $this->metric('Visceral fat score', $this->num($bc?->visceral_fat_score), '', 0, R::visceralFat()),
                ],
                'physique' => $this->physique($seg?->physique_rating),
            ],
            'segmental' => $this->segmental($seg),
            'water' => [
                'metrics' => [
                    $this->metric('Total body water', $this->num($bc?->total_body_water_kg), 'L'),
                    $this->metric('Total body water', $this->num($bc?->total_body_water_percentage), '%', 1, R::totalBodyWaterPercentage($gender), ['key' => 'tbw_percentage']),
                    $this->metric('Extracellular water (ECW)', $this->num($bc?->extracellular_water_kg), 'L'),
                    $this->metric('Intracellular water (ICW)', $this->num($bc?->intracellular_water_kg), 'L'),
                    $this->metric('ECW : ICW ratio', $this->num($bc?->ecw_icw_ratio), '', 2),
                    $this->metric('ECW : TBW ratio', $this->num($bc?->ecw_tbw_ratio), '', 3),
                    $this->metric('Phase angle', $this->num($bc?->phase_angle), '°', 1, R::phaseAngle($gender)),
                ],
            ],
            'blood_pressure' => [
                'metrics' => [
                    $this->metric('Systolic blood pressure', $this->num($measurement?->systolic_bp), 'mmHg', 0, R::systolic($gender)),
                    $this->metric('Diastolic blood pressure', $this->num($measurement?->diastolic_bp), 'mmHg', 0, R::diastolic($gender)),
                    $this->metric('Mean arterial pressure', $this->num($measurement?->mean_arterial_pressure), 'mmHg', 1, R::meanArterialPressure($gender)),
                    $this->metric('Heart rate', $this->num($measurement?->heart_rate), 'bpm', 0, R::heartRate()),
                ],
                'alert' => (bool) $measurement?->bp_alert_triggered,
            ],
            'lipids' => [
                'metrics' => [
                    $this->metric('Total cholesterol', $this->num($measurement?->cholesterol), 'mmol/L', 2, R::cholesterol()),
                    $this->metric('HDL', $this->num($measurement?->hdl), 'mmol/L', 2, R::hdl()),
                    $this->metric('LDL', $this->num($measurement?->ldl), 'mmol/L', 2, R::ldl()),
                    $this->metric('Cholesterol : HDL ratio', $this->num($measurement?->chol_hdl_ratio), '', 2, R::cholesterolHdlRatio()),
                    $this->metric('LDL : HDL ratio', $this->num($measurement?->ldl_hdl_ratio), '', 2, R::ldlHdlRatio()),
                ],
            ],
            'heart_age' => $this->heartAge($ghlq, $age, $bmi, $this->num($measurement?->chol_hdl_ratio), $this->num($measurement?->systolic_bp)),
            'metabolic_age' => [
                'metrics' => [
                    $this->metric('Chronological age', (float) $age, 'years', 0),
                    $this->metric('Basal metabolic rate (analyser)', $this->num($bc?->basal_metabolic_rate), 'kcal', 0),
                    $this->metric('Tanita calculated BMR', $this->num($bc?->tanita_bmr_kcal), 'kcal', 0),
                    $this->metric('BMR, Mifflin-St Jeor (calculated)', $this->num($bc?->bmr_kcal), 'kcal', 0),
                    $this->metric('BMR, Katch-McArdle (calculated)', $this->num($bc?->bmr_katch_kcal), 'kcal', 0),
                    $this->metric('Metabolic age', $this->num($bc?->metabolic_age), 'years', 0),
                ],
                'difference' => $bc?->metabolic_age_label,
            ],
            'diabetes' => $this->diabetes($age, $gender, $ghlq, $this->num($measurement?->waist_circumference), $bmi, $hba1c, $this->num($measurement?->hba1c_mmol)),
            'behaviours' => $this->behaviours($answers('initial'), $ghlq, $answers('diet'), $answers('gppaq'), $gender),
            'activity' => $this->activity($answers('gppaq'), $scores('gppaq')),
            'diet' => $this->diet($answers('diet'), $scores('diet')),
        ];
    }

    // ---------------------------------------------------------------- metric helpers

    /**
     * @param  array<string, mixed>|null  $range  a ReferenceRanges array
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function metric(string $label, ?float $value, string $unit = '', int $decimals = 1, ?array $range = null, array $extra = []): array
    {
        $classified = ($value !== null && $range) ? R::classify($value, $range) : ['classification' => null, 'status' => null];

        return $extra + [
            'label' => $label,
            'value' => $value,
            'display' => $value === null ? '—' : $this->format($value, $decimals),
            'unit' => $unit,
            'classification' => $classified['classification'],
            'status' => $classified['status'],
            'range' => $range,
            'position' => ($value !== null && $range) ? R::position(! empty($range['round']) ? round($value) : $value, $range) : null,
        ];
    }

    /**
     * Fat mass and muscle mass (kg): the reference scale scaled to the weight, or a clinician-set desirable range.
     * The desirable range is printed beside the value, as in the reference PDF.
     */
    private function massMetric(string $key, string $label, ?float $value, array $custom, ?array $default): array
    {
        $min = $custom[$key]['min'] ?? null;
        $max = $custom[$key]['max'] ?? null;
        $clinician = $min !== null && $max !== null && $min < $max;
        $range = $clinician ? R::customKg($min, $max) : $default;

        $metric = $this->metric($label, $value, 'kg', 1, $range, ['key' => $key, 'editable_range' => true]);
        $metric['range_source'] = $clinician ? 'clinician' : ($default ? 'default' : 'none');
        [$metric['range_min'], $metric['range_max']] = $range['desirable'] ?? [null, null];
        $metric['desirable'] = $range ? $this->format($metric['range_min'], 1).'kg - '.$this->format($metric['range_max'], 1).'kg' : null;

        return $metric;
    }

    /** Section 9: Diabetes UK score (with its slider), HbA1c slider and the per-answer breakdown. */
    private function diabetes(int $age, ?string $gender, array $ghlq, ?float $waist, ?float $bmi, ?float $hba1c, ?float $hba1cMmol): array
    {
        $risk = DiabetesRiskCalculator::calculate($age, $gender, $ghlq, $waist, $bmi);

        return [
            'score' => $this->metric('Diabetes UK Risk Score', $risk['total'] === null ? null : (float) $risk['total'], 'points', 0, R::diabetesRisk()),
            'risk' => $risk,
            'hba1c' => $this->metric('HbA1c', $hba1c, '%', 2, R::hba1c()),
            'hba1c_mmol' => $hba1cMmol,
        ];
    }

    /** HbA1c as a percentage: the stored value, else converted from mmol/mol. */
    private function hba1c(?Measurement $m): ?float
    {
        if ($m === null) {
            return null;
        }
        if ($m->hba1c_percent !== null) {
            return (float) $m->hba1c_percent;
        }

        return $m->hba1c_mmol !== null ? MeasurementCalculator::hba1cPercent((float) $m->hba1c_mmol) : null;
    }

    private function format(float $value, int $decimals): string
    {
        return rtrim(rtrim(number_format($value, $decimals, '.', ''), '0'), '.') ?: '0';
    }

    private function num(mixed $v): ?float
    {
        return ($v === null || $v === '' || ! is_numeric($v)) ? null : (float) $v;
    }

    // ---------------------------------------------------------------- sections

    /** @return array<string, mixed> */
    private function overview(array $initial): array
    {
        $labels = $this->optionLabels('initial');

        return [
            'has_initial' => $initial !== [],
            'interest' => $this->selected($initial['interest'] ?? [], $labels['interest'] ?? []),
            'interest_other' => $initial['interest_other'] ?? null,
            'suffer' => $this->selected($initial['suffer'] ?? [], $labels['suffer'] ?? []),
            'suffer_other' => $initial['suffer_other'] ?? null,
        ];
    }

    /**
     * Physique Rating Chart, codes 11 to 69. A value saved before the chart was introduced (1 to 9) cannot be
     * placed on it, so it is reported as legacy instead of being guessed.
     *
     * @return array{rating: int|null, cell: array|null, legacy: bool, chart: list<list<array>>}
     */
    private function physique(mixed $rating): array
    {
        $rating = $rating === null ? null : (int) $rating;
        $cell = R::physiqueCell($rating);

        return [
            'rating' => $rating,
            'cell' => $cell,
            'legacy' => $rating !== null && $cell === null,
            'chart' => R::physiqueChart(),
        ];
    }

    /** @return array<string, mixed> */
    private function segmental(?Seg $seg): array
    {
        $rows = [];
        foreach (Seg::SEGMENTS as $key => $label) {
            $rows[$key] = [
                'label' => $label,
                'muscle_score' => $this->num($seg?->{"{$key}_muscle_score"}),
                'muscle_mass_kg' => $this->num($seg?->{"{$key}_muscle_mass_kg"}),
                'fat_score' => $this->num($seg?->{"{$key}_fat_score"}),
                'fat_mass_kg' => $this->num($seg?->displayFatMass($key)),
            ];
            // Reference section 8.2: score 2 or more High, -2 or less Low, otherwise Average.
            $rows[$key]['muscle_class'] = R::segmentClass($rows[$key]['muscle_score']);
            $rows[$key]['fat_class'] = R::segmentClass($rows[$key]['fat_score']);
        }
        $available = collect($rows)->contains(fn ($r) => $r['muscle_score'] !== null || $r['muscle_mass_kg'] !== null || $r['fat_score'] !== null || $r['fat_mass_kg'] !== null);

        return ['available' => $available, 'rows' => $rows];
    }

    /** @return array<string, mixed> */
    private function heartAge(array $ghlq, int $age, ?float $bmi, ?float $cholRatio, ?float $systolic): array
    {
        $yes = fn (string $key): bool => ($ghlq[$key] ?? null) === 'yes';

        return [
            'age' => $age,
            'heart_age' => ['label' => 'Heart age', 'note' => self::PROVIDER_NOTE],
            'risk' => ['label' => '10-year cardiovascular risk', 'note' => self::PROVIDER_NOTE],
            'benchmark' => ['label' => 'A healthy person of the same age, sex, and ethnicity would have a cardiovascular risk of', 'note' => self::PROVIDER_NOTE],
            'excluded' => $yes('mh_cardiac_you'),
            'uncontrollable' => [
                ['label' => 'Heart attack, angina, stroke or TIA in first-degree relative below age 60', 'value' => $yes('mh_cardiac_father') || $yes('mh_cardiac_mother')],
                ['label' => 'Previous smoker', 'value' => ($ghlq['smoke'] ?? null) === 'stopped'],
                ['label' => 'Existing diabetes', 'value' => $yes('mh_diabetes_you')],
                ['label' => 'Kidney disease', 'value' => $yes('mh_kidney_you')],
                ['label' => 'Blood pressure treatment', 'value' => $yes('mh_bp_you') && filled($ghlq['mh_bp_you_medication'] ?? null)],
                ['label' => 'Rheumatoid arthritis', 'value' => $yes('mh_rheumatoid_you')],
            ],
            'controllable' => [
                ['label' => 'BMI > 25', 'value' => $bmi === null ? null : $bmi > 25],
                ['label' => 'Cholesterol-to-HDL ratio > 4.0', 'value' => $cholRatio === null ? null : $cholRatio > 4.0],
                ['label' => 'Systolic blood pressure > 120 mmHg', 'value' => $systolic === null ? null : $systolic > 120],
                ['label' => 'Current smoker', 'value' => ($ghlq['smoke'] ?? null) === 'yes'],
            ],
        ];
    }

    /**
     * Plain-language summaries from the GHLQ and related answers. Each entry: key, label, lines (list of sentences).
     *
     * @return array<string, mixed>
     */
    private function behaviours(array $initial, array $g, array $diet, array $gppaq, ?string $gender): array
    {
        $ghlq = $this->optionLabels('ghlq');
        $label = fn (string $q, ?string $v) => $v === null ? null : ($ghlq[$q][$v] ?? $v);
        $lower = fn (?string $s) => $s === null ? null : mb_strtolower($s);
        $yes = fn (string $k): ?bool => isset($g[$k]) ? $g[$k] === 'yes' : null;

        $healthLine = isset($g['general_health'])
            ? 'Over the past month you described your health as being '.$lower($label('general_health', $g['general_health'])).'.'
            : null;

        $sleep = array_filter([
            isset($g['sleep_quality']) ? 'Over the past month you described your sleep quality as '.$lower($label('sleep_quality', $g['sleep_quality'])).'.' : null,
            filled($g['sleep_quality_reason'] ?? null) ? 'Reason given: '.$g['sleep_quality_reason'] : null,
            ($g['sleep_factors'] ?? []) ? 'Contributing factors: '.implode(', ', array_map(fn ($f) => $lower($label('sleep_factors', $f)), (array) $g['sleep_factors'])).'.' : null,
        ]);

        $smoking = match ($g['smoke'] ?? null) {
            'yes' => ['You are a current smoker'.(isset($g['cigarettes_per_day']) ? ", smoking {$g['cigarettes_per_day']} cigarettes per day" : '').'.'],
            'stopped' => ['You are a previous smoker.'],
            'never' => ['You have never smoked.'],
            default => [],
        };

        $yn = fn (string $key, string $yesText, string $noText): array => $yes($key) === null ? [] : [$yes($key) ? $yesText : $noText];

        // Known conditions come from the Initial questionnaire; long-term conditions from the medical history.
        $known = $this->selected($initial['suffer'] ?? [], $this->optionLabels('initial')['suffer'] ?? []);
        if (filled($initial['suffer_other'] ?? null)) {
            $known[] = $initial['suffer_other'];
        }

        $conditions = [];
        $medication = [];
        foreach ($this->medicalHistoryLabels() as $key => $text) {
            if (($g[$key] ?? null) !== 'yes' || ! str_ends_with($key, '_you')) {
                continue;
            }
            $conditions[] = $text;
            if (filled($g["{$key}_medication"] ?? null)) {
                $medication[] = "{$text}: {$g["{$key}_medication"]}";
            }
        }
        if (($g['mh_other_long_term'] ?? null) === 'yes') {
            $conditions[] = 'Other long-term condition (details not recorded)';
        }
        if (($g['regular_treatments'] ?? null) === 'yes') {
            $medication[] = 'Regular oral or injectable treatments reported (details not recorded)';
        }

        $points = array_values(array_filter([
            $g['general_health_reason'] ?? null ? 'Health: '.$g['general_health_reason'] : null,
            $g['goal_health_issues_detail'] ?? null ? 'Health issue to improve: '.$g['goal_health_issues_detail'] : null,
            $initial['interest_other'] ?? null ? 'Interest: '.$initial['interest_other'] : null,
            $diet['q27'] ?? null ? 'Diet: '.$diet['q27'] : null,
            $gppaq['barriers'] ?? null ? 'Activity: '.$gppaq['barriers'] : null,
        ]));

        $menopause = $gender === 'Female' || ($g['gender_at_birth'] ?? null) === 'Female'
            ? array_filter([
                isset($g['post_menopause']) ? ($g['post_menopause'] === 'yes' ? 'You consider yourself post-menopause.' : 'You do not consider yourself post-menopause.') : null,
                isset($g['menopause_issues']) ? match ($g['menopause_issues']) {
                    'yes' => 'You are experiencing menopause-related issues.', 'no' => 'You are not experiencing menopause-related issues.', default => 'Menopause-related issues are not applicable.'
                } : null,
            ])
            : ['Not applicable.'];

        $items = [
            ['key' => 'general_health', 'label' => 'General health', 'lines' => array_filter([$healthLine, filled($g['general_health_reason'] ?? null) ? 'Reason given: '.$g['general_health_reason'] : null])],
            ['key' => 'known_issues', 'label' => 'Known health issues', 'lines' => $known ?: ['None']],
            ['key' => 'conditions', 'label' => 'Long-term medical conditions', 'lines' => $conditions ?: ['None']],
            ['key' => 'medication', 'label' => 'Current medication', 'lines' => $medication ?: ['None']],
            ['key' => 'notes', 'label' => 'Other points of note', 'lines' => $points ?: ['None']],
            ['key' => 'sleep', 'label' => 'Sleep', 'lines' => $sleep],
            ['key' => 'alcohol', 'label' => 'Alcohol', 'lines' => $yn('alcohol', 'You reported that you drink alcohol.', 'You reported that you do not drink alcohol.')],
            ['key' => 'smoking', 'label' => 'Smoking', 'lines' => $smoking],
            ['key' => 'stress_work', 'label' => 'Stress at work', 'lines' => $yn('stress_work', 'You frequently suffer stress at work.', 'You do not frequently suffer stress at work.')],
            ['key' => 'stress_home', 'label' => 'Stress outside work', 'lines' => $yn('stress_home', 'You frequently suffer stress outside work or at home.', 'You do not frequently suffer stress outside work or at home.')],
            ['key' => 'isolation', 'label' => 'Isolation & loneliness', 'lines' => $yn('isolated', 'You often feel isolated or lonely.', 'You do not often feel isolated or lonely.')],
            ['key' => 'vaping', 'label' => 'Vaping', 'lines' => $yn('vape', 'You reported that you vape.', 'You reported that you do not vape.')],
            ['key' => 'menopause', 'label' => 'Menopause', 'lines' => array_values($menopause)],
            ['key' => 'supplements', 'label' => 'Dietary supplements', 'lines' => $yn('supplements', 'You reported taking dietary supplements (details not recorded).', 'You reported that you do not take dietary supplements.')],
        ];

        foreach ($items as &$item) {
            $item['lines'] = array_values($item['lines']) ?: ['No information recorded.'];
        }

        return ['items' => $items];
    }

    /** @return array<string, mixed> */
    private function activity(array $a, array $scores): array
    {
        $labels = $this->optionLabels('gppaq');
        $label = fn (string $q) => isset($a[$q]) ? ($labels[$q][$a[$q]] ?? $a[$q]) : '—';
        $pai = $scores['pai'] ?? null;

        return [
            'items' => [
                ['label' => 'Physical exercise (hrs/week)', 'display' => $label('gym_hours')],
                ['label' => 'Cycling (hrs/week)', 'display' => $label('cycling_hours')],
                ['label' => 'Walking (hrs/week)', 'display' => $label('walking_hours')],
                ['label' => 'Walking pace', 'display' => $label('walking_pace')],
                ['label' => 'Occupation', 'display' => filled($a['occupation'] ?? null) ? $a['occupation'] : '—'],
                ['label' => 'Housework / childcare (hrs/week)', 'display' => $label('housework_hours')],
                ['label' => 'Gardening / DIY (hrs/week)', 'display' => $label('gardening_hours')],
            ],
            // S26: the category is placed in the centre of its cell; the value shown is the category name.
            'pai' => array_merge(
                $this->metric('Physical Activity Index', $pai ? R::PAI_POSITION[$pai] ?? null : null, '', 1, R::physicalActivityIndex()),
                ['display' => $pai ?? '—']
            ),
            // S27, formula from the reference (marked there as inferred, to be confirmed clinically).
            'lifestyle' => $this->metric('Lifestyle Activity Score', ($l = app(QuestionnaireService::class)->lifestyleActivityScore($a)) === null ? null : (float) $l, 'of 12', 0, R::lifestyleActivity()),
        ];
    }

    /**
     * S22 to S24. The sliders use diet points (sums), as the reference defines them; the Diet questionnaire tab
     * keeps showing the stored averages.
     *
     * @return array<string, mixed>
     */
    private function diet(array $answers, array $scores): array
    {
        $points = $answers ? app(QuestionnaireService::class)->dietPoints($answers) : null;
        $metric = fn (string $label, string $key) => $this->metric($label, $points ? (float) $points[$key] : null, 'points', 0, R::diet($key));

        $responses = [];
        foreach (QuestionnaireDefinitions::get('diet')['sections'][0]['questions'] as $q) {
            $value = $answers[$q['key']] ?? null;
            if ($q['type'] === 'checkbox') {
                $chosen = collect($q['options'])->filter(fn ($o) => in_array($o['value'], (array) $value, true))->pluck('label')->all();
                $display = $chosen ? implode(', ', $chosen) : '—';
            } elseif (in_array($q['type'], ['radio', 'select'], true)) {
                $display = collect($q['options'])->firstWhere('value', (string) $value)['label'] ?? '—';
            } else {
                $display = filled($value) ? (string) $value : '—';
            }
            $responses[] = ['question' => $q['label'], 'answer' => $display];
        }

        return [
            'answered' => isset($scores['answered']),
            'metrics' => [
                $metric('Diet score', 'diet'),
                $metric('Inflammatory diet score', 'inflammation'),
                $metric('Carbohydrate diet score', 'carbohydrate'),
            ],
            'points' => $points,
            'averages' => $scores ? ['diet' => $scores['diet'] ?? null, 'carbohydrate' => $scores['carbohydrate'] ?? null, 'inflammation' => $scores['inflammation'] ?? null] : null,
            'responses' => $responses,
        ];
    }

    // ---------------------------------------------------------------- questionnaire labels

    /** @return array<string, array<string, string>> question key => option value => label */
    private function optionLabels(string $type): array
    {
        $out = [];
        foreach (QuestionnaireDefinitions::get($type)['sections'] as $section) {
            foreach ($section['questions'] as $q) {
                if (isset($q['options'])) {
                    $out[$q['key']] = array_column($q['options'], 'label', 'value');
                }
            }
        }

        return $out;
    }

    /** @return list<string> */
    private function selected(mixed $values, array $labels): array
    {
        return array_values(array_filter(array_map(fn ($v) => $v === 'other' ? null : ($labels[$v] ?? null), (array) $values)));
    }

    /** Medical history question key => condition name (the "— You" suffix removed). */
    private function medicalHistoryLabels(): array
    {
        $out = [];
        foreach (QuestionnaireDefinitions::get('ghlq')['sections'][1]['questions'] as $q) {
            if (str_starts_with($q['key'], 'mh_') && $q['type'] === 'radio') {
                $out[$q['key']] = trim(preg_replace('/\s+—\s+.*$/u', '', $q['label']));
            }
        }

        return $out;
    }
}
