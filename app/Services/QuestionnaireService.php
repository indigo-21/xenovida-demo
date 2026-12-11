<?php

namespace App\Services;

use App\Models\Profilee;
use App\Models\QuestionnaireResponse;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class QuestionnaireService
{
    /**
     * Work activity (Q2) x exercise band -> Physical Activity Index.
     */
    public const PAI_MATRIX = [
        0 => ['Inactive', 'Moderately Inactive', 'Moderately Active', 'Active'],
        1 => ['Inactive', 'Moderately Inactive', 'Moderately Active', 'Active'],
        2 => ['Inactive', 'Moderately Inactive', 'Moderately Active', 'Active'],
        3 => ['Moderately Active', 'Active', 'Active', 'Active'],
        4 => ['Active', 'Active', 'Active', 'Active'],
    ];

    public function definition(string $type): array
    {
        return QuestionnaireDefinitions::get($type);
    }

    /**
     * Flat list of every question in a definition.
     *
     * @return list<array<string, mixed>>
     */
    public function questions(array $definition): array
    {
        return collect($definition['sections'])->flatMap(fn ($s) => $s['questions'])->values()->all();
    }

    /**
     * Prefill values pulled from the Profilee record (single source of truth).
     *
     * @return array<string, mixed>
     */
    public function defaults(array $definition, Profilee $profilee): array
    {
        $defaults = [];
        foreach ($this->questions($definition) as $q) {
            if (isset($q['default_from']) && filled($profilee->{$q['default_from']})) {
                $value = $profilee->{$q['default_from']};
                $allowed = array_column($q['options'] ?? [], 'value');
                if (! $allowed || in_array($value, $allowed, true)) {
                    $defaults[$q['key']] = $value;
                }
            }
        }

        return $defaults;
    }

    /**
     * Whether a question is shown given the current answers.
     */
    public function isVisible(array $question, array $answers): bool
    {
        $cond = $question['show_if'] ?? null;
        if (! $cond) {
            return true;
        }

        $value = data_get($answers, $cond['key']);

        if (array_key_exists('in', $cond)) {
            return is_scalar($value) && in_array((string) $value, array_map('strval', $cond['in']), true);
        }
        if (array_key_exists('contains', $cond)) {
            return is_array($value) && in_array($cond['contains'], $value, true);
        }
        if (! empty($cond['filled'])) {
            return filled($value);
        }

        return true;
    }

    /**
     * Validate, score and persist a questionnaire. Throws ValidationException on invalid input.
     */
    public function save(Profilee $profilee, string $type, Request $request): QuestionnaireResponse
    {
        $definition = $this->definition($type);
        $answers = (array) $request->input('answers', []);

        $rules = [];
        $names = [];
        $visible = [];

        foreach ($this->questions($definition) as $q) {
            if (! $this->isVisible($q, $answers)) {
                continue;
            }
            $visible[] = $q;
            $field = 'answers.'.$q['key'];
            $names[$field] = trim(preg_replace('/^\d+[a-z]?\.\s*/i', '', $q['label']));
            $rules += $this->rulesFor($q, $field);
        }

        $validator = Validator::make($request->all(), $rules)->setAttributeNames($names);

        $validator->after(function ($validator) use ($visible, $answers) {
            foreach ($visible as $q) {
                if ($q['type'] === 'rank') {
                    $ranks = array_values(array_filter((array) data_get($answers, $q['key']), fn ($v) => filled($v)));
                    sort($ranks);
                    if ($ranks !== ['1', '2', '3'] && $ranks !== [1, 2, 3]) {
                        $validator->errors()->add('answers.'.$q['key'], 'Rank exactly three items as 1, 2 and 3 (each used once).');
                    }
                }
            }
        });

        $validator->validate();

        // Persist only answers to questions that are visible.
        $clean = [];
        foreach ($visible as $q) {
            $value = data_get($answers, $q['key']);
            if ($q['type'] === 'rank') {
                $value = array_filter((array) $value, fn ($v) => filled($v));
            }
            if ($value !== null && $value !== '' && $value !== []) {
                data_set($clean, $q['key'], $value);
            }
        }

        return QuestionnaireResponse::updateOrCreate(
            ['profilee_id' => $profilee->id, 'type' => $type],
            [
                'answers' => $clean,
                'scores' => $this->score($type, $clean),
                'completed_at' => now(),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ],
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesFor(array $q, string $field): array
    {
        $required = ($q['required'] ?? true) ? 'required' : 'nullable';
        $values = array_column($q['options'] ?? [], 'value');

        return match ($q['type']) {
            'radio', 'select' => [$field => [$required, 'string', Rule::in($values)]],
            'checkbox' => [
                $field => [$required, 'array', ...(($q['required'] ?? true) ? ['min:1'] : [])],
                $field.'.*' => ['string', Rule::in($values)],
            ],
            'rank' => collect($values)->mapWithKeys(fn ($v) => [
                "{$field}.{$v}" => ['nullable', Rule::in(['1', '2', '3', 1, 2, 3])],
            ])->all(),
            'number' => [$field => [$required, 'numeric', 'min:'.($q['min'] ?? 0), 'max:'.($q['max'] ?? 100000)]],
            default => [$field => [$required, 'string', 'max:5000']],
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    public function score(string $type, array $answers): ?array
    {
        return match ($type) {
            'diet' => $this->scoreDiet($answers),
            'gppaq' => $this->scoreGppaq($answers),
            default => null,
        };
    }

    /**
     * Diet / Carbohydrate / Inflammation averages. A multi-select question (Q19) contributes the
     * mean of its selected options so each question carries equal weight. Q16 and Q27 are not scored.
     *
     * @return array{diet: float, carbohydrate: float, inflammation: float, total: float, answered: int}
     */
    public function scoreDiet(array $answers): array
    {
        $definition = $this->definition('diet');
        $perQuestion = [];

        foreach ($this->questions($definition) as $q) {
            if (! in_array($q['type'], ['radio', 'checkbox'], true)) {
                continue;
            }
            $selected = (array) ($answers[$q['key']] ?? []);
            $rows = collect($q['options'])->filter(fn ($o) => in_array($o['value'], $selected, true))
                ->pluck('scores');
            if ($rows->isEmpty()) {
                continue;
            }
            $perQuestion[] = [
                $rows->avg(fn ($s) => $s[0]),
                $rows->avg(fn ($s) => $s[1]),
                $rows->avg(fn ($s) => $s[2]),
            ];
        }

        $avg = fn (int $i) => $perQuestion ? round(array_sum(array_column($perQuestion, $i)) / count($perQuestion), 2) : 0.0;
        $diet = $avg(0);
        $carb = $avg(1);
        $inflam = $avg(2);

        return [
            'diet' => $diet,
            'carbohydrate' => $carb,
            'inflammation' => $inflam,
            'total' => round($diet + $carb + $inflam, 2),
            'answered' => count($perQuestion),
        ];
    }

    /**
     * Diet points as defined by documentation/.slider-bar-reference.md (section 7.2): the sum of the Diet,
     * Carbohydrate and Inflammation values of every chosen answer, where every ticked choice of a multi-select
     * question (Q19) is added. This is what the report's diet slider bars measure; the stored averages from
     * scoreDiet() are unchanged.
     *
     * @return array{diet: int, carbohydrate: int, inflammation: int, answered: int}
     */
    public function dietPoints(array $answers): array
    {
        $sums = [0, 0, 0];
        $answered = 0;

        foreach ($this->questions($this->definition('diet')) as $q) {
            if (! in_array($q['type'], ['radio', 'checkbox'], true)) {
                continue;
            }
            $selected = (array) ($answers[$q['key']] ?? []);
            $chosen = array_filter($q['options'], fn ($o) => in_array($o['value'], $selected, true));
            if (! $chosen) {
                continue;
            }
            $answered++;
            foreach ($chosen as $o) {
                foreach ([0, 1, 2] as $i) {
                    $sums[$i] += $o['scores'][$i];
                }
            }
        }

        return ['diet' => $sums[0], 'carbohydrate' => $sums[1], 'inflammation' => $sums[2], 'answered' => $answered];
    }

    /**
     * Lifestyle Activity Score (reference section 7.3, formula inferred by that document): the chosen-answer
     * positions of walking hours, walking pace, housework/childcare hours and gardening/DIY hours, 0 to 12.
     * Null when any of the four is unanswered.
     */
    public function lifestyleActivityScore(array $answers): ?int
    {
        $keys = ['walking_hours', 'walking_pace', 'housework_hours', 'gardening_hours'];
        foreach ($keys as $key) {
            if (! isset($answers[$key]) || $answers[$key] === '') {
                return null;
            }
        }

        return array_sum(array_map(fn ($k) => (int) $answers[$k], $keys));
    }

    /**
     * Physical Activity Index from work activity (Q2) and the exercise band.
     * The band is the highest of cycling (Q4) and swimming/keep fit/gym (Q5): recreational exercise.
     *
     * @return array{pai: string|null, work: int|null, exercise_band: int|null}
     */
    public function scoreGppaq(array $answers): array
    {
        if (! isset($answers['work_activity'])) {
            return ['pai' => null, 'work' => null, 'exercise_band' => null];
        }

        $work = (int) $answers['work_activity'];
        $band = max((int) ($answers['cycling_hours'] ?? 0), (int) ($answers['gym_hours'] ?? 0));

        return [
            'pai' => self::PAI_MATRIX[$work][$band] ?? null,
            'work' => $work,
            'exercise_band' => $band,
        ];
    }
}
