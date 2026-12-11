<?php

namespace App\Services;

use App\Models\BodyComposition;
use App\Models\BodyCompositionSegmental;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Support\EssentialReport\Choices;
use App\Support\Reports\ReferenceRanges;

/**
 * Single place that turns internal assessment data into the Essential+ Report API request.
 * Only raw inputs are sent; every calculated value (BMI, scores, ratios, ...) is left to the provider.
 *
 * Source of each block: Profilee Information -> patient, Measurement -> measurements,
 * Body Composition -> body_composition, Questionnaire responses -> questionnaires.
 * When the provider changes its payload, change this class and App\Support\EssentialReport\Choices / Rules.
 */
class EssentialReportPayloadMapper
{
    /** @var list<string> things that could not be sent, shown to the user and kept on the report */
    private array $notes = [];

    public static function patientReference(Profilee $profilee): string
    {
        return config('essential-report.reference_prefix').str_pad((string) $profilee->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{payload: array<string, mixed>, notes: list<string>}
     */
    public function map(Profilee $profilee, ?Measurement $measurement = null, ?BodyComposition $bodyComposition = null): array
    {
        $this->notes = [];

        // A report names the records it was built from; otherwise the latest of each is used.
        $measurement ??= $profilee->latestMeasurement();
        $bodyComposition ??= $profilee->latestBodyComposition();
        $responses = $profilee->questionnaireResponses()->get()->keyBy('type');

        $questionnaires = [
            'ghlq' => $this->ghlq((array) ($responses->get('ghlq')?->answers ?? []), $profilee),
            'gppaq' => ['answers' => $this->gppaq((array) ($responses->get('gppaq')?->answers ?? []))],
            'diet' => ['answers' => $this->diet((array) ($responses->get('diet')?->answers ?? []))],
        ];

        $initial = $this->initial((array) ($responses->get('initial')?->answers ?? []));
        if ($initial !== null) {
            $questionnaires['initial'] = $initial;
        }

        return [
            'payload' => [
                'patient_reference' => self::patientReference($profilee),
                'measurement_date' => $bodyComposition?->measurement_date?->toDateString(),
                'patient' => [
                    'dob' => $profilee->dob?->toDateString(),
                    'gender' => $profilee->gender,
                ],
                'measurements' => $measurement ? $this->measurements($measurement) : [],
                'body_composition' => $bodyComposition ? $this->bodyComposition($bodyComposition) : [],
                'questionnaires' => $questionnaires,
            ],
            'notes' => $this->notes,
        ];
    }

    // ---------------------------------------------------------------- measurements

    /** @return array<string, mixed> */
    private function measurements(Measurement $m): array
    {
        $data = [
            'waist_circumference' => $this->float($m->waist_circumference),
            'hip_circumference' => $this->float($m->hip_circumference),
            'systolic_bp' => $this->int($m->systolic_bp),
            'diastolic_bp' => $this->int($m->diastolic_bp),
            'heart_rate' => $this->int($m->heart_rate),
            'cholesterol' => $this->float($m->cholesterol),
            'hdl' => $this->float($m->hdl),
            'ldl' => $this->float($m->ldl),
            'triglycerides' => $this->float($m->triglycerides),
            'height_cm' => $this->float($m->height_cm),
            'type_of_exercise' => $this->text($m->type_of_exercise),
            'body_analyser_comments' => $this->text($m->body_analyser_comments),
            'blood_pressure_comments' => $this->text($m->blood_pressure_comments),
            'cardiac_risk_assessment' => $this->text($m->cardiac_risk_assessment),
            'clinical_measures_taken_by' => $this->text($m->clinical_measures_taken_by),
        ];

        // The provider converts mmol/mol to %, so the percentage is sent only when mmol/mol is missing.
        $mmol = $this->float($m->hba1c_mmol);
        if ($mmol !== null) {
            $data['hba1c_mmol'] = $mmol;
        } else {
            $data['hba1c_percent'] = $this->float($m->hba1c_percent);
        }

        $data = array_filter($data, fn ($v) => $v !== null);

        return $data + [
            'electrical_implant' => (bool) $m->electrical_implant,
            'exercised_this_morning' => (bool) $m->exercised_this_morning,
            'patient_advised' => (bool) $m->patient_advised,
        ];
    }

    // ------------------------------------------------------------ body composition

    /** @return array<string, mixed> */
    private function bodyComposition(BodyComposition $bc): array
    {
        $data = [
            'height_cm' => $this->float($bc->height_cm),
            'weight_kg' => $this->float($bc->weight_kg),
            'body_type' => $bc->body_type,
            'body_fat_percentage' => $this->float($bc->body_fat_percentage),
            'muscle_mass_kg' => $this->float($bc->muscle_mass_kg),
            'bone_mass_kg' => $this->float($bc->bone_mass_kg),
            'visceral_fat_score' => $this->int($bc->visceral_fat_score),
            'extracellular_water_kg' => $this->float($bc->extracellular_water_kg),
            'phase_angle' => $this->float($bc->phase_angle),
            'metabolic_age' => $this->int($bc->metabolic_age),
            // The provider's "basal_metabolic_rate" is the analyser's value; fall back to the other device BMR field.
            'basal_metabolic_rate' => $this->int($bc->basal_metabolic_rate) ?? $this->int($bc->tanita_bmr_kcal),
            'lean_body_mass_kg' => $this->float($bc->lean_body_mass_kg),
            'tanita_bmr_kcal' => $this->int($bc->tanita_bmr_kcal),
            'tanita_bmr_kj' => $this->int($bc->tanita_bmr_kj),
            // Only a Physique Rating Chart code (11-69); a value saved on the old 1-9 scale would mean something else.
            'physique_rating' => ReferenceRanges::isPhysiqueCode($bc->segmental?->physique_rating)
                ? $this->int($bc->segmental->physique_rating) : null,
        ];

        $data = array_filter($data, fn ($v) => $v !== null);

        $segmental = $this->segmental($bc->segmental);
        if ($segmental) {
            $data['segmental'] = $segmental;
        }

        return $data;
    }

    /** @return array<string, array<string, float>> */
    private function segmental(?BodyCompositionSegmental $seg): array
    {
        if (! $seg) {
            return [];
        }

        $out = [];
        foreach (Choices::SEGMENTS as $segment) {
            $values = array_filter([
                'muscle_score' => $this->float($seg->{"{$segment}_muscle_score"}),
                'muscle_mass_kg' => $this->float($seg->{"{$segment}_muscle_mass_kg"}),
                'fat_score' => $this->float($seg->{"{$segment}_fat_score"}),
                'fat_mass_kg' => $this->float($seg->{"{$segment}_fat_mass_kg"}),
            ], fn ($v) => $v !== null);

            if ($values) {
                $out[$segment] = $values;
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------- questionnaires

    /** @return array<string, mixed> */
    private function ghlq(array $a, Profilee $profilee): array
    {
        $out = [
            'ethnic_group' => isset($a['ethnic_group']) ? (Choices::ETHNIC_GROUP_SPELLING[$a['ethnic_group']] ?? $a['ethnic_group']) : null,
            'smoke_status' => Choices::SMOKE_STATUS[$a['smoke'] ?? ''] ?? null,
            'cigarettes_per_day' => ($a['smoke'] ?? null) === 'yes' ? $this->int($a['cigarettes_per_day'] ?? null) : null,
            'drink_alcohol' => $this->bool($a['alcohol'] ?? null),
            'general_health' => Choices::HEALTH_SCALE[$a['general_health'] ?? ''] ?? null,
            'general_health_reason' => $this->text($a['general_health_reason'] ?? null),
            'sleep_quality' => Choices::HEALTH_SCALE[$a['sleep_quality'] ?? ''] ?? null,
            'sleep_reason' => $this->text($a['sleep_quality_reason'] ?? null),
            'gender_at_birth' => in_array($a['gender_at_birth'] ?? null, ['Male', 'Female'], true) ? $a['gender_at_birth'] : null,
            'post_menopause' => $this->bool($a['post_menopause'] ?? null),
            'registered_with_gp' => $this->bool($a['gp_registered'] ?? null),
            'vape' => $this->bool($a['vape'] ?? null),
            'stress_at_work' => $this->bool($a['stress_work'] ?? null),
            'stress_outside_work' => $this->bool($a['stress_home'] ?? null),
            'isolated_lonely' => $this->bool($a['isolated'] ?? null),
            'regular_treatments' => $this->bool($a['regular_treatments'] ?? null),
            'dietary_supplements' => $this->bool($a['supplements'] ?? null),
            'other_condition' => $this->bool($a['mh_other_long_term'] ?? null),
            'menopause_issues' => Choices::MENOPAUSE_ISSUES[$a['menopause_issues'] ?? ''] ?? null,
            'goal_health_issue' => $this->text($a['goal_health_issues_detail'] ?? null),
            'goal_weight_change' => isset($a['goal_weight_change_kg']) ? (string) $a['goal_weight_change_kg'] : null,
        ];

        // The provider accepts a single sleep factor; the questionnaire allows several.
        $factors = array_values(array_filter((array) ($a['sleep_factors'] ?? []), fn ($f) => isset(Choices::SLEEP_FACTORS[$f])));
        if ($factors) {
            $out['sleep_factor'] = Choices::SLEEP_FACTORS[$factors[0]];
            if (count($factors) > 1) {
                $this->notes[] = 'GHLQ: the provider accepts one sleep contributing factor, so only "'.Choices::SLEEP_FACTORS[$factors[0]].'" was sent ('.count($factors).' were selected).';
            }
        }

        $goals = array_map('intval', array_filter((array) ($a['goals'] ?? []), fn ($rank) => filled($rank)));
        if ($goals) {
            $out['goals'] = $goals;
        }

        $out['medical_history'] = $this->medicalHistory($a);

        return array_filter($out, fn ($v) => $v !== null);
    }

    /** @return array<string, array<string, string>> */
    private function medicalHistory(array $a): array
    {
        $rows = [];
        foreach (Choices::MEDICAL_HISTORY as $key => $row) {
            if (! isset($a[$key])) {
                continue;
            }
            $entry = ['status' => $a[$key]];
            if (str_ends_with($row, '_you') && $a[$key] === 'yes') {
                foreach (['medication' => "{$key}_medication", 'lifestyle' => "{$key}_lifestyle_change", 'psychological' => "{$key}_psychological_interventions"] as $apiKey => $source) {
                    if ($value = $this->text($a[$source] ?? null)) {
                        $entry[$apiKey] = $value;
                    }
                }
            }
            $rows[$row] = $entry;
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function gppaq(array $a): array
    {
        $out = [];
        foreach (Choices::GPPAQ_FIELDS as $field => $number) {
            if (! isset($a[$field]) || $a[$field] === '') {
                continue;
            }
            $out[(string) $number] = isset(Choices::GPPAQ[$number])
                ? (Choices::GPPAQ[$number][(int) $a[$field]] ?? null)
                : (string) $a[$field];
        }

        return array_filter($out, fn ($v) => $v !== null);
    }

    /** @return array<string, mixed> */
    private function diet(array $a): array
    {
        $out = [];
        for ($n = 1; $n <= 27; $n++) {
            $value = $a["q{$n}"] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            if (in_array($n, Choices::DIET_TEXT, true)) {
                $out[(string) $n] = (string) $value;
            } elseif (in_array($n, Choices::DIET_MULTI, true)) {
                $out[(string) $n] = array_values(array_filter(array_map(
                    fn ($position) => Choices::DIET[$n][(int) $position] ?? null,
                    (array) $value
                )));
            } else {
                $out[(string) $n] = Choices::DIET[$n][(int) $value] ?? null;
            }
        }

        return array_filter($out, fn ($v) => $v !== null);
    }

    /** The Initial questionnaire is optional for the provider; it is sent only when it can be sent in full. */
    private function initial(array $a): ?array
    {
        $interest = $this->choices($a['interest'] ?? [], Choices::INITIAL_INTEREST);
        $suffer = $this->choices($a['suffer'] ?? [], Choices::INITIAL_SUFFER);

        if ((array) ($a['interest'] ?? []) === [] && (array) ($a['suffer'] ?? []) === []) {
            return null; // not completed
        }

        $dropped = array_filter(array_merge((array) ($a['interest'] ?? []), (array) ($a['suffer'] ?? [])), fn ($v) => $v === 'other');
        if ($dropped) {
            $this->notes[] = 'Initial questionnaire: the "Other" choices (and their free text) have no equivalent in the provider\'s list and were not sent.';
        }

        if (! $interest || ! $suffer) {
            $this->notes[] = 'Initial questionnaire was not sent: the provider requires at least one answer to both questions ("Why are you interested" and "Do you suffer from").';

            return null;
        }

        return ['answers' => ['1' => $interest, '2' => $suffer]];
    }

    /** @return list<string> */
    private function choices(mixed $selected, array $map): array
    {
        return array_values(array_filter(array_map(fn ($v) => $map[$v] ?? null, (array) $selected)));
    }

    // ---------------------------------------------------------------------- helpers

    private function float(mixed $v): ?float
    {
        return ($v === null || $v === '' || ! is_numeric($v)) ? null : (float) $v;
    }

    private function int(mixed $v): ?int
    {
        return ($v === null || $v === '' || ! is_numeric($v)) ? null : (int) round((float) $v);
    }

    private function bool(mixed $v): ?bool
    {
        return match ($v) {
            'yes', true => true,
            'no', false => false,
            default => null,
        };
    }

    private function text(mixed $v): ?string
    {
        $v = is_string($v) ? trim($v) : null;

        return $v === '' ? null : $v;
    }
}
