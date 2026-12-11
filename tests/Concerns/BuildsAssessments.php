<?php

namespace Tests\Concerns;

use App\Models\Profilee;
use App\Models\User;
use App\Services\QuestionnaireService;
use App\Support\Questionnaires\QuestionnaireDefinitions;

/**
 * Builds a profilee through the real endpoints so tests exercise the same path as the UI.
 */
trait BuildsAssessments
{
    protected function newProfilee(array $attrs = []): Profilee
    {
        return Profilee::factory()->create($attrs + ['dob' => '1990-05-14', 'gender' => 'Male']);
    }

    /** Valid answers generated from the questionnaire definition (first option of every question). */
    protected function validAnswers(string $type, array $override = []): array
    {
        $service = new QuestionnaireService;
        $answers = [];

        foreach ($service->questions($service->definition($type)) as $q) {
            if (! $service->isVisible($q, $answers)) {
                continue;
            }
            $value = match ($q['type']) {
                'radio', 'select' => $q['options'][0]['value'],
                'checkbox' => [$q['options'][0]['value']],
                'number' => (string) ($q['min'] ?? 1),
                'rank' => collect($q['options'])->take(3)->values()->mapWithKeys(fn ($o, $i) => [$o['value'] => (string) ($i + 1)])->all(),
                default => 'text',
            };
            data_set($answers, $q['key'], $value);
        }

        return array_merge($answers, $override);
    }

    protected function completeQuestionnaires(User $user, Profilee $profilee, array $overrides = [], array $skip = []): void
    {
        foreach (array_keys(QuestionnaireDefinitions::TYPES) as $type) {
            if (in_array($type, $skip, true)) {
                continue;
            }
            $this->actingAs($user)
                ->post(route('profilee.questionnaire.store', [$profilee, $type]), ['answers' => $this->validAnswers($type, $overrides[$type] ?? [])])
                ->assertSessionHasNoErrors();
        }
    }

    /** Everything the provider requires. */
    protected function fullMeasurement(array $overrides = []): array
    {
        return $overrides + [
            'measurement_date' => '2026-05-14', 'height_cm' => 180, 'weight_kg' => 80,
            'waist_circumference' => 90, 'hip_circumference' => 100,
            'systolic_bp' => 125, 'diastolic_bp' => 80, 'heart_rate' => 62,
            'hba1c_mmol' => 36, 'cholesterol' => 5, 'hdl' => 1.25, 'ldl' => 3,
            'clinical_measures_taken_by' => 'Jane Smith',
        ];
    }

    protected function fullBodyComposition(array $overrides = []): array
    {
        return $overrides + [
            'measurement_date' => '2026-05-14', 'height_cm' => 180, 'weight_kg' => 80, 'body_type' => 'Normal',
            'body_fat_percentage' => 20, 'muscle_mass_kg' => 36, 'bone_mass_kg' => 3.1, 'visceral_fat_score' => 5,
            'extracellular_water_kg' => 15, 'phase_angle' => 6.2, 'metabolic_age' => 30, 'basal_metabolic_rate' => 1800,
            'left_arm_muscle_score' => 1, 'left_arm_muscle_mass_kg' => 2.5, 'left_arm_fat_score' => 0, 'left_arm_fat_mass_kg' => 0.6,
            'physique_rating' => 45,
        ];
    }

    /** A profilee with every section complete and every provider-required field present. */
    protected function reportReadyProfilee(User $user, array $measurement = [], array $bodyComposition = [], array $questionnaireOverrides = []): Profilee
    {
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($user, $profilee, $questionnaireOverrides);

        $this->actingAs($user)->post(route('profilee.measurement.store', $profilee), $this->fullMeasurement($measurement))->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('profilee.body-composition.store', $profilee), $this->fullBodyComposition($bodyComposition))->assertSessionHasNoErrors();

        return $profilee->fresh();
    }
}
