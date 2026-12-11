<?php

/*
 * Generates documentation/payloads/5 measurement.md and 6 body-composition.md.
 * Run: php scripts/docs/gen-payload-assessments.php
 */

require __DIR__.'/../../vendor/autoload.php';

use App\Models\BodyCompositionSegmental as Seg;
use App\Services\MeasurementCalculator;

$out = realpath(__DIR__.'/../../documentation/payloads');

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

/**
 * Row keys: f=field, l=label, t=type, r=required, d=default, min, max, a=accepted, v=validation,
 * cond=conditional logic, s=data source, n=notes, st=storage type, sn=storage note
 */
function fieldTable(array $rows): string
{
    $head = ['Field Name', 'Label', 'Data Type', 'Required', 'Default Value', 'Minimum Value', 'Maximum Value', 'Accepted Values', 'Validation Rules', 'Conditional Logic', 'Data Source', 'Notes'];
    $body = [];
    foreach ($rows as $r) {
        $body[] = ["`{$r['f']}`", $r['l'], $r['t'], $r['r'] ?? 'No', $r['d'] ?? '—', $r['min'] ?? '—', $r['max'] ?? '—', $r['a'] ?? '—', $r['v'] ?? '—', $r['cond'] ?? '—', $r['s'] ?? 'User Input', $r['n'] ?? '—'];
    }

    return table($head, $body);
}

function storageTable(array $rows, array $extra = []): string
{
    $body = [];
    foreach ($rows as $r) {
        $body[] = ["`{$r['f']}`", $r['st'], $r['sn'] ?? '—'];
    }

    return table(['Field / Column', 'Storage Type', 'Notes'], array_merge($body, $extra));
}

function head_(string $title, string $sources): string
{
    return "# {$title}\n\n> **Source of truth** for this module's payload, validation, storage and reporting.\n> Extracted from the implementation ({$sources}) and the workflow specifications under `documentation/markdowns/`.\n> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.\n\n";
}

// ====================================================================== MEASUREMENT
$m = [
    ['f' => 'measurement_date', 'l' => 'Measurement date', 't' => 'date', 'r' => 'Yes', 'd' => 'Today (form default)', 'max' => 'Today', 'v' => 'required|date|before_or_equal:today', 's' => 'User Input', 'n' => 'A Profilee may have many Measurements; the latest by date then id is "the latest Measurement".', 'st' => 'Database Field'],
    ['f' => 'electrical_implant', 't' => 'boolean', 'l' => 'Has an electrical implant', 'd' => 'false', 'v' => 'boolean', 'n' => 'Unchecked checkbox is submitted as false.', 'st' => 'Database Field', 'sn' => 'Persisted. Informational flag; does not change any calculation.'],
    ['f' => 'exercised_this_morning', 't' => 'boolean', 'l' => 'Exercised this morning', 'd' => 'false', 'v' => 'boolean', 'n' => 'Session-specific, so it is asked here and not in GPPAQ.', 'st' => 'Database Field'],
    ['f' => 'height_cm', 'l' => 'Height', 't' => 'decimal(6,2) cm', 'r' => 'Yes (unless `height_ft_in` is given)', 'd' => 'Latest Measurement height_cm (new record)', 'min' => '20', 'max' => '250', 'v' => 'required_without:height_ft_in|nullable|numeric|between:20,250', 'cond' => 'Two-way sync with `height_ft_in` in the UI.', 's' => 'User Input (pre-filled from latest Measurement)', 'n' => '**Source of truth for height.** Reused by Body Composition. When empty and `height_ft_in` is valid, the server fills it from ft/in.', 'st' => 'Database Field'],
    ['f' => 'height_ft_in', 'l' => 'Height (ft / in)', 't' => 'string(20)', 'd' => 'Derived from `height_cm`', 'v' => 'nullable|string|max:20; must parse as feet 0-8 and inches below 12', 'a' => "`5'9`, `5'9\"`, `5ft 9in`", 'cond' => 'Edits update `height_cm` on change; `height_cm` edits update this field.', 's' => 'User Input / Auto-Generated', 'n' => "Stored normalised, e.g. `5'9\"`. 12 inches rolls over to the next foot.", 'st' => 'Database Field', 'sn' => 'Derived from `height_cm` on save (overwrites the typed text).'],
    ['f' => 'weight_kg', 'l' => 'Weight', 't' => 'decimal(5,1) kg', 'r' => 'Yes', 'min' => '20', 'max' => '350', 'v' => 'required|numeric|between:20,350', 's' => 'User Input', 'n' => '**Source of truth for weight.** Reused by Body Composition. Added to this module when the workflow moved Measurement before Body Composition.', 'st' => 'Database Field'],
    ['f' => 'waist_circumference', 'l' => 'Waist', 't' => 'decimal(6,2) cm', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'hip_circumference', 'l' => 'Hip', 't' => 'decimal(6,2) cm', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'waist_to_hip_ratio', 'l' => 'Waist-to-hip ratio', 't' => 'decimal(5,3)', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Empty unless waist and hip are both greater than 0.', 's' => 'Auto-Generated', 'n' => 'Read-only field, recalculated live in the browser and on the server.', 'st' => 'Calculated Field', 'sn' => 'Persisted (derived).'],
    ['f' => 'type_of_exercise', 'l' => 'Type of exercise', 't' => 'text', 'max' => '5000 chars', 'v' => 'nullable|string|max:5000', 'st' => 'Database Field'],
    ['f' => 'body_analyser_comments', 'l' => 'Body analyser comments', 't' => 'text', 'max' => '5000 chars', 'v' => 'nullable|string|max:5000', 'st' => 'Database Field'],
    ['f' => 'systolic_bp', 'l' => 'Systolic', 't' => 'integer mmHg', 'min' => '50', 'max' => '300', 'v' => 'nullable|integer|between:50,300; must be greater than `diastolic_bp` when both given', 'st' => 'Database Field'],
    ['f' => 'diastolic_bp', 'l' => 'Diastolic', 't' => 'integer mmHg', 'min' => '30', 'max' => '200', 'v' => 'nullable|integer|between:30,200', 'st' => 'Database Field'],
    ['f' => 'heart_rate', 'l' => 'Resting heart rate', 't' => 'integer bpm', 'min' => '20', 'max' => '300', 'v' => 'nullable|integer|between:20,300', 'st' => 'Database Field'],
    ['f' => 'mean_arterial_pressure', 'l' => 'Mean arterial pressure (MAP)', 't' => 'decimal(6,2) mmHg', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Empty unless systolic and diastolic are both non-zero.', 's' => 'Auto-Generated', 'st' => 'Calculated Field', 'sn' => 'Persisted (derived).'],
    ['f' => 'blood_pressure_comments', 'l' => 'Blood pressure comments', 't' => 'text', 'max' => '5000 chars', 'v' => 'nullable|string|max:5000', 'st' => 'Database Field'],
    ['f' => 'bp_alert_triggered', 'l' => 'Outside recommended range (badge)', 't' => 'boolean', 'd' => 'false', 'v' => 'not accepted from input', 'cond' => 'See section 8 for the ranges.', 's' => 'Auto-Generated', 'n' => 'The form shows a live badge; the server value is authoritative.', 'st' => 'Calculated Field', 'sn' => 'Persisted (derived). Uses Profilee gender for the heart-rate lower limit.'],
    ['f' => 'patient_advised', 'l' => 'Advised to see a GP', 't' => 'boolean', 'd' => 'false', 'v' => 'boolean', 'n' => 'Column name kept from the source specification.', 'st' => 'Database Field'],
    ['f' => 'hba1c_mmol', 'l' => 'HbA1c', 't' => 'decimal(6,2) mmol/mol', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'hba1c_percent', 'l' => 'HbA1c', 't' => 'decimal(5,2) %', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'cond' => 'The form fills it from `hba1c_mmol` as you type; clearing mmol/mol clears it. It stays editable.', 's' => 'User Input (form-calculated)', 'n' => 'The server stores exactly what is submitted; it does not recompute it.', 'st' => 'Database Field', 'sn' => 'Persisted as submitted (form-calculated default).'],
    ['f' => 'cholesterol', 'l' => 'Total cholesterol', 't' => 'decimal(6,2) mmol/L', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'hdl', 'l' => 'HDL cholesterol', 't' => 'decimal(6,2) mmol/L', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'chol_hdl_ratio', 'l' => 'Cholesterol : HDL ratio', 't' => 'decimal(5,2)', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Only when cholesterol and HDL are present and HDL > 0.', 's' => 'Auto-Generated', 'st' => 'Calculated Field', 'sn' => 'Persisted (derived).'],
    ['f' => 'triglycerides', 'l' => 'Triglycerides', 't' => 'decimal(6,2) mmol/L', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'ldl', 'l' => 'LDL cholesterol', 't' => 'decimal(6,2) mmol/L', 'min' => '0', 'max' => '9999', 'v' => 'nullable|numeric|min:0|max:9999', 'st' => 'Database Field'],
    ['f' => 'ldl_hdl_ratio', 'l' => 'LDL : HDL ratio', 't' => 'decimal(5,2)', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Only when LDL and HDL are present and HDL > 0.', 's' => 'Auto-Generated', 'st' => 'Calculated Field', 'sn' => 'Persisted (derived).'],
    ['f' => 'cardiac_risk_assessment', 'l' => 'Cardiac risk assessment', 't' => 'text', 'max' => '5000 chars', 'v' => 'nullable|string|max:5000', 'st' => 'Database Field'],
    ['f' => 'clinical_measures_taken_by', 'l' => 'Clinical measures taken by', 't' => 'string(255)', 'max' => '255 chars', 'v' => 'nullable|string|max:255', 'st' => 'Database Field'],
];

$b = head_('Measurement — Payload Specification', '`app/Http/Requests/ProfileeMeasurementRequest.php`, `app/Services/MeasurementCalculator.php`, `app/Services/ProfileeMeasurementService.php`, migrations `create_anthropometrics_table` + `rename_anthropometrics_to_measurements_table`');
$b .= <<<'MD'
## 1. Module Overview

- **Purpose:** records the Profilee's physical and clinical measurements. It is the **primary source of height and weight** for the rest of the assessment.
- **Workflow position:** step 3. It unlocks when all four questionnaires are complete (`403` otherwise) and comes **before** Body Composition. It replaced the module formerly called Anthropometrics (table `anthropometrics` renamed to `measurements`).
- **Dependencies:** Profilee (date of birth, gender, both shown read-only); questionnaires (read-only context panel). Previous Measurement (height pre-fill for a new record).
- **Outputs:** one stored record per measurement session, with derived ratios and a blood-pressure alert. Body Composition pre-fills height and weight from the latest record. Results & Reports prints the latest record.
- **Cardinality:** many Measurements per Profilee. Each can be edited or soft-deleted. Route prefix `/profilee/{profilee}/measurement`.
- **Error bag:** `measurement` (so field names do not collide with other tabs).

## 2. Field Definitions

All values are submitted as top-level form fields.

MD;
$b .= fieldTable($m);
$b .= <<<'MD'
Read-only on the form but **not stored** here: `age` (calculated from Profilee date of birth on the current date) and `gender` (Profilee).

## 3. Conditional Logic

| Trigger Field | Trigger Value | Affected Field(s) | Behavior |
| --- | --- | --- | --- |
| `height_cm` | any number | `height_ft_in` | Field is recomputed as `ft'in"` while typing. |
| `height_ft_in` | valid text (on change) | `height_cm`, `height_ft_in` | `height_cm` is set from ft/in; the text is normalised. Invalid text marks the field invalid and leaves cm unchanged. |
| `waist_circumference`, `hip_circumference` | both > 0 | `waist_to_hip_ratio` | Ratio is calculated live; otherwise cleared. |
| `systolic_bp`, `diastolic_bp` | both non-zero | `mean_arterial_pressure` | MAP is calculated live; otherwise cleared. |
| `systolic_bp`, `diastolic_bp`, `heart_rate` | outside the ranges in section 8 | "Outside recommended range" badge | Badge shown; `bp_alert_triggered` set on save. |
| `hba1c_mmol` | number / empty | `hba1c_percent` | Filled with `(0.09148 x mmol) + 2.152` to 2 decimals, or cleared when empty. Still editable. |
| `cholesterol`, `hdl` | both present, HDL > 0 | `chol_hdl_ratio` | Calculated live; otherwise cleared. |
| `ldl`, `hdl` | both present, HDL > 0 | `ldl_hdl_ratio` | Calculated live; otherwise cleared. |

## 4. Auto-Populated Fields

| Field | Source | Notes |
| --- | --- | --- |
| `age` (display only) | Profilee `dob` | `diffInYears(dob, today)`; `0` without a date of birth. Not stored on the Measurement. |
| `gender` (display only) | Profilee `gender` | Not stored on the Measurement. Used server-side to pick the heart-rate limit for the alert. |
| `height_cm` | Previous (latest) Measurement `height_cm` | Pre-fill for a **new** record only; editable. |
| `height_ft_in` | `height_cm` | Derived. |
| `measurement_date` | Today | Form default. |
| `waist_to_hip_ratio`, `mean_arterial_pressure`, `chol_hdl_ratio`, `ldl_hdl_ratio`, `bp_alert_triggered` | Calculated | Section 6. |
| `hba1c_percent` | `hba1c_mmol` | Form-filled, editable. |

## 5. Validation Rules

- **Required:** `measurement_date`, `weight_kg`, and `height_cm` (or a valid `height_ft_in`).
- **Ranges:** height 20-250 cm; weight 20-350 kg; systolic 50-300; diastolic 30-200; heart rate 20-300; every decimal lab/circumference value 0-9999.
- **Cross-field:** systolic must be greater than diastolic when both are supplied (error reported on `systolic_bp`).
- **Date:** `measurement_date` cannot be in the future.
- **Text:** free-text fields max 5000 characters; `clinical_measures_taken_by` max 255.
- **Format:** `height_ft_in` must match `5'9`, `5'9"` or `5ft 9in`, feet 0-8, inches 0-11.
- **Booleans:** missing checkbox values are treated as `false`.
- **Not accepted from input:** `waist_to_hip_ratio`, `mean_arterial_pressure`, `chol_hdl_ratio`, `ldl_hdl_ratio`, `bp_alert_triggered` (always recalculated).

## 6. Calculations & Business Logic

| Name | Calculation | Inputs | Dependencies | Output |
| --- | --- | --- | --- | --- |
| Waist-to-Hip Ratio | `round(waist / hip, 3)` | `waist_circumference`, `hip_circumference` | Both > 0 | `waist_to_hip_ratio` (null otherwise) |
| Mean Arterial Pressure | `round(DBP + ((SBP - DBP) / 3), 2)` | `systolic_bp`, `diastolic_bp` | Both non-zero | `mean_arterial_pressure` (null otherwise) |
| HbA1c percentage | `round((0.09148 x mmol) + 2.152, 2)` | `hba1c_mmol` | Form-side only (server stores the submitted value) | `hba1c_percent` |
| Cholesterol / HDL ratio | `round(cholesterol / hdl, 2)` | `cholesterol`, `hdl` | HDL > 0. A supplied ratio is kept only when cholesterol or HDL is missing | `chol_hdl_ratio` |
| LDL / HDL ratio | `round(ldl / hdl, 2)` | `ldl`, `hdl` | HDL > 0. A supplied ratio is kept only when LDL or HDL is missing | `ldl_hdl_ratio` |
| Height conversion | cm to ft/in: `total_in = cm / 2.54`, `ft = floor(total_in / 12)`, `in = round(total_in mod 12)`, 12 in rolls over. ft/in to cm: `round(((ft x 12) + in) x 2.54, 1)` | `height_cm` / `height_ft_in` | Feet 0-8, inches < 12 | `height_ft_in` / `height_cm` |
| BP alert | `true` if any reading is outside its range (section 8) | `systolic_bp`, `diastolic_bp`, MAP, `heart_rate`, Profilee gender | Missing readings are ignored | `bp_alert_triggered` |

All calculations run in the browser (`public/js/assessment/measurement.js`) for live display **and** on the server (`MeasurementCalculator`) for integrity. Change both together.

## 7. Storage Requirements

MD;
$b .= storageTable($m, [
    ['`id`, `profilee_id`', 'System Generated', '`profilee_id` is a cascading foreign key to `profilees`; index on (`profilee_id`, `measurement_date`).'],
    ['`created_by`, `updated_by`, `deleted_by`, timestamps, `deleted_at`', 'System Generated', 'Audit columns and soft delete.'],
    ['`age`, `gender` (form display)', 'Read-Only Display Field', 'Shown on the form, never stored here.'],
    ['Questionnaire context panel', 'Read-Only Display Field', 'Smoker, alcohol, general health, sleep quality, Physical Activity Index and diet total score from the questionnaires.'],
]);
$b .= <<<'MD'
## 8. Result Interpretation

### Blood pressure alert

The source specification references recommended ranges ("section 1.3") but does not list them. The implemented ranges are common clinical reference values, held in one constant (`MeasurementCalculator::BP_LIMITS`). **Confirm them clinically.**

MD;
$lim = MeasurementCalculator::BP_LIMITS;
$b .= table(['Reading', 'Lower limit', 'Upper limit', 'Alert when'], [
    ['Systolic (mmHg)', $lim['systolic']['min'], $lim['systolic']['max'], 'below lower or above upper'],
    ['Diastolic (mmHg)', $lim['diastolic']['min'], $lim['diastolic']['max'], 'below lower or above upper'],
    ['Mean arterial pressure (mmHg)', $lim['map']['min'], $lim['map']['max'], 'below lower or above upper'],
    ['Heart rate, Male (bpm)', $lim['heart_rate']['Male']['min'], $lim['heart_rate']['Male']['max'], 'below lower or above upper'],
    ['Heart rate, Female (bpm)', $lim['heart_rate']['Female']['min'], $lim['heart_rate']['Female']['max'], 'below lower or above upper'],
    ['Heart rate, other / unknown gender (bpm)', $lim['heart_rate']['default']['min'], $lim['heart_rate']['default']['max'], 'below lower or above upper'],
]);
$b .= <<<'MD'
- **Input fields:** `systolic_bp`, `diastolic_bp`, MAP, `heart_rate`, Profilee gender.
- **Calculation method:** any single reading outside its range sets `bp_alert_triggered = true`; a missing reading is skipped.
- **Expected output:** a red "Outside recommended range" badge on the form, a "BP alert" marker in the measurement history, and a red badge in Results & Reports.
- **Other indicators:** waist-to-hip ratio, HbA1c and the cholesterol ratios are shown as numbers only. The source defines **no reference ranges or risk bands** for them, so none are applied.

## 9. Data Ownership & Source of Truth

| Data | Primary source | Rule |
| --- | --- | --- |
| Date of birth, age, gender | **Profilee Information** | Never entered here. |
| **Height, weight** | **This module** | Entered once; Body Composition pre-fills from the latest Measurement. Do not ask for them again elsewhere. |
| Blood pressure, heart rate, lipids, HbA1c, waist, hip | **This module** | Only stored here. |
| Smoking, alcohol, medical history | Questionnaires | Shown read-only as context; not asked again. |
| Weight in Body Composition | Pre-filled copy | `body_compositions.weight_kg` is a snapshot taken when the record is saved; editing it does not update the Measurement. |
| Height in `/demo` Body Composition API form | Separate | The public demo form posts directly to the external API and is unrelated to this module. |

## 10. Example Payload

```json
{
  "measurement_date": "2026-05-14",
  "electrical_implant": false,
  "exercised_this_morning": false,
  "height_cm": 175.3,
  "height_ft_in": "5'9\"",
  "weight_kg": 80,
  "waist_circumference": 80,
  "hip_circumference": 100,
  "systolic_bp": 150,
  "diastolic_bp": 90,
  "heart_rate": 70,
  "patient_advised": false,
  "hba1c_mmol": 48,
  "hba1c_percent": 6.54,
  "cholesterol": 5,
  "hdl": 1.25,
  "ldl": 3,
  "triglycerides": 1.1,
  "clinical_measures_taken_by": "Jane Smith"
}
```

Derived on save from the example: `waist_to_hip_ratio` 0.800, `mean_arterial_pressure` 110.00, `chol_hdl_ratio` 4.00, `ldl_hdl_ratio` 2.40, `bp_alert_triggered` true (systolic 150 is above 140).
MD;
file_put_contents($out.DIRECTORY_SEPARATOR.'5 measurement.md', rtrim($b)."\n");
echo "wrote 5 measurement.md\n";

// ====================================================================== BODY COMPOSITION
$bc = [
    ['f' => 'measurement_date', 'l' => 'Measurement date', 't' => 'date', 'r' => 'Yes', 'd' => 'Today (form default)', 'max' => 'Today', 'v' => 'required|date|before_or_equal:today', 'n' => 'Age is calculated on this date.', 'st' => 'Database Field'],
    ['f' => 'age', 'l' => 'Age', 't' => 'unsigned tinyint (years)', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Recomputed when `measurement_date` changes.', 's' => 'Profilee Information (`dob`)', 'n' => '`diffInYears(dob, measurement_date)`; `0` when the Profilee has no date of birth or it is after the measurement date.', 'st' => 'Calculated Field', 'sn' => 'Persisted so the record keeps the age at measurement.'],
    ['f' => 'gender', 'l' => 'Gender', 't' => 'enum', 'r' => 'Yes', 'a' => '`Male`, `Female`', 'v' => 'required|in:Male,Female', 'cond' => 'Hidden (read-only, forced) when the Profilee gender is Male or Female. A select is shown only when the Profilee gender is `Other` / empty.', 's' => 'Profilee Information', 'n' => 'The server overwrites any submitted value with the Profilee gender when it is Male/Female.', 'st' => 'Database Field', 'sn' => 'Persisted snapshot.'],
    ['f' => 'height_cm', 'l' => 'Height', 't' => 'decimal(5,1) cm', 'r' => 'Yes', 'd' => 'Latest Measurement `height_cm`', 'min' => '20', 'max' => '250', 'v' => 'required|numeric|between:20,250', 'cond' => 'Two-way sync with `height_inch`.', 's' => 'Measurement (pre-fill), editable', 'n' => 'Snapshot at the time of the record. Editing it does not change the Measurement.', 'st' => 'Database Field'],
    ['f' => 'height_inch', 'l' => 'Height', 't' => 'decimal(5,1) inch', 'd' => '`round(height_cm / 2.54, 1)`', 'v' => 'not validated; recomputed from `height_cm` on save', 'cond' => 'Typing inches sets cm (`round(inch x 2.54, 1)`); typing cm sets inches.', 's' => 'Measurement (derived)', 'st' => 'Calculated Field'],
    ['f' => 'weight_kg', 'l' => 'Weight', 't' => 'decimal(5,1) kg', 'r' => 'Yes', 'd' => 'Latest Measurement `weight_kg`', 'min' => '20', 'max' => '350', 'v' => 'required|numeric|between:20,350', 's' => 'Measurement (pre-fill), editable', 'st' => 'Database Field'],
    ['f' => 'body_type', 'l' => 'Body type', 't' => 'enum', 'r' => 'Yes', 'd' => 'Normal', 'a' => '`Normal`, `Athletic`', 'v' => 'required|in:Normal,Athletic', 'n' => 'Device body-type setting.', 'st' => 'Database Field'],
    ['f' => 'body_fat_percentage', 'l' => 'Body fat', 't' => 'decimal(4,1) %', 'min' => '3', 'max' => '75', 'v' => 'nullable|numeric|between:3,75', 'n' => 'Drives fat mass, FFM, FFMI and Katch-McArdle BMR.', 'st' => 'Database Field'],
    ['f' => 'fat_mass_kg', 'l' => 'Fat mass', 't' => 'decimal(5,1) kg', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Only when body fat % and weight are present; otherwise null.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'bmi', 'l' => 'BMI', 't' => 'decimal(4,1) kg/m²', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs weight and height > 0.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'fat_free_mass_kg', 'l' => 'Fat-free mass (FFM)', 't' => 'decimal(5,1) kg', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs body fat %; otherwise null.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'lean_body_mass_kg', 'l' => 'Lean body mass', 't' => 'decimal(5,1) kg', 'min' => '15', 'max' => '150', 'v' => 'nullable|numeric|between:15,150', 'n' => 'Never derived.', 'st' => 'Database Field'],
    ['f' => 'muscle_mass_kg', 'l' => 'Muscle mass', 't' => 'decimal(5,1) kg', 'min' => '10', 'max' => '100', 'v' => 'nullable|numeric|between:10,100', 'st' => 'Database Field'],
    ['f' => 'muscle_mass_percentage', 'l' => 'Muscle mass', 't' => 'decimal(4,1) %', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Empty when muscle mass is missing.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'ffmi', 'l' => 'FFMI', 't' => 'decimal(4,1) kg/m²', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs body fat %.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'skeletal_muscle_mass_kg', 'l' => 'Skeletal muscle mass (SMM)', 't' => 'decimal(5,1) kg', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs ICW > 0 (so needs ECW).', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'visceral_fat_score', 'l' => 'Visceral fat score', 't' => 'unsigned tinyint', 'min' => '1', 'max' => '59', 'v' => 'nullable|integer|between:1,59', 'st' => 'Database Field'],
    ['f' => 'bone_mass_kg', 'l' => 'Bone mass', 't' => 'decimal(3,1) kg', 'min' => '0.5', 'max' => '5', 'v' => 'nullable|numeric|between:0.5,5', 'st' => 'Database Field'],
    ['f' => 'total_body_water_kg', 'l' => 'Total body water (TBW)', 't' => 'decimal(5,1) L', 'd' => 'Calculated (Watson)', 'v' => 'not accepted from input', 'cond' => 'Needs weight, height and gender.', 's' => 'Auto-Generated', 'n' => 'Stored in a `_kg` column but the unit is litres.', 'st' => 'Calculated Field'],
    ['f' => 'total_body_water_percentage', 'l' => 'TBW share of weight', 't' => 'decimal(4,1) %', 'd' => 'Calculated', 'v' => 'not accepted from input', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'extracellular_water_kg', 'l' => 'Extracellular water (ECW)', 't' => 'decimal(5,1) L', 'min' => '5', 'max' => '30', 'v' => 'nullable|numeric|between:5,30', 'st' => 'Database Field'],
    ['f' => 'intracellular_water_kg', 'l' => 'Intracellular water (ICW)', 't' => 'decimal(5,1) L', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Only when ECW and TBW are present; otherwise null.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'ecw_icw_ratio', 'l' => 'ECW : ICW ratio', 't' => 'decimal(4,2)', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs ICW > 0.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'ecw_tbw_ratio', 'l' => 'ECW : TBW ratio', 't' => 'decimal(5,3)', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs ECW and TBW > 0.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'phase_angle', 'l' => 'Phase angle', 't' => 'decimal(4,1) degrees', 'min' => '1', 'max' => '15', 'v' => 'nullable|numeric|between:1,15', 'st' => 'Database Field'],
    ['f' => 'bmr_kcal', 'l' => 'BMR (Mifflin-St Jeor)', 't' => 'unsigned smallint kcal', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs weight, height, gender.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'bmr_katch_kcal', 'l' => 'BMR (Katch-McArdle)', 't' => 'unsigned smallint kcal', 'd' => 'Calculated', 'v' => 'not accepted from input', 'cond' => 'Needs body fat %.', 's' => 'Auto-Generated', 'st' => 'Calculated Field'],
    ['f' => 'tanita_bmr_kcal', 'l' => 'Device BMR', 't' => 'unsigned smallint kcal', 'min' => '0', 'max' => '65535', 'v' => 'nullable|integer|min:0|max:65535', 'st' => 'Database Field'],
    ['f' => 'tanita_bmr_kj', 'l' => 'Device BMR', 't' => 'unsigned smallint kJ', 'min' => '0', 'max' => '65535', 'v' => 'nullable|integer|min:0|max:65535', 'cond' => 'Filled with `round(kcal x 4.184)` while the field has not been typed in and kcal is present.', 's' => 'User Input / Auto-Generated', 'n' => 'Server rule: a submitted kJ is kept; otherwise derived from kcal.', 'st' => 'Database Field'],
    ['f' => 'basal_metabolic_rate', 'l' => 'Device BMR (analyser)', 't' => 'unsigned smallint kcal', 'min' => '0', 'max' => '65535', 'v' => 'nullable|integer|min:0|max:65535', 'st' => 'Database Field'],
    ['f' => 'metabolic_age', 'l' => 'Metabolic age', 't' => 'unsigned tinyint years', 'min' => '12', 'max' => '90', 'v' => 'nullable|integer|between:12,90', 'n' => 'The source mentions "API 1 to 120" for the external API; this form uses 12-90.', 'st' => 'Database Field'],
    ['f' => 'metabolic_age_difference', 'l' => 'Metabolic age difference', 't' => 'integer (years)', 'd' => 'Calculated at read time', 'v' => 'not accepted from input', 'cond' => 'Needs `metabolic_age`.', 's' => 'Auto-Generated', 'n' => '`age - metabolic_age`. Positive = "N yrs younger", negative = "N yrs older", zero = "same as actual". Model accessors `metabolic_age_difference` and `metabolic_age_label`.', 'st' => 'Calculated Field', 'sn' => 'Not stored (model attribute computed on read).'],
    ['f' => 'physique_rating', 'l' => 'Physique rating', 't' => 'unsigned tinyint', 'min' => '11', 'max' => '69', 'v' => 'nullable|integer|between:11,69; last digit 1-9', 'n' => 'Physique Rating Chart code (`documentation/.slider-bar-reference.md` section 11): tens digit = fat row 1 Obese, 2 Over fat, 3-4 Healthy, 5 Under fat, 6 Low fat; units digit = muscle column 1-9 (1-3 "-", 4-6 "0", 7-9 "+"). Stored in `body_composition_segmentals`. A value saved earlier on the 1-9 scale is shown as legacy and is not sent to the provider.', 'st' => 'Database Field'],
];

$segRows = [];
foreach (Seg::SEGMENTS as $key => $label) {
    foreach (Seg::ENTRY_SUFFIXES as $suffix => $suffixLabel) {
        $isScore = str_contains($suffix, 'score');
        $segRows[] = [
            'f' => "{$key}_{$suffix}", 'l' => "{$label}: {$suffixLabel}",
            't' => $isScore ? 'decimal(8,2) score' : 'decimal(8,2) kg',
            'min' => $isScore ? '-4' : '0', 'max' => $isScore ? '4' : '9999',
            'v' => $isScore ? 'nullable|numeric|between:-4,4' : 'nullable|numeric|min:0|max:9999',
            'n' => $isScore ? 'Device score; a negative score means below the reference.' : '—',
            'st' => 'Database Field', 'sn' => 'Table `body_composition_segmentals`.',
        ];
    }
}

$b = head_('Body Composition — Payload Specification', '`app/Http/Requests/ProfileeBodyCompositionRequest.php`, `app/Services/BodyCompositionCalculator.php`, `app/Services/ProfileeBodyCompositionService.php`, `app/Models/BodyComposition.php`, `app/Models/BodyCompositionSegmental.php`');
$b .= <<<'MD'
## 1. Module Overview

- **Purpose:** records body composition analyser values and derives the metrics (BMI, fat mass, FFM, FFMI, muscle %, SMM, total body water, ECW/ICW, two BMRs, metabolic age difference) plus a five-segment analysis. It focuses on analysis; it does **not** re-collect information that exists elsewhere.
- **Workflow position:** step 4. It unlocks when all four questionnaires **and** at least one Measurement exist (`403` otherwise). Saving it opens Results & Reports.
- **Dependencies:**
  - **Profilee** supplies date of birth (for age) and gender.
  - **Latest Measurement** supplies height and weight (pre-fill, editable).
  - **Questionnaires** supply read-only context only.
- **Outputs:** one stored record per measurement session plus one segmental record; the latest is printed in Results & Reports.
- **Cardinality:** many per Profilee; each can be edited or soft-deleted. Route prefix `/profilee/{profilee}/body-composition`. Error bag `bodyComposition`.

## 2. Field Definitions

### 2.1 Main record (`body_compositions`)

MD;
$b .= fieldTable($bc);
$b .= "### 2.2 Segmental analysis (`body_composition_segmentals`, one row per body composition)\n\nFive segments: left arm, right arm, trunk, left leg, right leg. Submitted as top-level fields named `<segment>_<suffix>`.\n\n";
$b .= fieldTable($segRows);
$b .= <<<'MD'
**Stored but not shown in the entry form** (for device imports, never validated, null unless an import fills them): `<segment>_fat_percent`, `<segment>_fat_amount`, `<segment>_free_fat_score` for each of the five segments. The summary table shows **Fat Mass** from `<segment>_fat_amount` when present, otherwise from `<segment>_fat_mass_kg`.

## 3. Conditional Logic

| Trigger Field | Trigger Value | Affected Field(s) | Behavior |
| --- | --- | --- | --- |
| Profilee `gender` | `Male` or `Female` | `gender` | Read-only display plus a hidden field carrying the Profilee value. |
| Profilee `gender` | `Other` / empty | `gender` | A required `Male`/`Female` select is shown for the formulas. |
| `height_cm` | any number | `height_inch` | Inches recomputed live. |
| `height_inch` | any number | `height_cm` | Centimetres recomputed live. |
| `measurement_date` | any date | `age` and every age-dependent value (TBW, BMR, metabolic age difference) | Recomputed live and on save. |
| `body_fat_percentage` | empty | `fat_mass_kg`, `fat_free_mass_kg`, `ffmi`, `bmr_katch_kcal` | Cleared (null). |
| `extracellular_water_kg` | empty | `intracellular_water_kg`, `skeletal_muscle_mass_kg`, `ecw_icw_ratio` | Cleared. `ecw_tbw_ratio` also needs ECW. |
| `muscle_mass_kg` | empty | `muscle_mass_percentage` | Cleared. |
| `tanita_bmr_kcal` | number, `tanita_bmr_kj` untouched | `tanita_bmr_kj` | Filled with `round(kcal x 4.184)`; typing a kJ value stops the auto-fill. |
| `metabolic_age` | number | Metabolic age difference text | "N yrs younger / older / same as actual". |

## 4. Auto-Populated Fields

| Field | Source | Notes |
| --- | --- | --- |
| `age` | Profilee `dob` + `measurement_date` | `diffInYears`; 0 without a date of birth. Never typed. |
| `gender` | Profilee `gender` | Forced server-side when Male/Female. |
| `height_cm` | **Latest Measurement** `height_cm` | New record only; editable. When editing an existing record, its own stored value is shown. |
| `height_inch` | Derived from `height_cm` | `round(cm / 2.54, 1)`. |
| `weight_kg` | **Latest Measurement** `weight_kg` | New record only; editable. |
| `measurement_date` | Today | Form default. |
| All calculated fields | Section 6 | Read-only. |
| Lifestyle context panel | Questionnaires | Smoker, alcohol, general health, sleep quality, Physical Activity Index, diet total (display only). |

> Pre-filled height and weight are **snapshots**. Changing them here does not change the Measurement, and a later Measurement does not change an existing Body Composition record.

## 5. Validation Rules

- **Required:** `measurement_date`, `gender` (auto), `height_cm`, `weight_kg`, `body_type`.
- **Ranges:** see the Minimum / Maximum columns in section 2.
- **Date:** `measurement_date` cannot be in the future.
- **Enums:** `gender` in {Male, Female}; `body_type` in {Normal, Athletic}.
- **Integers:** `visceral_fat_score`, `metabolic_age`, `physique_rating`, the three device BMR fields.
- **Segmental fields:** `<segment>_muscle_score` and `<segment>_fat_score` are `nullable|numeric|between:-4,4`; `<segment>_muscle_mass_kg` and `<segment>_fat_mass_kg` are `nullable|numeric|min:0|max:9999`.
- **Not accepted from input** (always recalculated): `age`, `height_inch`, `fat_mass_kg`, `bmi`, `fat_free_mass_kg`, `muscle_mass_percentage`, `ffmi`, `skeletal_muscle_mass_kg`, `total_body_water_kg`, `total_body_water_percentage`, `intracellular_water_kg`, `ecw_icw_ratio`, `ecw_tbw_ratio`, `bmr_kcal`, `bmr_katch_kcal`.
- **Workflow guard:** `403` unless the questionnaires are complete and a Measurement exists.

## 6. Calculations & Business Logic

Let `W` = weight (kg), `H` = height (cm), `h` = `H / 100`, `BF` = body fat %, `age` = section 4, `G` = gender. Intermediate values are **unrounded**; only the stored output is rounded.

| Name | Calculation | Inputs / dependencies | Output |
| --- | --- | --- | --- |
| Age | whole years between `dob` and `measurement_date`; 0 if no dob | Profilee `dob` | `age` |
| Height (inch) | `round(H / 2.54, 1)` | `H` | `height_inch` |
| BMI | `round(W / h², 1)` | `W`, `H` > 0 | `bmi` |
| Fat mass | `round(W x BF / 100, 1)` | `W`, `BF` | `fat_mass_kg` |
| Fat-free mass (FFM) | `round(W - (W x BF / 100), 1)` (unrounded fat mass) | `W`, `BF` | `fat_free_mass_kg` |
| FFMI | `round(FFM / h², 1)` (unrounded FFM) | `W`, `BF`, `H` | `ffmi` |
| Muscle mass % | `round((muscle_mass_kg / W) x 100, 1)` | `muscle_mass_kg`, `W` | `muscle_mass_percentage` |
| TBW (Watson) | Male: `2.447 - (0.09516 x age) + (0.1074 x H) + (0.3362 x W)`. Female: `-2.097 + (0.1069 x H) + (0.2466 x W)`. Rounded to 1 decimal | `age`, `H`, `W`, `G` | `total_body_water_kg` |
| TBW % | `round((TBW / W) x 100, 1)` using **unrounded** TBW | TBW, `W` | `total_body_water_percentage` |
| ICW | `round(TBW_rounded - ECW, 1)` | TBW, `extracellular_water_kg` | `intracellular_water_kg` |
| SMM | `round(1.34 x ICW, 1)` | ICW > 0 | `skeletal_muscle_mass_kg` |
| ECW : ICW | `round(ECW / ICW, 2)` | ECW, ICW > 0 | `ecw_icw_ratio` |
| ECW : TBW | `round(ECW / TBW_rounded, 3)` | ECW, TBW > 0 | `ecw_tbw_ratio` |
| BMR (Mifflin-St Jeor) | Male: `round(10W + 6.25H - 5 x age + 5)`. Female: `round(10W + 6.25H - 5 x age - 161)` | `W`, `H`, `age`, `G` | `bmr_kcal` |
| BMR (Katch-McArdle) | `round(370 + 21.6 x FFM)` (unrounded FFM) | `W`, `BF` | `bmr_katch_kcal` |
| Device BMR (kJ) | submitted kJ if present, else `round(tanita_bmr_kcal x 4.184)` | `tanita_bmr_kcal` | `tanita_bmr_kj` |
| Metabolic age difference | `age - metabolic_age` | `age`, `metabolic_age` | model attribute (not stored) |

**Worked example** (Male, 36 years, `W` 80, `H` 180, `BF` 20, ECW 15, metabolic age 30): BMI 24.7; fat mass 16.0; FFM 64.0; FFMI 19.8; Katch-McArdle 1752 kcal; Mifflin-St Jeor 1750 kcal; TBW 45.2 L (56.6 %); ICW 30.2 L; SMM 40.5 kg; ECW:ICW 0.50; ECW:TBW 0.332; difference `36 - 30 = 6` = "6 yrs younger".

**Behaviours differing from the source specification** (decided during implementation):

- The source says `fat_mass_kg` and `intracellular_water_kg` keep a *submitted* value when their inputs are empty ("file or API" path). The entry form does not accept those fields, so they are simply null in that case.
- Segmental import-only device scores are not implemented (see section 9).

## 7. Storage Requirements

MD;
$storageRows = array_merge($bc, $segRows);
$b .= storageTable($storageRows, [
    ['`<segment>_fat_percent`, `<segment>_fat_amount`, `<segment>_free_fat_score` (x5)', 'Database Field', 'Imported. Columns exist; no form input and no import screen yet.'],
    ['`id`, `profilee_id`', 'System Generated', '`profilee_id` cascades from `profilees`; index on (`profilee_id`, `measurement_date`).'],
    ['`body_composition_segmentals.body_composition_id`', 'System Generated', 'Unique foreign key; created/updated together with the main record in one transaction.'],
    ['`created_by`, `updated_by`, `deleted_by`, timestamps, `deleted_at`', 'System Generated', 'Audit columns and soft delete (main record).'],
    ['Metabolic age text, lifestyle context panel', 'Read-Only Display Field', 'Computed for display; not persisted.'],
]);
$b .= <<<'MD'
## 8. Result Interpretation

- **Input fields:** the stored record and its segmental row (latest record by `measurement_date`, then `id`).
- **Calculation method:** section 6.
- **Expected output (Results & Reports):** weight, height, BMI, body fat %, fat mass, FFM, FFMI, muscle mass and %, SMM, visceral fat score, TBW (L / %), ECW:ICW and ECW:TBW ratios, both BMRs, metabolic age with its difference label, and the segmental summary table (Muscle Score, Muscle Mass kg, Fat Score, Fat Mass kg per segment).
- **Interpretation rules:**
  - Metabolic age difference: positive = "N yrs younger" than actual age, negative = "N yrs older", zero = "same as actual".
  - No reference ranges or classifications (e.g. BMI categories, healthy body-fat bands, visceral fat bands) are defined in the source or applied. Values are shown as numbers only. Add bands only from a clinical definition.
  - Segmental analysis has no reference ranges.

## 9. Data Ownership, Source of Truth & Gaps

| Data | Primary source | Rule |
| --- | --- | --- |
| Date of birth, age, gender | **Profilee Information** | Never typed here. |
| Height, weight | **Measurement** | Pre-filled, editable snapshot. |
| Blood pressure, lipids, waist/hip | **Measurement** | Not repeated here. |
| Body composition metrics | **This module** | Derived values are never user-editable. |

**Specified in the source but not implemented** (no column, no UI; add with a Tanita import feature):

- `extracellular_water_percent` (device ECW %), `basal_metabolic_rate_joules`, `basal_metabolic_rate_score`.
- Segmental device scores: `muscle_mass_score`, `standard_weight`, `obesity_score`, `standard_fat`, `standard_muscle`, `arm_balance`, `leg_balance`.
- Tanita file import (BMI from device, FFM from `FFMAMT`, TBW from `WTRAMT`/`WTRPER`).
- The public `/demo` Body Composition form posts to the external Xenovida API with its own field set and is a different integration.

## 10. Import from a Tanita MC-780 file

The **Import File** button on the Basic information card fills the form from an analyser export (`.csv`, `.xlsx`, `.xls`, max 5 MB). Reference: `documentation/reference-documents/Tanita MC-780.csv`. Implementation: `TanitaFileParser` (read), `TanitaFieldMapper` (map), `BodyCompositionImportService` (orchestrate), `POST /profilee/{profilee}/body-composition/import` (JSON), `public/js/assessment/body-composition-import.js` (fill the form).

- **Read-only:** the endpoint saves nothing and does not store the upload. Persistence happens only through Save.
- **Same gate as Body Composition:** questionnaires complete and a Measurement exists (`403` otherwise).
- **Required columns** (all 38 must be in the header, case-insensitive): `MDATE, MTIME, BODY, FATPER, FATAMT, FFMAMT, MSLAMT, BONE, WTRAMT, WTRPER, ICW, ECW, BMI, VFR, BMRAMT, BMRAMTJ, BMRSCORE, MAGE` and `{RLG,LLG,RAM,LAM,MBD}{FATSCORE,FATAMT,MSLAMT,MSLSCORE}`. Otherwise the user sees *Unable to import file. The uploaded file does not match the expected Tanita MC-780 format.* with the list of missing columns.
- **Several rows:** the most recent by `MDATE` / `MTIME` is used.

| File column | Form field | Notes |
| --- | --- | --- |
| `MDATE` | `measurement_date` | `dd/mm/yyyy` (also `yyyy-mm-dd` or an Excel date). Not imported when in the future. |
| `MTIME` | none | Shown in the import summary only; there is no time field. |
| `BODY` | `body_type` | `0` = Normal (Standard), `1` = Athletic. |
| `FATPER` | `body_fat_percentage` | |
| `MSLAMT` | `muscle_mass_kg` | |
| `BONE` | `bone_mass_kg` | |
| `ECW` | `extracellular_water_kg` | |
| `VFR` | `visceral_fat_score` | |
| `BMRAMT` | `basal_metabolic_rate` | Analyser BMR (kcal). |
| `BMRAMTJ` | `tanita_bmr_kj` | |
| `BMRSCORE` | `tanita_bmr_kcal` | **Only when it is 500 or more.** In the reference export it is `9`, a device score and not energy, so it is skipped with a note. |
| `MAGE` | `metabolic_age` | |
| `RLG` / `LLG` / `RAM` / `LAM` / `MBD` + `FATSCORE` / `FATAMT` / `MSLAMT` / `MSLSCORE` | `<segment>_fat_score` / `_fat_mass_kg` / `_muscle_mass_kg` / `_muscle_score` | right leg, left leg, right arm, left arm, trunk. |
| `FATAMT`, `FFMAMT`, `WTRAMT`, `WTRPER`, `ICW`, `BMI` | not written | The form calculates these itself. The device values are shown next to the calculated ones for comparison. |
| `GENDER`, `AGE`, `HEIGHT`, `WEIGHT kg` | ignored | They come from Profilee Information and Measurement. A weight or height that differs from Measurement is flagged. |

Values outside the save-time ranges are still filled (so they can be corrected) and flagged with a warning.

## 11. Example Payload

```json
{
  "measurement_date": "2026-05-14",
  "gender": "Male",
  "height_cm": 180,
  "weight_kg": 80,
  "body_type": "Normal",
  "body_fat_percentage": 20,
  "lean_body_mass_kg": 62,
  "muscle_mass_kg": 36,
  "visceral_fat_score": 5,
  "bone_mass_kg": 3.1,
  "extracellular_water_kg": 15,
  "phase_angle": 6.2,
  "tanita_bmr_kcal": 1800,
  "metabolic_age": 30,
  "physique_rating": 45,
  "left_arm_muscle_score": 3,
  "left_arm_muscle_mass_kg": 2.5,
  "left_arm_fat_score": 2,
  "left_arm_fat_mass_kg": 0.6
}
```

Derived on save for a 36-year-old: `age` 36, `height_inch` 70.9, `bmi` 24.7, `fat_mass_kg` 16.0, `fat_free_mass_kg` 64.0, `ffmi` 19.8, `muscle_mass_percentage` 45.0, `total_body_water_kg` 45.2, `intracellular_water_kg` 30.2, `skeletal_muscle_mass_kg` 40.5, `bmr_katch_kcal` 1752, `tanita_bmr_kj` 7531.
MD;
file_put_contents($out.DIRECTORY_SEPARATOR.'6 body-composition.md', rtrim($b)."\n");
echo "wrote 6 body-composition.md\n";
