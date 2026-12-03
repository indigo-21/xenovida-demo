<?php

namespace App\Http\Requests;

use App\Services\MeasurementCalculator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileeMeasurementRequest extends FormRequest
{
    protected $errorBag = 'measurement';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'electrical_implant' => $this->boolean('electrical_implant'),
            'exercised_this_morning' => $this->boolean('exercised_this_morning'),
            'patient_advised' => $this->boolean('patient_advised'),
        ]);
    }

    public function rules(): array
    {
        $decimal = ['nullable', 'numeric', 'min:0', 'max:9999'];

        return [
            'measurement_date' => ['required', 'date', 'before_or_equal:today'],
            'electrical_implant' => ['boolean'],
            'exercised_this_morning' => ['boolean'],

            'height_cm' => ['required_without:height_ft_in', 'nullable', 'numeric', 'between:20,250'],
            'weight_kg' => ['required', 'numeric', 'between:20,350'],
            'height_ft_in' => ['nullable', 'string', 'max:20'],
            'waist_circumference' => $decimal,
            'hip_circumference' => $decimal,
            'type_of_exercise' => ['nullable', 'string', 'max:5000'],
            'body_analyser_comments' => ['nullable', 'string', 'max:5000'],

            'systolic_bp' => ['nullable', 'integer', 'between:50,300'],
            'diastolic_bp' => ['nullable', 'integer', 'between:30,200'],
            'heart_rate' => ['nullable', 'integer', 'between:20,300'],
            'blood_pressure_comments' => ['nullable', 'string', 'max:5000'],
            'patient_advised' => ['boolean'],

            'hba1c_mmol' => $decimal,
            'hba1c_percent' => $decimal,
            'cholesterol' => $decimal,
            'hdl' => $decimal,
            'triglycerides' => $decimal,
            'ldl' => $decimal,
            'cardiac_risk_assessment' => ['nullable', 'string', 'max:5000'],
            'clinical_measures_taken_by' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $ftIn = $this->input('height_ft_in');
            if (filled($ftIn) && MeasurementCalculator::ftInToCm($ftIn) === null) {
                $v->errors()->add('height_ft_in', "Use a format like 5'9, 5'9\" or 5ft 9in (feet 0-8, inches below 12).");
            }

            $sbp = $this->input('systolic_bp');
            $dbp = $this->input('diastolic_bp');
            if (filled($sbp) && filled($dbp) && (int) $sbp <= (int) $dbp) {
                $v->errors()->add('systolic_bp', 'Systolic pressure must be higher than diastolic pressure.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'height_cm' => 'height',
            'weight_kg' => 'weight',
            'height_ft_in' => 'height (ft/in)',
            'systolic_bp' => 'systolic BP',
            'diastolic_bp' => 'diastolic BP',
            'hba1c_mmol' => 'HbA1c (mmol/mol)',
            'hba1c_percent' => 'HbA1c (%)',
        ];
    }
}
