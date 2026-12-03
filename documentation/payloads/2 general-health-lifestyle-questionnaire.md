# General Health & Lifestyle Questionnaire (GHLQ) — Payload Specification

> **Source of truth** for this module's payload, validation, storage and reporting.
> Extracted from the implementation (`app/Support/Questionnaires/QuestionnaireDefinitions.php::ghlq`) and the workflow specifications under `documentation/markdowns/`.
> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.

## 1. Module Overview

- **Purpose:** records personal details, personal and family medical history, and current lifestyle (smoking, alcohol, sleep, stress, supplements) and ranks the Profilee's top three goals.
- **Workflow position:** step 2 (Questionnaires), second questionnaire.
- **Dependencies:** Profilee `gender` pre-fills `gender_at_birth`. No other module is read.
- **Outputs:** stored answers; no score. Smoking, alcohol, general health and sleep quality are surfaced read-only in Measurement and Body Composition (section 9).
- **Type key:** `ghlq` (route `POST /profilee/{profilee}/questionnaire/ghlq`).

### Sections
| Section | Size | Instruction shown to the user |
| --- | --- | --- |
| Section A: Personal Details | 4 fields | — |
| Section B: Medical History | 47 fields | This section asks questions about your medical history and that of your immediate family (children, brothers, sisters, parents and grandparents). Please tick the appropriate box to answer Yes or No to each question and give additional information about treatments you are having. If 'Yes', please give additional information about yourself (not your family) and indicate whether you are currently receiving treatment for the condition. |
| Section C: General Health & Lifestyle | 18 fields | — |

## 2. Field Definitions

Answers are submitted as `answers[<field>]` and stored in `questionnaire_responses.answers`. Ranking answers use `answers[goals][<option>]`.

| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `gender_at_birth` | Gender at Birth | enum (string) | Yes | Profilee `gender` | — | — | `Male` = Male<br>`Female` = Female | required\|string\|in:Male,Female | — | Profilee Information (pre-fill), user may override | Pre-filled from the Profilee record. You may change it for this questionnaire. |
| `post_menopause` | Do you consider that you are post menopause? | enum (string) | Yes (when shown) | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | Shown when `gender_at_birth` is `Female`. | User Input | Hidden answers are not validated and not stored. |
| `ethnic_group` | What is your ethnic group? | enum (string) | Yes | — | — | — | `Any other` = Any other<br>`Any other Asian background` = Any other Asian background<br>`Any other Black background` = Any other Black background<br>`Any other Mixed background` = Any other Mixed background<br>`Any other White background` = Any other White background<br>`Asian or Asian British - Bangladeshi` = Asian or Asian British - Bangladeshi<br>`Asian or Asian British - Indian` = Asian or Asian British - Indian<br>`Asian or Asian British - Pakistani` = Asian or Asian British - Pakistani<br>`Black or Black British - African` = Black or Black British - African<br>`Black or Black British - Caribbean` = Black or Black British - Caribbean<br>`Chinese` = Chinese<br>`Hispanic` = Hispanic<br>`Mixed - White & Asian` = Mixed - White & Asian<br>`Mixed - White & Black African` = Mixed - White & Black African<br>`Mixed - White & Black Carribean` = Mixed - White & Black Carribean<br>`White - British` = White - British<br>`White - Irish` = White - Irish | required\|string\|in:Any other,Any other Asian background,Any other Black background,Any other Mixed background,Any other White background,Asian or Asian British - Bangladeshi,Asian or Asian British - Indian,Asian or Asian British - Pakistani,Black or Black British - African,Black or Black British - Caribbean,Chinese,Hispanic,Mixed - White & Asian,Mixed - White & Black African,Mixed - White & Black Carribean,White - British,White - Irish | — | User Input | — |
| `gp_registered` | Are you registered with a GP (General Practitioner)? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `mh_diabetes_you` | Raised Sugar (Diabetes / abnormal blood or urine test) — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_diabetes_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_diabetes_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_diabetes_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_diabetes_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_diabetes_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_diabetes_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_diabetes_family` | Raised Sugar — Parent/Brother/Sister/Child with Diabetes | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_hypoglycaemia_you` | Low Sugar (Hypoglycaemia) — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_hypoglycaemia_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_hypoglycaemia_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_hypoglycaemia_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_hypoglycaemia_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_hypoglycaemia_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_hypoglycaemia_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_bp_you` | Raised Blood Pressure — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_bp_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_bp_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_bp_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_bp_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_bp_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_bp_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_bp_family` | Raised Blood Pressure — Family Member | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_lipids_you` | Raised Lipids (High cholesterol / triglycerides) — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_lipids_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_lipids_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_lipids_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_lipids_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_lipids_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_lipids_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_lipids_family` | Raised Lipids — Family Member | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_cardiac_you` | Heart Attack, Angina, Stroke or TIA — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_cardiac_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_cardiac_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_cardiac_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_cardiac_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_cardiac_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_cardiac_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_cardiac_father` | Heart Attack or Angina Before Age 60 — Father | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_cardiac_mother` | Heart Attack or Angina Before Age 60 — Mother | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_af_you` | Atrial Fibrillation — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_af_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_af_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_af_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_af_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_af_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_af_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_glandular_you` | Glandular Disorders — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_glandular_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_glandular_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_glandular_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_glandular_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_glandular_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_glandular_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_glandular_family` | Glandular Disorders — Family Member | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_psychological_you` | Psychological Problems — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_psychological_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_psychological_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_psychological_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_psychological_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_psychological_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_psychological_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_kidney_you` | Chronic Kidney Disease — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_kidney_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_kidney_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_kidney_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_kidney_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_kidney_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_kidney_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_rheumatoid_you` | Rheumatoid Arthritis — You | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`dont_know` = Don't Know | required\|string\|in:yes,no,dont_know | — | User Input | — |
| `mh_rheumatoid_you_medication` | Medication | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_rheumatoid_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_rheumatoid_you_lifestyle_change` | Lifestyle Change | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_rheumatoid_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_rheumatoid_you_psychological_interventions` | Psychological Interventions | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `mh_rheumatoid_you` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `mh_other_long_term` | Do you suffer from any other long-term medical condition, even if not currently treated? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `smoke` | 9. Do you smoke? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`never` = No (Never Smoked)<br>`stopped` = No (Stop Smoking) | required\|string\|in:yes,never,stopped | — | User Input | — |
| `cigarettes_per_day` | 9a. Cigarettes per day | integer | Yes (when shown) | — | 0 | 100 | — | required\|numeric\|min:0\|max:100 | Shown when `smoke` is `yes`. | User Input | Hidden answers are not validated and not stored. |
| `vape` | 10. Do you vape? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `alcohol` | 11. Do you drink alcohol? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `general_health` | 12. General Health Over the Past Month | enum (string) | Yes | — | — | — | `very_good` = Very Good<br>`fairly_good` = Fairly Good<br>`fairly_poor` = Fairly Poor<br>`poor` = Poor | required\|string\|in:very_good,fairly_good,fairly_poor,poor | — | User Input | — |
| `general_health_reason` | Reason for Poor/Fairly Poor Health | text | Yes (when shown) | — | — | 5000 chars | — | required\|string\|max:5000 | Shown when `general_health` is `fairly_poor` or `poor`. | User Input | Placeholder: "Please give a reason why it is Poor or Fairly Poor". Hidden answers are not validated and not stored. |
| `sleep_quality` | 13. Sleep Quality Over the Past Month | enum (string) | Yes | — | — | — | `very_good` = Very Good<br>`fairly_good` = Fairly Good<br>`fairly_poor` = Fairly Poor<br>`poor` = Poor | required\|string\|in:very_good,fairly_good,fairly_poor,poor | — | User Input | — |
| `sleep_quality_reason` | Reason for Poor/Fairly Poor Sleep | text | Yes (when shown) | — | — | 5000 chars | — | required\|string\|max:5000 | Shown when `sleep_quality` is `fairly_poor` or `poor`. | User Input | Placeholder: "Please give a reason why it is Poor or Fairly Poor". Hidden answers are not validated and not stored. |
| `sleep_factors` | 13a. Contributing Factor | array<string> | No | — | — | — | `shift_worker` = Shift Worker<br>`international_travel` = International Travel<br>`young_children` = Baby / Young Children<br>`toilet_visits` = Frequent Toilet Visits<br>`stress` = Stress<br>`overactive_mind` = Overactive Mind | nullable\|array; each: string\|in:shift_worker,international_travel,young_children,toilet_visits,stress,overactive_mind | — | User Input | — |
| `stress_work` | 14. Frequently suffer stress at work? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `stress_home` | 15. Frequently suffer stress outside work / at home? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `isolated` | 16. Often feel isolated or lonely? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `menopause_issues` | 17. If going through menopause, experiencing issues? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No<br>`na` = N/a | required\|string\|in:yes,no,na | — | User Input | — |
| `regular_treatments` | 18. Are you taking any regular oral or injectable treatments? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `supplements` | 19. Are you taking any dietary supplements? | enum (string) | Yes | — | — | — | `yes` = Yes<br>`no` = No | required\|string\|in:yes,no | — | User Input | — |
| `goals` | 20. Please rank in order of importance (1 high, 3 low) from the list below, the 3 most important things you would like to achieve: | object (option => rank 1-3) | Yes | — | — | — | `find_out` = To find out about myself<br>`health_issues` = Improve specific health issues<br>`weight_change` = Achieve and maintain body weight change<br>`energy` = Increase my energy levels<br>`diet` = Improve my diet<br>`fitness` = Improve my fitness<br>`stress` = Improve my stress management<br>`general_health` = Improve my general health<br>`age_healthily` = Age healthily<br>`appearance` = Improve my appearance<br>`life_balance` = Improve my life balance<br>`sleep` = Improve my sleep<br>`confidence` = Improve my confidence<br>`menopause` = Help with issues associated with the menopause | each option: nullable\|in:1,2,3; group: exactly three options ranked 1, 2, 3 (each once) | — | User Input | Stored as `{option: rank}`; unranked options are omitted. |
| `goal_health_issues_detail` | Please Specify | text | Yes (when shown) | — | — | 5000 chars | — | required\|string\|max:5000 | Shown when `goals.health_issues` is ranked / has a value. | User Input | Hidden answers are not validated and not stored. |
| `goal_weight_change_kg` | How Many KG Would You Like to Lose/Gain? | decimal | Yes (when shown) | — | 0 | 500 | — | required\|numeric\|min:0\|max:500 | Shown when `goals.weight_change` is ranked / has a value. | User Input | Hidden answers are not validated and not stored. |

## 3. Conditional Logic

| Trigger Field | Trigger Value | Affected Field(s) | Behavior |
| --- | --- | --- | --- |
| `gender_at_birth` | `Female` | `post_menopause` | Show the field and make it required. When hidden it is neither validated nor stored. |
| `mh_diabetes_you` | `yes` | `mh_diabetes_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_diabetes_you` | `yes` | `mh_diabetes_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_diabetes_you` | `yes` | `mh_diabetes_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_hypoglycaemia_you` | `yes` | `mh_hypoglycaemia_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_hypoglycaemia_you` | `yes` | `mh_hypoglycaemia_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_hypoglycaemia_you` | `yes` | `mh_hypoglycaemia_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_bp_you` | `yes` | `mh_bp_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_bp_you` | `yes` | `mh_bp_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_bp_you` | `yes` | `mh_bp_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_lipids_you` | `yes` | `mh_lipids_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_lipids_you` | `yes` | `mh_lipids_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_lipids_you` | `yes` | `mh_lipids_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_cardiac_you` | `yes` | `mh_cardiac_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_cardiac_you` | `yes` | `mh_cardiac_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_cardiac_you` | `yes` | `mh_cardiac_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_af_you` | `yes` | `mh_af_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_af_you` | `yes` | `mh_af_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_af_you` | `yes` | `mh_af_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_glandular_you` | `yes` | `mh_glandular_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_glandular_you` | `yes` | `mh_glandular_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_glandular_you` | `yes` | `mh_glandular_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_psychological_you` | `yes` | `mh_psychological_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_psychological_you` | `yes` | `mh_psychological_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_psychological_you` | `yes` | `mh_psychological_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_kidney_you` | `yes` | `mh_kidney_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_kidney_you` | `yes` | `mh_kidney_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_kidney_you` | `yes` | `mh_kidney_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_rheumatoid_you` | `yes` | `mh_rheumatoid_you_medication` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_rheumatoid_you` | `yes` | `mh_rheumatoid_you_lifestyle_change` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `mh_rheumatoid_you` | `yes` | `mh_rheumatoid_you_psychological_interventions` | Show the field and make it optional. When hidden it is neither validated nor stored. |
| `smoke` | `yes` | `cigarettes_per_day` | Show the field and make it required. When hidden it is neither validated nor stored. |
| `general_health` | `fairly_poor` / `poor` | `general_health_reason` | Show the field and make it required. When hidden it is neither validated nor stored. |
| `sleep_quality` | `fairly_poor` / `poor` | `sleep_quality_reason` | Show the field and make it required. When hidden it is neither validated nor stored. |
| `goals.health_issues` | any rank assigned | `goal_health_issues_detail` | Show the field and make it required. When hidden it is neither validated nor stored. |
| `goals.weight_change` | any rank assigned | `goal_weight_change_kg` | Show the field and make it required. When hidden it is neither validated nor stored. |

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

## 7. Storage Requirements

| Field / Column | Storage Type | Notes |
| --- | --- | --- |
| `questionnaire_responses.profilee_id` | Database Field | Foreign key to `profilees`; with `type` it is unique, so a Profilee has one response per questionnaire (re-saving updates it). |
| `questionnaire_responses.type` | Database Field | Constant `ghlq`. |
| `questionnaire_responses.answers` (JSON) | Database Field | Persisted. One key per visible, answered question (field names in section 2). Empty answers are omitted. |
| `questionnaire_responses.scores` (JSON) | Database Field | Always `null` for this questionnaire (no scoring). |
| `questionnaire_responses.completed_at` | System Generated | Set on every successful save. A questionnaire counts as complete when it is not null. |
| `created_by`, `updated_by`, `deleted_by` | System Generated | Audit columns (authenticated user id). Soft deletes via `deleted_at`. |
| Read-only context panel in later steps | Read-Only Display Field | Selected answers or scores (see section 9) are shown, not copied, in Measurement and Body Composition. |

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
```json
{
    "answers": {
        "gender_at_birth": "Male",
        "ethnic_group": "Any other",
        "gp_registered": "yes",
        "mh_diabetes_you": "yes",
        "mh_diabetes_you_medication": "Free text",
        "mh_diabetes_you_lifestyle_change": "Free text",
        "mh_diabetes_you_psychological_interventions": "Free text",
        "mh_diabetes_family": "yes",
        "mh_hypoglycaemia_you": "yes",
        "mh_hypoglycaemia_you_medication": "Free text",
        "mh_hypoglycaemia_you_lifestyle_change": "Free text",
        "mh_hypoglycaemia_you_psychological_interventions": "Free text",
        "mh_bp_you": "yes",
        "mh_bp_you_medication": "Free text",
        "mh_bp_you_lifestyle_change": "Free text",
        "mh_bp_you_psychological_interventions": "Free text",
        "mh_bp_family": "yes",
        "mh_lipids_you": "yes",
        "mh_lipids_you_medication": "Free text",
        "mh_lipids_you_lifestyle_change": "Free text",
        "mh_lipids_you_psychological_interventions": "Free text",
        "mh_lipids_family": "yes",
        "mh_cardiac_you": "yes",
        "mh_cardiac_you_medication": "Free text",
        "mh_cardiac_you_lifestyle_change": "Free text",
        "mh_cardiac_you_psychological_interventions": "Free text",
        "mh_cardiac_father": "yes",
        "mh_cardiac_mother": "yes",
        "mh_af_you": "yes",
        "mh_af_you_medication": "Free text",
        "mh_af_you_lifestyle_change": "Free text",
        "mh_af_you_psychological_interventions": "Free text",
        "mh_glandular_you": "yes",
        "mh_glandular_you_medication": "Free text",
        "mh_glandular_you_lifestyle_change": "Free text",
        "mh_glandular_you_psychological_interventions": "Free text",
        "mh_glandular_family": "yes",
        "mh_psychological_you": "yes",
        "mh_psychological_you_medication": "Free text",
        "mh_psychological_you_lifestyle_change": "Free text",
        "mh_psychological_you_psychological_interventions": "Free text",
        "mh_kidney_you": "yes",
        "mh_kidney_you_medication": "Free text",
        "mh_kidney_you_lifestyle_change": "Free text",
        "mh_kidney_you_psychological_interventions": "Free text",
        "mh_rheumatoid_you": "yes",
        "mh_rheumatoid_you_medication": "Free text",
        "mh_rheumatoid_you_lifestyle_change": "Free text",
        "mh_rheumatoid_you_psychological_interventions": "Free text",
        "mh_other_long_term": "yes",
        "smoke": "yes",
        "cigarettes_per_day": "0",
        "vape": "yes",
        "alcohol": "yes",
        "general_health": "very_good",
        "sleep_quality": "very_good",
        "sleep_factors": [
            "shift_worker"
        ],
        "stress_work": "yes",
        "stress_home": "yes",
        "isolated": "yes",
        "menopause_issues": "yes",
        "regular_treatments": "yes",
        "supplements": "yes",
        "goals": {
            "find_out": "1",
            "health_issues": "2",
            "weight_change": "3"
        },
        "goal_health_issues_detail": "Free text",
        "goal_weight_change_kg": "0"
    }
}
```
