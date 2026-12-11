<?php

namespace App\Http\Requests;

use App\Support\Reports\ReportSections;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The report builder form. "save" keeps a draft, "refresh" saves and reloads the data for newly chosen
 * records, "generate" saves and then sends the report to the provider.
 */
class ProfileeReportRequest extends FormRequest
{
    protected $errorBag = 'report';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $profilee = $this->route('profilee');
        $mine = fn (string $table) => Rule::exists($table, 'id')->where('profilee_id', $profilee->id)->whereNull('deleted_at');

        $rules = [
            'action' => ['required', Rule::in(['save', 'refresh', 'generate'])],
            'measurement_id' => ['nullable', 'integer', $mine('measurements')],
            'body_composition_id' => ['nullable', 'integer', $mine('body_compositions')],
            'ranges' => ['nullable', 'array'],
            'summaries' => ['nullable', 'array', 'max:'.ReportSections::MAX_SUMMARY_ROWS],
            'summaries.*' => ['nullable', 'string', 'max:2000'],
            'sections' => ['nullable', 'array'],
        ];

        foreach (['fat_mass_kg', 'muscle_mass_kg'] as $metric) {
            $rules["ranges.{$metric}.min"] = ['nullable', 'numeric', 'min:0', 'max:1000'];
            $rules["ranges.{$metric}.max"] = ['nullable', 'numeric', 'min:0', 'max:1000'];
        }

        // One YOUR DATA narrative per section; the Diet section also has 'Things you wish to change'.
        foreach (ReportSections::keys() as $key) {
            $rules["sections.{$key}.clinician_notes"] = ['nullable', 'string', 'max:'.ReportSections::MAX_LENGTH];
        }
        $rules['sections.diet.additional_commentary'] = ['nullable', 'string', 'max:'.ReportSections::MAX_LENGTH];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            foreach (['fat_mass_kg' => 'Fat mass', 'muscle_mass_kg' => 'Muscle mass'] as $metric => $label) {
                $min = $this->input("ranges.{$metric}.min");
                $max = $this->input("ranges.{$metric}.max");

                if (filled($min) !== filled($max)) {
                    $v->errors()->add("ranges.{$metric}.max", "{$label} reference range needs both a minimum and a maximum (or leave both empty).");
                } elseif (filled($min) && filled($max) && (float) $min >= (float) $max) {
                    $v->errors()->add("ranges.{$metric}.max", "{$label} reference range: the maximum must be greater than the minimum.");
                }
            }
        });
    }

    public function attributes(): array
    {
        $names = ['measurement_id' => 'measurement record', 'body_composition_id' => 'body composition record'];

        foreach (ReportSections::keys() as $key) {
            $names["sections.{$key}.clinician_notes"] = ReportSections::title($key).' (YOUR DATA)';
        }
        $names['sections.diet.additional_commentary'] = 'Things you wish to change';

        return $names;
    }

    public function messages(): array
    {
        return [
            'summaries.max' => 'The data summary can have at most '.ReportSections::MAX_SUMMARY_ROWS.' rows.',
            'summaries.*.max' => 'Each data summary row can have at most 2000 characters.',
        ];
    }
}
