<?php

namespace App\Services;

use App\Models\BodyComposition;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Support\EssentialReport\Rules;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Illuminate\Support\Facades\Validator;

/**
 * Decides whether an Essential+ Report can be requested, and if not, which sections are the problem.
 * Runs before any API call: nothing is sent (or billed) for an assessment the provider would reject.
 */
class EssentialReportReadiness
{
    public function __construct(private readonly EssentialReportPayloadMapper $mapper) {}

    /**
     * @return array{ready: bool, missing: array<string, list<string>>, payload: array<string, mixed>|null, notes: list<string>}
     *                                                                                                                           missing: section name => detail lines (empty list = the whole section is missing)
     */
    public function check(Profilee $profilee, ?Measurement $measurement = null, ?BodyComposition $bodyComposition = null): array
    {
        $missing = [];

        // Profilee Information must hold the two values the provider needs.
        $info = [];
        if (! $profilee->dob) {
            $info[] = 'Date of birth is required';
        }
        if (! in_array($profilee->gender, ['Male', 'Female'], true)) {
            $info[] = 'Gender must be Male or Female (currently '.($profilee->gender ?: 'empty').')';
        }
        if ($info) {
            $missing['Profilee Information'] = $info;
        }

        $status = $profilee->questionnaireStatus();
        foreach (QuestionnaireDefinitions::TYPES as $type => $label) {
            if (! ($status[$type] ?? false)) {
                $missing[$this->questionnaireName($type)] = [];
            }
        }

        if (! $measurement && ! $profilee->hasMeasurements()) {
            $missing['Measurement'] = [];
        }
        if (! $bodyComposition && ! $profilee->hasBodyComposition()) {
            $missing['Body Composition'] = [];
        }

        if ($missing) {
            return ['ready' => false, 'missing' => $missing, 'payload' => null, 'notes' => []];
        }

        // Every section exists: check the provider's per-field requirements on the mapped payload.
        ['payload' => $payload, 'notes' => $notes] = $this->mapper->map($profilee, $measurement, $bodyComposition);

        $validator = Validator::make($payload, Rules::rules());
        if ($validator->fails()) {
            foreach ($validator->errors()->messages() as $path => $messages) {
                [$section, $field] = Rules::describe($path);
                $missing[$section][] = $this->sentence($field, $path, $messages[0]);
            }
            $missing = array_map(fn ($lines) => array_values(array_unique($lines)), $missing);

            return ['ready' => false, 'missing' => $missing, 'payload' => null, 'notes' => $notes];
        }

        return ['ready' => true, 'missing' => [], 'payload' => $payload, 'notes' => $notes];
    }

    /**
     * Plain-text rendering of the example in the specification.
     *
     * @param  array<string, list<string>>  $missing
     */
    public static function message(array $missing): string
    {
        $lines = ['Unable to generate Essential+ Report.', '', 'The following sections must be completed first:'];
        foreach ($missing as $section => $details) {
            $lines[] = '• '.$section;
            foreach ($details as $detail) {
                $lines[] = '    - '.$detail;
            }
        }

        return implode("\n", $lines);
    }

    private function questionnaireName(string $type): string
    {
        return match ($type) {
            'initial' => 'Initial Questionnaire',
            'ghlq' => 'General Health & Lifestyle Questionnaire (GHLQ)',
            'diet' => 'Diet Questionnaire',
            'gppaq' => 'Physical Activity Questionnaire (GPPAQ)',
        };
    }

    /** "Waist circumference is required", or the rule's own wording for range problems. */
    private function sentence(string $field, string $path, string $message): string
    {
        if (str_contains($message, 'required')) {
            return "{$field} is required".($path === 'measurements.hba1c_percent' || $path === 'measurements.hba1c_mmol' ? ' (mmol/mol or %)' : '');
        }
        if (str_contains($message, 'must be between')) {
            preg_match('/between ([-\d.]+) and ([-\d.]+)/', $message, $m);

            return "{$field} must be between ".($m[1] ?? '?').' and '.($m[2] ?? '?').' (provider limit)';
        }
        if (str_contains($message, 'selected') && str_contains($message, 'invalid')) {
            return "{$field} has a value the provider does not accept";
        }

        return "{$field}: {$message}";
    }
}
