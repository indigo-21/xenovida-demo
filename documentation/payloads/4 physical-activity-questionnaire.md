# Physical Activity Questionnaire (GPPAQ) — Payload Specification

> **Source of truth** for this module's payload, validation, storage and reporting.
> Extracted from the implementation (`app/Support/Questionnaires/QuestionnaireDefinitions.php::gppaq, app/Services/QuestionnaireService.php::scoreGppaq`) and the workflow specifications under `documentation/markdowns/`.
> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.

## 1. Module Overview

- **Purpose:** classifies the Profilee's physical activity using the General Practice Physical Activity Questionnaire.
- **Workflow position:** step 2 (Questionnaires), fourth and last questionnaire. Saving it when the other three are complete unlocks Measurement.
- **Dependencies:** none.
- **Outputs:** `scores` = `{pai, work, exercise_band}`. `pai` is the **Physical Activity Index**: `Inactive`, `Moderately Inactive`, `Moderately Active` or `Active`.
- **Type key:** `gppaq` (route `POST /profilee/{profilee}/questionnaire/gppaq`).

## 2. Field Definitions

Answers are submitted as `answers[<field>]`. Choice values are 0-based positions (the `sort_order` used by the classification).

| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `occupation` | 1. What is your current job or occupation? | string | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |
| `work_activity` | 2. Please describe the type and amount of physical activity involved in your work: | enum (string) | Yes | — | — | — | `0` = I am not in employment (e.g. retired, unemployed, student)<br>`1` = I spend most of my time at work sitting (e.g. office, driving)<br>`2` = I spend most of my time at work standing or walking but not carrying/lifting (e.g. shop assistant, teaching)<br>`3` = My work involves definite physical effort including handling heavy objects and use of tools (e.g. plumber, electrician)<br>`4` = My work involves vigorous physical activity including handling very heavy objects (e.g. builder, labourer) | required\|string\|in:0,1,2,3,4 | — | User Input | — |
| `walking_hours` | 3. During the last week, how many hours did you spend on each of the following activities? Walking: | enum (string) | Yes | — | — | — | `0` = None<br>`1` = Some but less than 1 hour<br>`2` = 1 hour but less than 3 hours<br>`3` = 3 hours or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `cycling_hours` | 4. During the last week, how many hours did you spend cycling? | enum (string) | Yes | — | — | — | `0` = None<br>`1` = Some but less than 1 hour<br>`2` = 1 hour but less than 3 hours<br>`3` = 3 hours or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `gym_hours` | 5. During the last week, how many hours did you spend on swimming/keep fit/gym? | enum (string) | Yes | — | — | — | `0` = None<br>`1` = Some but less than 1 hour<br>`2` = 1 hour but less than 3 hours<br>`3` = 3 hours or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `housework_hours` | 6. During the last week, how many hours did you spend on housework/childcare? | enum (string) | Yes | — | — | — | `0` = None<br>`1` = Some but less than 1 hour<br>`2` = 1 hour but less than 3 hours<br>`3` = 3 hours or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `gardening_hours` | 7. During the last week, how many hours did you spend gardening/DIY? | enum (string) | Yes | — | — | — | `0` = None<br>`1` = Some but less than 1 hour<br>`2` = 1 hour but less than 3 hours<br>`3` = 3 hours or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `walking_pace` | 8. How would you describe your usual walking pace? | enum (string) | Yes | — | — | — | `0` = Slow pace (i.e. less than 3 mph)<br>`1` = Steady average pace<br>`2` = Brisk pace<br>`3` = Fast pace (i.e. over 4 mph) | required\|string\|in:0,1,2,3 | — | User Input | — |
| `relative_activity` | 9. How active would you say you are compared to other people your age? | enum (string) | Yes | — | — | — | `0` = Much less active<br>`1` = Less active<br>`2` = About the same<br>`3` = More active<br>`4` = Much more active | required\|string\|in:0,1,2,3,4 | — | User Input | — |
| `barriers` | 10. Are there any physical activities you would like to do more of, or barriers preventing you from being more active? | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |

## 3. Conditional Logic

No conditional fields. Every question is always shown.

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

| Field / Column | Storage Type | Notes |
| --- | --- | --- |
| `questionnaire_responses.profilee_id` | Database Field | Foreign key to `profilees`; with `type` it is unique, so a Profilee has one response per questionnaire (re-saving updates it). |
| `questionnaire_responses.type` | Database Field | Constant `gppaq`. |
| `questionnaire_responses.answers` (JSON) | Database Field | Persisted. One key per visible, answered question (field names in section 2). Empty answers are omitted. |
| `questionnaire_responses.scores` (JSON) | Calculated Field | Derived on every save from `answers`; never entered by the user. |
| `questionnaire_responses.completed_at` | System Generated | Set on every successful save. A questionnaire counts as complete when it is not null. |
| `created_by`, `updated_by`, `deleted_by` | System Generated | Audit columns (authenticated user id). Soft deletes via `deleted_at`. |
| Read-only context panel in later steps | Read-Only Display Field | Selected answers or scores (see section 9) are shown, not copied, in Measurement and Body Composition. |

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
```json
{
    "answers": {
        "occupation": "Free text",
        "work_activity": "0",
        "walking_hours": "0",
        "cycling_hours": "0",
        "gym_hours": "0",
        "housework_hours": "0",
        "gardening_hours": "0",
        "walking_pace": "0",
        "relative_activity": "0",
        "barriers": "Free text"
    }
}
```
