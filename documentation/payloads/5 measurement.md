# Measurement — Payload Specification

> **Source of truth** for this module's payload, validation, storage and reporting.
> Extracted from the implementation (`app/Http/Requests/ProfileeMeasurementRequest.php`, `app/Services/MeasurementCalculator.php`, `app/Services/ProfileeMeasurementService.php`, migrations `create_anthropometrics_table` + `rename_anthropometrics_to_measurements_table`) and the workflow specifications under `documentation/markdowns/`.
> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.

## 1. Module Overview

- **Purpose:** records the Profilee's physical and clinical measurements. It is the **primary source of height and weight** for the rest of the assessment.
- **Workflow position:** step 3. It unlocks when all four questionnaires are complete (`403` otherwise) and comes **before** Body Composition. It replaced the module formerly called Anthropometrics (table `anthropometrics` renamed to `measurements`).
- **Dependencies:** Profilee (date of birth, gender, both shown read-only); questionnaires (read-only context panel). Previous Measurement (height pre-fill for a new record).
- **Outputs:** one stored record per measurement session, with derived ratios and a blood-pressure alert. Body Composition pre-fills height and weight from the latest record. Results & Reports prints the latest record.
- **Cardinality:** many Measurements per Profilee. Each can be edited or soft-deleted. Route prefix `/profilee/{profilee}/measurement`.
- **Error bag:** `measurement` (so field names do not collide with other tabs).

## 2. Field Definitions

All values are submitted as top-level form fields.
| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `measurement_date` | Measurement date | date | Yes | Today (form default) | — | Today | — | required\|date\|before_or_equal:today | — | User Input | A Profilee may have many Measurements; the latest by date then id is "the latest Measurement". |
| `electrical_implant` | Has an electrical implant | boolean | No | false | — | — | — | boolean | — | User Input | Unchecked checkbox is submitted as false. |
| `exercised_this_morning` | Exercised this morning | boolean | No | false | — | — | — | boolean | — | User Input | Session-specific, so it is asked here and not in GPPAQ. |
| `height_cm` | Height | decimal(6,2) cm | Yes (unless `height_ft_in` is given) | Latest Measurement height_cm (new record) | 20 | 250 | — | required_without:height_ft_in\|nullable\|numeric\|between:20,250 | Two-way sync with `height_ft_in` in the UI. | User Input (pre-filled from latest Measurement) | **Source of truth for height.** Reused by Body Composition. When empty and `height_ft_in` is valid, the server fills it from ft/in. |
| `height_ft_in` | Height (ft / in) | string(20) | No | Derived from `height_cm` | — | — | `5'9`, `5'9"`, `5ft 9in` | nullable\|string\|max:20; must parse as feet 0-8 and inches below 12 | Edits update `height_cm` on change; `height_cm` edits update this field. | User Input / Auto-Generated | Stored normalised, e.g. `5'9"`. 12 inches rolls over to the next foot. |
| `weight_kg` | Weight | decimal(5,1) kg | Yes | — | 20 | 350 | — | required\|numeric\|between:20,350 | — | User Input | **Source of truth for weight.** Reused by Body Composition. Added to this module when the workflow moved Measurement before Body Composition. |
| `waist_circumference` | Waist | decimal(6,2) cm | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `hip_circumference` | Hip | decimal(6,2) cm | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `waist_to_hip_ratio` | Waist-to-hip ratio | decimal(5,3) | No | Calculated | — | — | — | not accepted from input | Empty unless waist and hip are both greater than 0. | Auto-Generated | Read-only field, recalculated live in the browser and on the server. |
| `type_of_exercise` | Type of exercise | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |
| `body_analyser_comments` | Body analyser comments | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |
| `systolic_bp` | Systolic | integer mmHg | No | — | 50 | 300 | — | nullable\|integer\|between:50,300; must be greater than `diastolic_bp` when both given | — | User Input | — |
| `diastolic_bp` | Diastolic | integer mmHg | No | — | 30 | 200 | — | nullable\|integer\|between:30,200 | — | User Input | — |
| `heart_rate` | Resting heart rate | integer bpm | No | — | 20 | 300 | — | nullable\|integer\|between:20,300 | — | User Input | — |
| `mean_arterial_pressure` | Mean arterial pressure (MAP) | decimal(6,2) mmHg | No | Calculated | — | — | — | not accepted from input | Empty unless systolic and diastolic are both non-zero. | Auto-Generated | — |
| `blood_pressure_comments` | Blood pressure comments | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |
| `bp_alert_triggered` | Outside recommended range (badge) | boolean | No | false | — | — | — | not accepted from input | See section 8 for the ranges. | Auto-Generated | The form shows a live badge; the server value is authoritative. |
| `patient_advised` | Advised to see a GP | boolean | No | false | — | — | — | boolean | — | User Input | Column name kept from the source specification. |
| `hba1c_mmol` | HbA1c | decimal(6,2) mmol/mol | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `hba1c_percent` | HbA1c | decimal(5,2) % | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | The form fills it from `hba1c_mmol` as you type; clearing mmol/mol clears it. It stays editable. | User Input (form-calculated) | The server stores exactly what is submitted; it does not recompute it. |
| `cholesterol` | Total cholesterol | decimal(6,2) mmol/L | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `hdl` | HDL cholesterol | decimal(6,2) mmol/L | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `chol_hdl_ratio` | Cholesterol : HDL ratio | decimal(5,2) | No | Calculated | — | — | — | not accepted from input | Only when cholesterol and HDL are present and HDL > 0. | Auto-Generated | — |
| `triglycerides` | Triglycerides | decimal(6,2) mmol/L | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `ldl` | LDL cholesterol | decimal(6,2) mmol/L | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `ldl_hdl_ratio` | LDL : HDL ratio | decimal(5,2) | No | Calculated | — | — | — | not accepted from input | Only when LDL and HDL are present and HDL > 0. | Auto-Generated | — |
| `cardiac_risk_assessment` | Cardiac risk assessment | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |
| `clinical_measures_taken_by` | Clinical measures taken by | string(255) | No | — | — | 255 chars | — | nullable\|string\|max:255 | — | User Input | — |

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
| Field / Column | Storage Type | Notes |
| --- | --- | --- |
| `measurement_date` | Database Field | — |
| `electrical_implant` | Database Field | Persisted. Informational flag; does not change any calculation. |
| `exercised_this_morning` | Database Field | — |
| `height_cm` | Database Field | — |
| `height_ft_in` | Database Field | Derived from `height_cm` on save (overwrites the typed text). |
| `weight_kg` | Database Field | — |
| `waist_circumference` | Database Field | — |
| `hip_circumference` | Database Field | — |
| `waist_to_hip_ratio` | Calculated Field | Persisted (derived). |
| `type_of_exercise` | Database Field | — |
| `body_analyser_comments` | Database Field | — |
| `systolic_bp` | Database Field | — |
| `diastolic_bp` | Database Field | — |
| `heart_rate` | Database Field | — |
| `mean_arterial_pressure` | Calculated Field | Persisted (derived). |
| `blood_pressure_comments` | Database Field | — |
| `bp_alert_triggered` | Calculated Field | Persisted (derived). Uses Profilee gender for the heart-rate lower limit. |
| `patient_advised` | Database Field | — |
| `hba1c_mmol` | Database Field | — |
| `hba1c_percent` | Database Field | Persisted as submitted (form-calculated default). |
| `cholesterol` | Database Field | — |
| `hdl` | Database Field | — |
| `chol_hdl_ratio` | Calculated Field | Persisted (derived). |
| `triglycerides` | Database Field | — |
| `ldl` | Database Field | — |
| `ldl_hdl_ratio` | Calculated Field | Persisted (derived). |
| `cardiac_risk_assessment` | Database Field | — |
| `clinical_measures_taken_by` | Database Field | — |
| `id`, `profilee_id` | System Generated | `profilee_id` is a cascading foreign key to `profilees`; index on (`profilee_id`, `measurement_date`). |
| `created_by`, `updated_by`, `deleted_by`, timestamps, `deleted_at` | System Generated | Audit columns and soft delete. |
| `age`, `gender` (form display) | Read-Only Display Field | Shown on the form, never stored here. |
| Questionnaire context panel | Read-Only Display Field | Smoker, alcohol, general health, sleep quality, Physical Activity Index and diet total score from the questionnaires. |

## 8. Result Interpretation

### Blood pressure alert

The source specification references recommended ranges ("section 1.3") but does not list them. The implemented ranges are common clinical reference values, held in one constant (`MeasurementCalculator::BP_LIMITS`). **Confirm them clinically.**
| Reading | Lower limit | Upper limit | Alert when |
| --- | --- | --- | --- |
| Systolic (mmHg) | 90 | 140 | below lower or above upper |
| Diastolic (mmHg) | 60 | 90 | below lower or above upper |
| Mean arterial pressure (mmHg) | 70 | 100 | below lower or above upper |
| Heart rate, Male (bpm) | 50 | 100 | below lower or above upper |
| Heart rate, Female (bpm) | 55 | 100 | below lower or above upper |
| Heart rate, other / unknown gender (bpm) | 50 | 100 | below lower or above upper |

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
