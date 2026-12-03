<?php

namespace App\Support\EssentialReport;

use Illuminate\Validation\Rule;

/**
 * Validation rules from the provider's guide (section 4). The same rules run locally before any request
 * is sent, so problems are reported in application terms instead of after a failed (and logged) API call.
 */
class Rules
{
    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        $num = fn (float $min, float $max, bool $required = true) => [$required ? 'required' : 'nullable', 'numeric', "between:{$min},{$max}"];
        $int = fn (int $min, int $max, bool $required = true) => [$required ? 'required' : 'nullable', 'integer', "between:{$min},{$max}"];
        $text = fn (int $max = 2000) => ['nullable', 'string', "max:{$max}"];

        $rules = [
            'patient_reference' => ['required', 'string', 'max:255'],
            'measurement_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'patient' => ['required', 'array'],
            'patient.dob' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'patient.gender' => ['required', Rule::in(['Male', 'Female'])],

            'measurements' => ['required', 'array'],
            'measurements.waist_circumference' => $num(30, 250),
            'measurements.hip_circumference' => $num(30, 250),
            'measurements.systolic_bp' => $int(50, 300),
            'measurements.diastolic_bp' => $int(30, 200),
            'measurements.heart_rate' => $int(20, 250),
            'measurements.hba1c_percent' => ['required_without:measurements.hba1c_mmol', 'nullable', 'numeric', 'between:2,20'],
            'measurements.hba1c_mmol' => ['required_without:measurements.hba1c_percent', 'nullable', 'numeric', 'between:10,200'],
            'measurements.cholesterol' => $num(0.5, 20),
            'measurements.hdl' => $num(0.1, 6),
            'measurements.ldl' => $num(0.1, 15),
            'measurements.triglycerides' => $num(0.1, 30, false),
            'measurements.height_cm' => $num(50, 250, false),
            'measurements.electrical_implant' => ['nullable', 'boolean'],
            'measurements.exercised_this_morning' => ['nullable', 'boolean'],
            'measurements.patient_advised' => ['nullable', 'boolean'],
            'measurements.type_of_exercise' => $text(),
            'measurements.body_analyser_comments' => $text(),
            'measurements.blood_pressure_comments' => $text(),
            'measurements.cardiac_risk_assessment' => $text(),
            'measurements.clinical_measures_taken_by' => $text(255),

            'body_composition' => ['required', 'array'],
            'body_composition.height_cm' => $num(50, 250),
            'body_composition.weight_kg' => $num(20, 350),
            'body_composition.body_type' => ['required', Rule::in(['Normal', 'Athletic'])],
            'body_composition.body_fat_percentage' => $num(3, 75),
            'body_composition.muscle_mass_kg' => $num(10, 100),
            'body_composition.bone_mass_kg' => $num(0.5, 5),
            'body_composition.visceral_fat_score' => $int(1, 59),
            'body_composition.extracellular_water_kg' => $num(5, 30),
            'body_composition.phase_angle' => $num(1, 15),
            'body_composition.metabolic_age' => $int(1, 120),
            'body_composition.basal_metabolic_rate' => $int(500, 6000),
            'body_composition.intracellular_water_kg' => $num(10, 50, false),
            'body_composition.lean_body_mass_kg' => $num(15, 150, false),
            'body_composition.tanita_bmr_kcal' => $int(500, 6000, false),
            'body_composition.tanita_bmr_kj' => $int(2000, 25000, false),
            'body_composition.physique_rating' => $int(1, 69, false),
            'body_composition.device_model' => $text(100),
            'body_composition.segmental' => ['nullable', 'array'],

            'questionnaires' => ['required', 'array'],

            'questionnaires.ghlq' => ['required', 'array'],
            'questionnaires.ghlq.ethnic_group' => ['required', Rule::in(Choices::ETHNIC_GROUPS)],
            'questionnaires.ghlq.smoke_status' => ['required', Rule::in(array_values(Choices::SMOKE_STATUS))],
            'questionnaires.ghlq.cigarettes_per_day' => ['required_if:questionnaires.ghlq.smoke_status,Yes', 'nullable', 'integer', 'between:0,100'],
            'questionnaires.ghlq.drink_alcohol' => ['required', 'boolean'],
            'questionnaires.ghlq.general_health' => ['required', Rule::in(array_values(Choices::HEALTH_SCALE))],
            'questionnaires.ghlq.general_health_reason' => ['required_if:questionnaires.ghlq.general_health,Fairly Poor,Poor', 'nullable', 'string', 'max:2000'],
            'questionnaires.ghlq.sleep_quality' => ['required', Rule::in(array_values(Choices::HEALTH_SCALE))],
            'questionnaires.ghlq.sleep_reason' => ['required_if:questionnaires.ghlq.sleep_quality,Fairly Poor,Poor', 'nullable', 'string', 'max:2000'],
            'questionnaires.ghlq.sleep_factor' => ['nullable', Rule::in(array_values(Choices::SLEEP_FACTORS))],
            'questionnaires.ghlq.gender_at_birth' => ['nullable', Rule::in(['Male', 'Female'])],
            'questionnaires.ghlq.menopause_issues' => ['nullable', Rule::in(array_values(Choices::MENOPAUSE_ISSUES))],
            'questionnaires.ghlq.goal_health_issue' => $text(),
            'questionnaires.ghlq.goal_weight_change' => $text(),
            'questionnaires.ghlq.goals' => ['nullable', 'array'],
            'questionnaires.ghlq.goals.*' => ['in:1,2,3'],
            'questionnaires.ghlq.medical_history' => ['required', 'array'],

            'questionnaires.gppaq' => ['required', 'array'],
            'questionnaires.gppaq.answers' => ['required', 'array'],
            'questionnaires.gppaq.answers.1' => $text(),
            'questionnaires.gppaq.answers.10' => $text(),

            'questionnaires.diet' => ['required', 'array'],
            'questionnaires.diet.answers' => ['required', 'array'],
            'questionnaires.diet.answers.16' => $text(),
            'questionnaires.diet.answers.27' => $text(),

            'questionnaires.initial' => ['nullable', 'array'],
            'questionnaires.initial.answers' => ['required_with:questionnaires.initial', 'array'],
            'questionnaires.initial.answers.1' => ['required_with:questionnaires.initial', 'array', 'min:1'],
            'questionnaires.initial.answers.1.*' => [Rule::in(array_values(array_filter(Choices::INITIAL_INTEREST)))],
            'questionnaires.initial.answers.2' => ['required_with:questionnaires.initial', 'array', 'min:1'],
            'questionnaires.initial.answers.2.*' => [Rule::in(array_values(array_filter(Choices::INITIAL_SUFFER)))],
        ];

        foreach (Choices::GPPAQ as $number => $choices) {
            $rules["questionnaires.gppaq.answers.{$number}"] = ['required', 'string', Rule::in($choices)];
        }

        foreach (Choices::DIET as $number => $choices) {
            if (in_array($number, Choices::DIET_MULTI, true)) {
                $rules["questionnaires.diet.answers.{$number}"] = ['required', 'array', 'min:1'];
                $rules["questionnaires.diet.answers.{$number}.*"] = [Rule::in($choices)];
            } else {
                $rules["questionnaires.diet.answers.{$number}"] = ['required', 'string', Rule::in($choices)];
            }
        }

        // Medical history rows. The two rows that drive Diabetes Risk are required and cannot be "dont_know".
        foreach (Choices::MEDICAL_HISTORY as $row) {
            $required = in_array($row, Choices::MEDICAL_HISTORY_YES_NO_ONLY, true);
            $rules["questionnaires.ghlq.medical_history.{$row}"] = [$required ? 'required' : 'nullable', 'array'];
            $rules["questionnaires.ghlq.medical_history.{$row}.status"] = [
                $required ? 'required' : 'nullable',
                Rule::in($required ? ['yes', 'no'] : ['yes', 'no', 'dont_know']),
            ];
            foreach (['medication', 'lifestyle', 'psychological'] as $follow) {
                $rules["questionnaires.ghlq.medical_history.{$row}.{$follow}"] = $text();
            }
        }

        foreach (Choices::SEGMENTS as $segment) {
            $rules["body_composition.segmental.{$segment}"] = ['nullable', 'array'];
            $rules["body_composition.segmental.{$segment}.muscle_score"] = $num(-4, 4, false);
            $rules["body_composition.segmental.{$segment}.muscle_mass_kg"] = $num(0, 100, false);
            $rules["body_composition.segmental.{$segment}.fat_score"] = $num(-4, 4, false);
            $rules["body_composition.segmental.{$segment}.fat_mass_kg"] = $num(0, 100, false);
        }

        return $rules;
    }

    /**
     * Friendly names for validation messages and the section each payload path belongs to.
     *
     * @return array{0: string, 1: string} [section, field label]
     */
    public static function describe(string $path): array
    {
        $parts = explode('.', $path);

        if ($parts[0] === 'measurements') {
            return ['Measurement', self::label(self::MEASUREMENT_LABELS, $parts[1] ?? '')];
        }
        if ($parts[0] === 'body_composition') {
            if (($parts[1] ?? '') === 'segmental') {
                return ['Body Composition', 'Segmental '.str_replace('_', ' ', $parts[2] ?? '').' '.str_replace('_', ' ', $parts[3] ?? '')];
            }

            return ['Body Composition', self::label(self::BODY_COMPOSITION_LABELS, $parts[1] ?? '')];
        }
        if ($parts[0] === 'questionnaires') {
            $name = [
                'ghlq' => 'General Health & Lifestyle Questionnaire (GHLQ)',
                'gppaq' => 'Physical Activity Questionnaire (GPPAQ)',
                'diet' => 'Diet Questionnaire',
                'initial' => 'Initial Questionnaire',
            ][$parts[1] ?? ''] ?? 'Questionnaires';

            if (in_array($parts[1] ?? '', ['gppaq', 'diet', 'initial'], true) && isset($parts[3])) {
                return [$name, 'Question '.$parts[3]];
            }
            if (($parts[2] ?? '') === 'medical_history') {
                return [$name, 'Medical history: '.str_replace('_', ' ', $parts[3] ?? '')];
            }

            return [$name, self::label(self::GHLQ_LABELS, $parts[2] ?? '')];
        }

        return match ($parts[0]) {
            'patient' => ['Profilee Information', self::label(['dob' => 'Date of birth', 'gender' => 'Gender'], $parts[1] ?? '')],
            'measurement_date' => ['Body Composition', 'Measurement date'],
            default => ['Profilee Information', str_replace('_', ' ', $parts[0])],
        };
    }

    private static function label(array $map, string $key): string
    {
        return $map[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    private const MEASUREMENT_LABELS = [
        'waist_circumference' => 'Waist circumference', 'hip_circumference' => 'Hip circumference',
        'systolic_bp' => 'Systolic blood pressure', 'diastolic_bp' => 'Diastolic blood pressure', 'heart_rate' => 'Heart rate',
        'hba1c_percent' => 'HbA1c', 'hba1c_mmol' => 'HbA1c', 'cholesterol' => 'Total cholesterol', 'hdl' => 'HDL cholesterol',
        'ldl' => 'LDL cholesterol', 'triglycerides' => 'Triglycerides', 'height_cm' => 'Height',
    ];

    private const BODY_COMPOSITION_LABELS = [
        'height_cm' => 'Height', 'weight_kg' => 'Weight', 'body_type' => 'Body type', 'body_fat_percentage' => 'Body fat %',
        'muscle_mass_kg' => 'Muscle mass', 'bone_mass_kg' => 'Bone mass', 'visceral_fat_score' => 'Visceral fat score',
        'extracellular_water_kg' => 'Extracellular water', 'phase_angle' => 'Phase angle', 'metabolic_age' => 'Metabolic age',
        'basal_metabolic_rate' => 'Device BMR (basal metabolic rate)', 'physique_rating' => 'Physique rating',
        'lean_body_mass_kg' => 'Lean body mass', 'tanita_bmr_kcal' => 'Device BMR (kcal)', 'tanita_bmr_kj' => 'Device BMR (kJ)',
    ];

    private const GHLQ_LABELS = [
        'ethnic_group' => 'Ethnic group', 'smoke_status' => 'Smoking status', 'cigarettes_per_day' => 'Cigarettes per day',
        'drink_alcohol' => 'Alcohol', 'general_health' => 'General health', 'general_health_reason' => 'Reason for poor general health',
        'sleep_quality' => 'Sleep quality', 'sleep_reason' => 'Reason for poor sleep', 'sleep_factor' => 'Sleep contributing factor',
        'medical_history' => 'Medical history', 'menopause_issues' => 'Menopause issues', 'goals' => 'Goals',
    ];
}
