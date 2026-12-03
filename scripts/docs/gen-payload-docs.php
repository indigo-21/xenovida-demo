<?php

/*
 * Generates documentation/payloads/*.md from the implemented definitions.
 * Run: php scripts/docs/gen-payload-docs.php
 */

require __DIR__.'/../../vendor/autoload.php';

use App\Services\QuestionnaireService;
use App\Support\Questionnaires\QuestionnaireDefinitions;

$out = realpath(__DIR__.'/../../documentation/payloads');
$svc = new QuestionnaireService;

// ------------------------------------------------------------------ helpers

function c($v): string
{
    return str_replace(["\r", "\n", '|'], [' ', ' ', '\|'], (string) $v);
}

function table(array $head, array $rows): string
{
    $s = '| '.implode(' | ', $head)." |\n| ".implode(' | ', array_fill(0, count($head), '---'))." |\n";
    foreach ($rows as $r) {
        $s .= '| '.implode(' | ', array_map('c', $r))." |\n";
    }

    return $s."\n";
}

function codeList(array $values): string
{
    return implode(', ', array_map(fn ($v) => "`{$v}`", $values));
}

function condText(?array $cond): string
{
    if (! $cond) {
        return '—';
    }
    $k = "`{$cond['key']}`";
    if (isset($cond['in'])) {
        return "Shown when {$k} is ".implode(' or ', array_map(fn ($v) => "`{$v}`", $cond['in'])).'.';
    }
    if (isset($cond['contains'])) {
        return "Shown when {$k} includes `{$cond['contains']}`.";
    }
    if (! empty($cond['filled'])) {
        return "Shown when {$k} is ranked / has a value.";
    }

    return '—';
}

function dataType(array $q): string
{
    return match ($q['type']) {
        'radio', 'select' => 'enum (string)',
        'checkbox' => 'array<string>',
        'rank' => 'object (option => rank 1-3)',
        'number' => isset($q['step']) && $q['step'] !== 1 ? 'decimal' : 'integer',
        'textarea' => 'text',
        default => 'string',
    };
}

function ruleText(array $q): string
{
    $req = ($q['required'] ?? true) ? 'required' : 'nullable';
    $vals = implode(',', array_column($q['options'] ?? [], 'value'));

    return match ($q['type']) {
        'radio', 'select' => "{$req}|string|in:{$vals}",
        'checkbox' => ($q['required'] ?? true)
            ? "required|array|min:1; each: string|in:{$vals}"
            : "nullable|array; each: string|in:{$vals}",
        'rank' => 'each option: nullable|in:1,2,3; group: exactly three options ranked 1, 2, 3 (each once)',
        'number' => "{$req}|numeric|min:".($q['min'] ?? 0).'|max:'.($q['max'] ?? 100000),
        default => "{$req}|string|max:5000",
    };
}

function acceptedText(array $q): string
{
    if (empty($q['options'])) {
        return '—';
    }

    return implode('<br>', array_map(fn ($o) => "`{$o['value']}` = {$o['label']}", $q['options']));
}

/** Field Definitions table for a questionnaire. */
function questionnaireFields(array $questions): string
{
    $rows = [];
    foreach ($questions as $q) {
        $conditional = isset($q['show_if']);
        $required = ($q['required'] ?? true) ? ($conditional ? 'Yes (when shown)' : 'Yes') : 'No';
        $min = $q['min'] ?? '—';
        $max = $q['max'] ?? (in_array($q['type'], ['text', 'textarea']) ? '5000 chars' : '—');
        $default = isset($q['default_from']) ? "Profilee `{$q['default_from']}`" : '—';
        $source = isset($q['default_from']) ? 'Profilee Information (pre-fill), user may override' : 'User Input';

        $notes = [];
        if ($q['type'] === 'rank') {
            $notes[] = 'Stored as `{option: rank}`; unranked options are omitted.';
        }
        if (! empty($q['help'])) {
            $notes[] = $q['help'];
        }
        if (! empty($q['placeholder'])) {
            $notes[] = 'Placeholder: "'.$q['placeholder'].'".';
        }
        if ($conditional) {
            $notes[] = 'Hidden answers are not validated and not stored.';
        }

        $rows[] = ["`{$q['key']}`", $q['label'], dataType($q), $required, $default, $min, $max, acceptedText($q), ruleText($q), condText($q['show_if'] ?? null), $source, implode(' ', $notes) ?: '—'];
    }

    return table(['Field Name', 'Label', 'Data Type', 'Required', 'Default Value', 'Minimum Value', 'Maximum Value', 'Accepted Values', 'Validation Rules', 'Conditional Logic', 'Data Source', 'Notes'], $rows);
}

/** Conditional Logic table (trigger / value / affected / behaviour). */
function conditionalTable(array $questions, array $extra = []): string
{
    $rows = [];
    foreach ($questions as $q) {
        $cond = $q['show_if'] ?? null;
        if (! $cond) {
            continue;
        }
        $value = isset($cond['in']) ? implode(' / ', array_map(fn ($v) => "`{$v}`", $cond['in']))
            : (isset($cond['contains']) ? "includes `{$cond['contains']}`" : 'any rank assigned');
        $rows[] = ["`{$cond['key']}`", $value, "`{$q['key']}`", 'Show the field and make it '.(($q['required'] ?? true) ? 'required' : 'optional').'. When hidden it is neither validated nor stored.'];
    }
    $rows = array_merge($rows, $extra);

    return $rows ? table(['Trigger Field', 'Trigger Value', 'Affected Field(s)', 'Behavior'], $rows) : "No conditional fields. Every question is always shown.\n\n";
}

function storageTable(string $type, array $questions, bool $scored = false): string
{
    $rows = [
        ['`questionnaire_responses.profilee_id`', 'Database Field', 'Foreign key to `profilees`; with `type` it is unique, so a Profilee has one response per questionnaire (re-saving updates it).'],
        ['`questionnaire_responses.type`', 'Database Field', "Constant `{$type}`."],
        ['`questionnaire_responses.answers` (JSON)', 'Database Field', 'Persisted. One key per visible, answered question (field names in section 2). Empty answers are omitted.'],
        ['`questionnaire_responses.scores` (JSON)', $scored ? 'Calculated Field' : 'Database Field', $scored ? 'Derived on every save from `answers`; never entered by the user.' : 'Always `null` for this questionnaire (no scoring).'],
        ['`questionnaire_responses.completed_at`', 'System Generated', 'Set on every successful save. A questionnaire counts as complete when it is not null.'],
        ['`created_by`, `updated_by`, `deleted_by`', 'System Generated', 'Audit columns (authenticated user id). Soft deletes via `deleted_at`.'],
    ];
    if ($type !== 'initial') {
        $rows[] = ['Read-only context panel in later steps', 'Read-Only Display Field', 'Selected answers or scores (see section 9) are shown, not copied, in Measurement and Body Composition.'];
    }

    return table(['Field / Column', 'Storage Type', 'Notes'], $rows);
}

function exampleJson(array $questions, QuestionnaireService $svc): string
{
    $answers = [];
    foreach ($questions as $q) {
        if (! $svc->isVisible($q, $answers)) {
            continue;
        }
        $v = match ($q['type']) {
            'radio', 'select' => $q['options'][0]['value'],
            'checkbox' => [$q['options'][0]['value']],
            'number' => (string) ($q['min'] ?? 1),
            'rank' => collect($q['options'])->take(3)->values()->mapWithKeys(fn ($o, $i) => [$o['value'] => (string) ($i + 1)])->all(),
            default => 'Free text',
        };
        data_set($answers, $q['key'], $v);
    }

    return "```json\n".json_encode(['answers' => $answers], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n```\n\n";
}

function header_(string $title, string $file): string
{
    return "# {$title}\n\n> **Source of truth** for this module's payload, validation, storage and reporting.\n> Extracted from the implementation (`{$file}`) and the workflow specifications under `documentation/markdowns/`.\n> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.\n\n";
}

function write(string $dir, string $name, string $body): void
{
    file_put_contents($dir.DIRECTORY_SEPARATOR.$name, rtrim($body)."\n");
    echo "wrote {$name} (".strlen($body)." bytes)\n";
}

const COMMON_AUTO = "| Field | Source |\n| --- | --- |\n";

// ============================================================ 1. INITIAL
$def = QuestionnaireDefinitions::get('initial');
$qs = $svc->questions($def);
$b = header_('Initial Questionnaire — Payload Specification', 'app/Support/Questionnaires/QuestionnaireDefinitions.php::initial');
$b .= <<<'MD'
## 1. Module Overview

- **Purpose:** captures why the Profilee is interested in a health check and which issues they already suffer from.
- **Workflow position:** step 2 (Questionnaires), the first of four questionnaires. It is available as soon as the Profilee exists. All four questionnaires must be completed before Measurement unlocks.
- **Dependencies:** Profilee record only. It reads nothing from other modules.
- **Outputs:** stored answers only. There is no score, and no answer from this questionnaire appears in later steps.
- **Type key:** `initial` (route `POST /profilee/{profilee}/questionnaire/initial`).

MD;
$b .= "\n## 2. Field Definitions\n\nAnswers are submitted as `answers[<field>]` and stored in `questionnaire_responses.answers`.\n\n".questionnaireFields($qs);
$b .= "## 3. Conditional Logic\n\n".conditionalTable($qs);
$b .= "## 4. Auto-Populated Fields\n\nNone. Both sections are fully user-entered.\n\n";
$b .= <<<'MD'
## 5. Validation Rules

- `interest` is the only mandatory selection: at least one option must be ticked.
- `suffer` is optional (a Profilee may suffer from none of the listed issues).
- `interest_other` / `suffer_other` are required only while their "Other" option is ticked, and are then free text up to 5000 characters.
- Every submitted checkbox value must be one of the accepted values in section 2. There is no limit on how many may be ticked.
- Unknown keys are ignored.

## 6. Calculations & Business Logic

None. The questionnaire is not scored.

MD;
$b .= "\n## 7. Storage Requirements\n\n".storageTable('initial', $qs);
$b .= <<<'MD'
## 8. Result Interpretation

No calculation or classification is produced. The answers are stored for clinician review and reporting only.

## 9. Data Ownership & Source of Truth

| Data | Primary source | Rule |
| --- | --- | --- |
| Health interests, known issues | This questionnaire | Only stored here. |
| Weight-related concerns (`weight_gain`, `weight_problems`) | This questionnaire | Self-reported. Measured weight and BMI come from Measurement / Body Composition and are never copied here. |
| Sleep concerns (`improve_sleep`, `poor_sleep`) | This questionnaire | Overlaps with GHLQ `sleep_quality`. Treat the GHLQ answer as the structured value; this one is the stated interest. |

## 10. Example Payload

MD;
$b .= exampleJson($qs, $svc);
write($out, '1 initial-questionnaire.md', $b);

// ============================================================ 2. GHLQ
$def = QuestionnaireDefinitions::get('ghlq');
$qs = $svc->questions($def);
$sectionRows = [];
foreach ($def['sections'] as $s) {
    $sectionRows[] = [$s['title'], count($s['questions']).' fields', $s['intro'] ?? '—'];
}
$b = header_('General Health & Lifestyle Questionnaire (GHLQ) — Payload Specification', 'app/Support/Questionnaires/QuestionnaireDefinitions.php::ghlq');
$b .= <<<'MD'
## 1. Module Overview

- **Purpose:** records personal details, personal and family medical history, and current lifestyle (smoking, alcohol, sleep, stress, supplements) and ranks the Profilee's top three goals.
- **Workflow position:** step 2 (Questionnaires), second questionnaire.
- **Dependencies:** Profilee `gender` pre-fills `gender_at_birth`. No other module is read.
- **Outputs:** stored answers; no score. Smoking, alcohol, general health and sleep quality are surfaced read-only in Measurement and Body Composition (section 9).
- **Type key:** `ghlq` (route `POST /profilee/{profilee}/questionnaire/ghlq`).

### Sections

MD;
$b .= table(['Section', 'Size', 'Instruction shown to the user'], $sectionRows);
$b .= "## 2. Field Definitions\n\nAnswers are submitted as `answers[<field>]` and stored in `questionnaire_responses.answers`. Ranking answers use `answers[goals][<option>]`.\n\n".questionnaireFields($qs);
$b .= "## 3. Conditional Logic\n\n".conditionalTable($qs);
$b .= <<<'MD'
## 4. Auto-Populated Fields

| Field | Source | Rule |
| --- | --- | --- |
| `gender_at_birth` | Profilee `gender` | Pre-filled only when the Profilee gender is `Male` or `Female` (the accepted values). `Other` is not pre-filled. The user may change it for this questionnaire; the change does **not** write back to the Profilee. |

## 5. Validation Rules

- All radios, the ethnic group select and the ranking are required, except the conditional follow-ups below.
- Medical History "You" questions: `yes` / `no` / `dont_know`. The three follow-up text areas (medication, lifestyle change, psychological interventions) are optional even when shown.
- Family-member questions: `yes` / `no` / `dont_know`, no follow-ups.
- `mh_other_long_term`: `yes` / `no` only.
- `cigarettes_per_day`: numeric 0-200, required only when `smoke` = `yes`.
- `general_health_reason` / `sleep_quality_reason`: required text (max 5000) when the rating is `fairly_poor` or `poor`.
- `sleep_factors` is optional and multi-select (no limit).
- `goals`: exactly three options must be ranked 1, 2 and 3, each rank used once. The UI clears a rank that is reused. `goal_health_issues_detail` is required when "Improve specific health issues" is ranked. `goal_weight_change_kg` (0-500, step 0.1) is required when "Achieve and maintain body weight change" is ranked.
- `post_menopause` is asked only when `gender_at_birth` is `Female` (implementation decision; the source requirements list the question without a condition).

## 6. Calculations & Business Logic

None. The questionnaire is not scored.

MD;
$b .= "\n## 7. Storage Requirements\n\n".storageTable('ghlq', $qs);
$b .= <<<'MD'
## 8. Result Interpretation

No score or classification. Four answers are reused as read-only context in later steps (section 9).

## 9. Data Ownership & Source of Truth

| Data | Primary source | Rule |
| --- | --- | --- |
| Gender | **Profilee Information** | `gender_at_birth` is a pre-filled copy that may diverge deliberately (sex at birth can differ from recorded gender). Body composition formulas use the **Profilee** gender, never this field. |
| Date of birth / age | **Profilee Information** | Not asked here. |
| Smoking, alcohol, general health, sleep quality | **This questionnaire** | Shown read-only as context in Measurement and Body Composition: "Smoker", "Alcohol", "General health", "Sleep quality". Not re-entered. |
| Height, weight, BMI | **Measurement** | Never asked here. |
| Weight goal (`goal_weight_change_kg`) | This questionnaire | A target, not a measurement. |
| Medical history (diabetes, blood pressure, lipids) | This questionnaire | Self-reported. Measured blood pressure, HbA1c and lipids are in Measurement. |

## 10. Example Payload

MD;
$b .= exampleJson($qs, $svc);
write($out, '2 general-health-lifestyle-questionnaire.md', $b);

// ============================================================ 3. DIET
$def = QuestionnaireDefinitions::get('diet');
$qs = $svc->questions($def);
$b = header_('Diet Questionnaire — Payload Specification', 'app/Support/Questionnaires/QuestionnaireDefinitions.php::diet, app/Services/QuestionnaireService.php::scoreDiet');
$b .= <<<'MD'
## 1. Module Overview

- **Purpose:** assesses eating habits and produces three scores (Diet, Carbohydrate, Inflammation) and a total.
- **Workflow position:** step 2 (Questionnaires), third questionnaire.
- **Dependencies:** none (independent of other modules).
- **Outputs:** `scores` = `{diet, carbohydrate, inflammation, total, answered}`. The total is shown on the Results page and as "Diet score (total)" in the read-only context panel of later steps.
- **Type key:** `diet` (route `POST /profilee/{profilee}/questionnaire/diet`).
- **Size:** 27 questions: 24 single-choice radios, 1 multi-select (Q19) and 2 free-text (Q16, Q27). 25 are scored. Field names are `q1` ... `q27`.

MD;
$b .= "\n## 2. Field Definitions\n\nAnswers are submitted as `answers[qN]`. For radios the stored value is the **position** (`0`, `1`, `2`, `3`) of the chosen option as listed in section 6.\n\n".questionnaireFields($qs);
$b .= "## 3. Conditional Logic\n\n".conditionalTable($qs);
$b .= <<<'MD'
> Q16 is shown only when Q15 is answered `0` (Yes). The source text says "if your answer to question 15 is yes"; hiding it otherwise is an implementation decision.

## 4. Auto-Populated Fields

None. All 27 answers are user-entered.

## 5. Validation Rules

- Q1-Q15 and Q17-Q18, Q20-Q26 are required single choices; the value must be one of the option positions in section 6.
- Q19 is a multi-select. It is required (at least one choice). The source text says "select TWO" but the two-choice limit is **not enforced**: any number of choices is accepted.
- Q16 (cravings) and Q27 (anything else) are optional free text, up to 5000 characters, stored but **never scored**.
- Hidden answers (Q16 when Q15 is not Yes) are neither validated nor stored.

## 6. Calculations & Business Logic

### Scoring table

Each option carries three values: **D**iet / **C**arbohydrate / **I**nflammation. Option `value` is its position in the list.

MD;
$scoreRows = [];
foreach ($qs as $q) {
    if (empty($q['options']) || ! isset($q['options'][0]['scores'])) {
        continue;
    }
    foreach ($q['options'] as $o) {
        $scoreRows[] = ['`'.$q['key'].'`', $o['value'], $o['label'], $o['scores'][0], $o['scores'][1], $o['scores'][2]];
    }
}
$b .= table(['Field', 'Value', 'Choice', 'D', 'C', 'I'], $scoreRows);
$b .= <<<'MD'
### Formulas

```text
Question score (single choice)  = the D, C and I values of the chosen option
Question score (Q19 multi)      = mean of D, C and I over all chosen options
Diet Score          = average of the question D values       over answered scored questions
Carbohydrate Score  = average of the question C values       over answered scored questions
Inflammation Score  = average of the question I values       over answered scored questions
Total Score         = Diet Score + Carbohydrate Score + Inflammation Score
```

- **Inputs:** `q1`-`q15`, `q17`-`q26` (25 scored questions: 24 single-choice plus multi-select `q19`). `q16` and `q27` are excluded.
- **Rounding:** each of the three scores is rounded to 2 decimals; the total is the rounded sum of the three rounded scores.
- **Answered count:** `scores.answered` is the number of scored questions that contributed. Because every scored question is required, it is 25 on a complete questionnaire.
- **Range:** each score is between 0 and 4, so the total is between 0 and 12.
- **Recalculated** on every save. It is never user-editable.

## 7. Storage Requirements

MD;
$b .= "\n".storageTable('diet', $qs, true);
$b .= <<<'MD'
`scores` example: `{"diet": 2.71, "carbohydrate": 1.54, "inflammation": 1.96, "total": 6.21, "answered": 25}`.

## 8. Result Interpretation

- **Input fields:** the 25 scored answers (`q1`-`q15`, `q17`-`q26`).
- **Calculation method:** section 6.
- **Expected output:** four numbers (diet, carbohydrate, inflammation, total) shown as score tiles on the Diet tab and in Results & Reports.
- **Interpretation rules:** the source requirements define **no bands** (no "good / poor" cut-offs) and no text per score. In the scoring table, the healthier answer in each question receives the higher value for all three scores, so higher means more favourable. Show the numbers only; do not add labelled bands without a clinical definition.

## 9. Data Ownership & Source of Truth

| Data | Primary source | Rule |
| --- | --- | --- |
| Diet / Carbohydrate / Inflammation / Total scores | This questionnaire (derived) | Persist in `scores`; never re-entered. |
| Alcohol intake (Q4) vs GHLQ `alcohol` | Both | Different granularity (frequency vs yes/no). Keep both; do not derive one from the other. |
| Food intolerances (Q27) vs Initial `food_intolerance` | Both | Q27 is free text; Initial is a tick-box. Treat Q27 as the detail. |

## 10. Example Payload

MD;
$b .= exampleJson($qs, $svc);
write($out, '3 diet-questionnaire.md', $b);

// ============================================================ 4. GPPAQ
$def = QuestionnaireDefinitions::get('gppaq');
$qs = $svc->questions($def);
$b = header_('Physical Activity Questionnaire (GPPAQ) — Payload Specification', 'app/Support/Questionnaires/QuestionnaireDefinitions.php::gppaq, app/Services/QuestionnaireService.php::scoreGppaq');
$b .= <<<'MD'
## 1. Module Overview

- **Purpose:** classifies the Profilee's physical activity using the General Practice Physical Activity Questionnaire.
- **Workflow position:** step 2 (Questionnaires), fourth and last questionnaire. Saving it when the other three are complete unlocks Measurement.
- **Dependencies:** none.
- **Outputs:** `scores` = `{pai, work, exercise_band}`. `pai` is the **Physical Activity Index**: `Inactive`, `Moderately Inactive`, `Moderately Active` or `Active`.
- **Type key:** `gppaq` (route `POST /profilee/{profilee}/questionnaire/gppaq`).

MD;
$b .= "\n## 2. Field Definitions\n\nAnswers are submitted as `answers[<field>]`. Choice values are 0-based positions (the `sort_order` used by the classification).\n\n".questionnaireFields($qs);
$b .= "## 3. Conditional Logic\n\n".conditionalTable($qs);
$b .= <<<'MD'
## 4. Auto-Populated Fields

None.

## 5. Validation Rules

- `work_activity`, `walking_hours`, `cycling_hours`, `gym_hours`, `housework_hours`, `gardening_hours`, `walking_pace` and `relative_activity` are required single choices; the value must be one of the accepted positions.
- `occupation` (single-line), `barriers` (text area) are optional free text, up to 5000 characters, stored but not scored.
- The hours scale is shared by the five activity questions: `0` None, `1` Some but less than 1 hour, `2` 1 hour but less than 3 hours, `3` 3 hours or more.

## 6. Calculations & Business Logic

### Physical Activity Index (PAI)

```text
work         = work_activity                      (0-4)
exercise_band = max(cycling_hours, gym_hours)     (0-3)   -- recreational exercise
pai          = MATRIX[work][exercise_band]
```

| Work activity (`work_activity`) | Band 0 (none) | Band 1 (< 1 h) | Band 2 (1 to < 3 h) | Band 3 (3 h or more) |
| --- | --- | --- | --- | --- |
| 0 Not in employment | Inactive | Moderately Inactive | Moderately Active | Active |
| 1 Sitting | Inactive | Moderately Inactive | Moderately Active | Active |
| 2 Standing or walking | Inactive | Moderately Inactive | Moderately Active | Active |
| 3 Definite physical effort | Moderately Active | Active | Active | Active |
| 4 Vigorous physical activity | Active | Active | Active | Active |

- **Inputs:** `work_activity`, `cycling_hours`, `gym_hours`.
- **Not used in the index:** `walking_hours`, `housework_hours`, `gardening_hours`, `walking_pace`, `relative_activity`. They are stored for reporting.
- **Assumption to confirm:** the source defines the matrix but not which answers form the "exercise band". The implementation uses the higher of cycling and swimming/keep-fit/gym. Change `QuestionnaireService::scoreGppaq()` if the clinical definition differs.

## 7. Storage Requirements

MD;
$b .= "\n".storageTable('gppaq', $qs, true);
$b .= <<<'MD'
`scores` example: `{"pai": "Moderately Active", "work": 1, "exercise_band": 2}`. `pai` is `null` when `work_activity` is missing.

## 8. Result Interpretation

- **Input fields:** `work_activity`, `cycling_hours`, `gym_hours`.
- **Calculation method:** the matrix above.
- **Expected output:** one of four classifications, shown on the GPPAQ tab, in the read-only context panel ("Physical Activity Index") and in Results & Reports.
- **Interpretation rules:** `Inactive` and `Moderately Inactive` indicate insufficient activity; `Moderately Active` and `Active` indicate the recommended level is met or exceeded. The source defines no further text.

## 9. Data Ownership & Source of Truth

| Data | Primary source | Rule |
| --- | --- | --- |
| Physical Activity Index | This questionnaire (derived) | Persisted in `scores`; shown elsewhere read-only. |
| "Exercised this morning", "Type of exercise" | **Measurement** | Session-specific, so they stay in Measurement and are not asked here. |
| Job / occupation | This questionnaire | Single source. |

## 10. Example Payload

MD;
$b .= exampleJson($qs, $svc);
write($out, '4 physical-activity-questionnaire.md', $b);

echo "done\n";
