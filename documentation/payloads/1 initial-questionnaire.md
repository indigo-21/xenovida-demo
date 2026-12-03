# Initial Questionnaire — Payload Specification

> **Source of truth** for this module's payload, validation, storage and reporting.
> Extracted from the implementation (`app/Support/Questionnaires/QuestionnaireDefinitions.php::initial`) and the workflow specifications under `documentation/markdowns/`.
> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.

## 1. Module Overview

- **Purpose:** captures why the Profilee is interested in a health check and which issues they already suffer from.
- **Workflow position:** step 2 (Questionnaires), the first of four questionnaires. It is available as soon as the Profilee exists. All four questionnaires must be completed before Measurement unlocks.
- **Dependencies:** Profilee record only. It reads nothing from other modules.
- **Outputs:** stored answers only. There is no score, and no answer from this questionnaire appears in later steps.
- **Type key:** `initial` (route `POST /profilee/{profilee}/questionnaire/initial`).

## 2. Field Definitions

Answers are submitted as `answers[<field>]` and stored in `questionnaire_responses.answers`.

| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `interest` | Select all that apply | array<string> | Yes | — | — | — | `find_out_about_myself` = I want to find out about myself<br>`improve_health` = To improve my health<br>`cardiovascular_age` = My health risks and cardiovascular age<br>`improve_sleep` = To improve my sleep<br>`ageing` = How well I am ageing<br>`hormones` = Whether my hormones are in balance<br>`metabolic_age` = My metabolic age<br>`fat_and_muscle` = The amount of fat and muscle I have<br>`visceral_fat` = My visceral fat score<br>`energy_utilisation` = My energy utilisation<br>`weight_gain` = Why I struggle with weight gain<br>`lifestyle_impact` = What impact my lifestyle is having on my health<br>`diet_impact` = What impact my diet is having on my health<br>`stress_coping` = Coping strategies; how to manage stress<br>`other` = Other | required\|array\|min:1; each: string\|in:find_out_about_myself,improve_health,cardiovascular_age,improve_sleep,ageing,hormones,metabolic_age,fat_and_muscle,visceral_fat,energy_utilisation,weight_gain,lifestyle_impact,diet_impact,stress_coping,other | — | User Input | — |
| `interest_other` | Other (please specify) | text | Yes (when shown) | — | — | 5000 chars | — | required\|string\|max:5000 | Shown when `interest` includes `other`. | User Input | Hidden answers are not validated and not stored. |
| `suffer` | Select all that apply | array<string> | No | — | — | — | `chronic_conditions` = Chronic health conditions<br>`fatigue` = Fatigue, low energy levels or alertness<br>`weight_problems` = Ongoing problems with your weight<br>`stress_anxiety` = Suffering with stress and anxiety<br>`chronic_pain` = Chronic pain<br>`run_down` = General feeling of being run down, not as healthy as you would like<br>`poor_skin` = Poor skin condition<br>`poor_appetite_control` = Poor appetite control, feeling hungry most of the time<br>`poor_sleep` = Poor sleep<br>`food_intolerance` = Food intolerance or issues with your diet<br>`other` = Other | nullable\|array; each: string\|in:chronic_conditions,fatigue,weight_problems,stress_anxiety,chronic_pain,run_down,poor_skin,poor_appetite_control,poor_sleep,food_intolerance,other | — | User Input | — |
| `suffer_other` | Other (please specify) | text | Yes (when shown) | — | — | 5000 chars | — | required\|string\|max:5000 | Shown when `suffer` includes `other`. | User Input | Hidden answers are not validated and not stored. |

## 3. Conditional Logic

| Trigger Field | Trigger Value | Affected Field(s) | Behavior |
| --- | --- | --- | --- |
| `interest` | includes `other` | `interest_other` | Show the field and make it required. When hidden it is neither validated nor stored. |
| `suffer` | includes `other` | `suffer_other` | Show the field and make it required. When hidden it is neither validated nor stored. |

## 4. Auto-Populated Fields

None. Both sections are fully user-entered.

## 5. Validation Rules

- `interest` is the only mandatory selection: at least one option must be ticked.
- `suffer` is optional (a Profilee may suffer from none of the listed issues).
- `interest_other` / `suffer_other` are required only while their "Other" option is ticked, and are then free text up to 5000 characters.
- Every submitted checkbox value must be one of the accepted values in section 2. There is no limit on how many may be ticked.
- Unknown keys are ignored.

## 6. Calculations & Business Logic

None. The questionnaire is not scored.

## 7. Storage Requirements

| Field / Column | Storage Type | Notes |
| --- | --- | --- |
| `questionnaire_responses.profilee_id` | Database Field | Foreign key to `profilees`; with `type` it is unique, so a Profilee has one response per questionnaire (re-saving updates it). |
| `questionnaire_responses.type` | Database Field | Constant `initial`. |
| `questionnaire_responses.answers` (JSON) | Database Field | Persisted. One key per visible, answered question (field names in section 2). Empty answers are omitted. |
| `questionnaire_responses.scores` (JSON) | Database Field | Always `null` for this questionnaire (no scoring). |
| `questionnaire_responses.completed_at` | System Generated | Set on every successful save. A questionnaire counts as complete when it is not null. |
| `created_by`, `updated_by`, `deleted_by` | System Generated | Audit columns (authenticated user id). Soft deletes via `deleted_at`. |

## 8. Result Interpretation

No calculation or classification is produced. The answers are stored for clinician review and reporting only.

## 9. Data Ownership & Source of Truth

| Data | Primary source | Rule |
| --- | --- | --- |
| Health interests, known issues | This questionnaire | Only stored here. |
| Weight-related concerns (`weight_gain`, `weight_problems`) | This questionnaire | Self-reported. Measured weight and BMI come from Measurement / Body Composition and are never copied here. |
| Sleep concerns (`improve_sleep`, `poor_sleep`) | This questionnaire | Overlaps with GHLQ `sleep_quality`. Treat the GHLQ answer as the structured value; this one is the stated interest. |

## 10. Example Payload
```json
{
    "answers": {
        "interest": [
            "find_out_about_myself"
        ],
        "suffer": [
            "chronic_conditions"
        ]
    }
}
```
