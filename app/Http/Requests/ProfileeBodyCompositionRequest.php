<?php

namespace App\Http\Requests;

use App\Models\BodyCompositionSegmental;
use App\Models\Profilee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileeBodyCompositionRequest extends FormRequest
{
    /** Named error bag so a failure here does not bleed into other tabs. */
    protected $errorBag = 'bodyComposition';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        /** @var Profilee|null $profilee */
        $profilee = $this->route('profilee');

        // Gender is owned by the Profilee record: never re-entered when it is Male/Female.
        if ($profilee?->assessmentGender()) {
            $this->merge(['gender' => $profilee->assessmentGender()]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'measurement_date' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'height_cm' => ['required', 'numeric', 'between:20,250'],
            'weight_kg' => ['required', 'numeric', 'between:20,350'],
            'body_type' => ['required', Rule::in(['Normal', 'Athletic'])],

            'body_fat_percentage' => ['nullable', 'numeric', 'between:3,75'],
            'lean_body_mass_kg' => ['nullable', 'numeric', 'between:15,150'],
            'muscle_mass_kg' => ['nullable', 'numeric', 'between:10,100'],
            'visceral_fat_score' => ['nullable', 'integer', 'between:1,59'],
            'bone_mass_kg' => ['nullable', 'numeric', 'between:0.5,5'],
            'extracellular_water_kg' => ['nullable', 'numeric', 'between:5,30'],
            'phase_angle' => ['nullable', 'numeric', 'between:1,15'],

            'tanita_bmr_kcal' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'tanita_bmr_kj' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'basal_metabolic_rate' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'metabolic_age' => ['nullable', 'integer', 'between:12,90'],

            'physique_rating' => ['nullable', 'integer', 'between:1,9'],
        ];

        foreach (BodyCompositionSegmental::segmentColumns(entryOnly: true) as $column) {
            $rules[$column] = ['nullable', 'numeric', 'min:0', 'max:9999'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'height_cm' => 'height',
            'weight_kg' => 'weight',
            'body_fat_percentage' => 'body fat %',
            'lean_body_mass_kg' => 'lean body mass',
            'muscle_mass_kg' => 'muscle mass',
            'visceral_fat_score' => 'visceral fat score',
            'bone_mass_kg' => 'bone mass',
            'extracellular_water_kg' => 'extracellular water',
            'phase_angle' => 'phase angle',
            'metabolic_age' => 'metabolic age',
        ];
    }
}
