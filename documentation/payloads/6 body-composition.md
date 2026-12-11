# Body Composition — Payload Specification

> **Source of truth** for this module's payload, validation, storage and reporting.
> Extracted from the implementation (`app/Http/Requests/ProfileeBodyCompositionRequest.php`, `app/Services/BodyCompositionCalculator.php`, `app/Services/ProfileeBodyCompositionService.php`, `app/Models/BodyComposition.php`, `app/Models/BodyCompositionSegmental.php`) and the workflow specifications under `documentation/markdowns/`.
> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.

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
| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `measurement_date` | Measurement date | date | Yes | Today (form default) | — | Today | — | required\|date\|before_or_equal:today | — | User Input | Age is calculated on this date. |
| `age` | Age | unsigned tinyint (years) | No | Calculated | — | — | — | not accepted from input | Recomputed when `measurement_date` changes. | Profilee Information (`dob`) | `diffInYears(dob, measurement_date)`; `0` when the Profilee has no date of birth or it is after the measurement date. |
| `gender` | Gender | enum | Yes | — | — | — | `Male`, `Female` | required\|in:Male,Female | Hidden (read-only, forced) when the Profilee gender is Male or Female. A select is shown only when the Profilee gender is `Other` / empty. | Profilee Information | The server overwrites any submitted value with the Profilee gender when it is Male/Female. |
| `height_cm` | Height | decimal(5,1) cm | Yes | Latest Measurement `height_cm` | 20 | 250 | — | required\|numeric\|between:20,250 | Two-way sync with `height_inch`. | Measurement (pre-fill), editable | Snapshot at the time of the record. Editing it does not change the Measurement. |
| `height_inch` | Height | decimal(5,1) inch | No | `round(height_cm / 2.54, 1)` | — | — | — | not validated; recomputed from `height_cm` on save | Typing inches sets cm (`round(inch x 2.54, 1)`); typing cm sets inches. | Measurement (derived) | — |
| `weight_kg` | Weight | decimal(5,1) kg | Yes | Latest Measurement `weight_kg` | 20 | 350 | — | required\|numeric\|between:20,350 | — | Measurement (pre-fill), editable | — |
| `body_type` | Body type | enum | Yes | Normal | — | — | `Normal`, `Athletic` | required\|in:Normal,Athletic | — | User Input | Device body-type setting. |
| `body_fat_percentage` | Body fat | decimal(4,1) % | No | — | 3 | 75 | — | nullable\|numeric\|between:3,75 | — | User Input | Drives fat mass, FFM, FFMI and Katch-McArdle BMR. |
| `fat_mass_kg` | Fat mass | decimal(5,1) kg | No | Calculated | — | — | — | not accepted from input | Only when body fat % and weight are present; otherwise null. | Auto-Generated | — |
| `bmi` | BMI | decimal(4,1) kg/m² | No | Calculated | — | — | — | not accepted from input | Needs weight and height > 0. | Auto-Generated | — |
| `fat_free_mass_kg` | Fat-free mass (FFM) | decimal(5,1) kg | No | Calculated | — | — | — | not accepted from input | Needs body fat %; otherwise null. | Auto-Generated | — |
| `lean_body_mass_kg` | Lean body mass | decimal(5,1) kg | No | — | 15 | 150 | — | nullable\|numeric\|between:15,150 | — | User Input | Never derived. |
| `muscle_mass_kg` | Muscle mass | decimal(5,1) kg | No | — | 10 | 100 | — | nullable\|numeric\|between:10,100 | — | User Input | — |
| `muscle_mass_percentage` | Muscle mass | decimal(4,1) % | No | Calculated | — | — | — | not accepted from input | Empty when muscle mass is missing. | Auto-Generated | — |
| `ffmi` | FFMI | decimal(4,1) kg/m² | No | Calculated | — | — | — | not accepted from input | Needs body fat %. | Auto-Generated | — |
| `skeletal_muscle_mass_kg` | Skeletal muscle mass (SMM) | decimal(5,1) kg | No | Calculated | — | — | — | not accepted from input | Needs ICW > 0 (so needs ECW). | Auto-Generated | — |
| `visceral_fat_score` | Visceral fat score | unsigned tinyint | No | — | 1 | 59 | — | nullable\|integer\|between:1,59 | — | User Input | — |
| `bone_mass_kg` | Bone mass | decimal(3,1) kg | No | — | 0.5 | 5 | — | nullable\|numeric\|between:0.5,5 | — | User Input | — |
| `total_body_water_kg` | Total body water (TBW) | decimal(5,1) L | No | Calculated (Watson) | — | — | — | not accepted from input | Needs weight, height and gender. | Auto-Generated | Stored in a `_kg` column but the unit is litres. |
| `total_body_water_percentage` | TBW share of weight | decimal(4,1) % | No | Calculated | — | — | — | not accepted from input | — | Auto-Generated | — |
| `extracellular_water_kg` | Extracellular water (ECW) | decimal(5,1) L | No | — | 5 | 30 | — | nullable\|numeric\|between:5,30 | — | User Input | — |
| `intracellular_water_kg` | Intracellular water (ICW) | decimal(5,1) L | No | Calculated | — | — | — | not accepted from input | Only when ECW and TBW are present; otherwise null. | Auto-Generated | — |
| `ecw_icw_ratio` | ECW : ICW ratio | decimal(4,2) | No | Calculated | — | — | — | not accepted from input | Needs ICW > 0. | Auto-Generated | — |
| `ecw_tbw_ratio` | ECW : TBW ratio | decimal(5,3) | No | Calculated | — | — | — | not accepted from input | Needs ECW and TBW > 0. | Auto-Generated | — |
| `phase_angle` | Phase angle | decimal(4,1) degrees | No | — | 1 | 15 | — | nullable\|numeric\|between:1,15 | — | User Input | — |
| `bmr_kcal` | BMR (Mifflin-St Jeor) | unsigned smallint kcal | No | Calculated | — | — | — | not accepted from input | Needs weight, height, gender. | Auto-Generated | — |
| `bmr_katch_kcal` | BMR (Katch-McArdle) | unsigned smallint kcal | No | Calculated | — | — | — | not accepted from input | Needs body fat %. | Auto-Generated | — |
| `tanita_bmr_kcal` | Device BMR | unsigned smallint kcal | No | — | 0 | 65535 | — | nullable\|integer\|min:0\|max:65535 | — | User Input | — |
| `tanita_bmr_kj` | Device BMR | unsigned smallint kJ | No | — | 0 | 65535 | — | nullable\|integer\|min:0\|max:65535 | Filled with `round(kcal x 4.184)` while the field has not been typed in and kcal is present. | User Input / Auto-Generated | Server rule: a submitted kJ is kept; otherwise derived from kcal. |
| `basal_metabolic_rate` | Device BMR (analyser) | unsigned smallint kcal | No | — | 0 | 65535 | — | nullable\|integer\|min:0\|max:65535 | — | User Input | — |
| `metabolic_age` | Metabolic age | unsigned tinyint years | No | — | 12 | 90 | — | nullable\|integer\|between:12,90 | — | User Input | The source mentions "API 1 to 120" for the external API; this form uses 12-90. |
| `metabolic_age_difference` | Metabolic age difference | integer (years) | No | Calculated at read time | — | — | — | not accepted from input | Needs `metabolic_age`. | Auto-Generated | `age - metabolic_age`. Positive = "N yrs younger", negative = "N yrs older", zero = "same as actual". Model accessors `metabolic_age_difference` and `metabolic_age_label`. |
| `physique_rating` | Physique rating | unsigned tinyint | No | — | 11 | 69 | — | nullable\|integer\|between:11,69; last digit 1-9 | — | User Input | Physique Rating Chart code (`documentation/.slider-bar-reference.md` section 11): tens digit = fat row 1 Obese, 2 Over fat, 3-4 Healthy, 5 Under fat, 6 Low fat; units digit = muscle column 1-9 (1-3 "-", 4-6 "0", 7-9 "+"). Stored in `body_composition_segmentals`. A value saved earlier on the 1-9 scale is shown as legacy and is not sent to the provider. |

### 2.2 Segmental analysis (`body_composition_segmentals`, one row per body composition)

Five segments: left arm, right arm, trunk, left leg, right leg. Submitted as top-level fields named `<segment>_<suffix>`.

| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `left_arm_muscle_score` | Left Arm: Muscle Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `left_arm_muscle_mass_kg` | Left Arm: Muscle Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `left_arm_fat_score` | Left Arm: Fat Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `left_arm_fat_mass_kg` | Left Arm: Fat Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `right_arm_muscle_score` | Right Arm: Muscle Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `right_arm_muscle_mass_kg` | Right Arm: Muscle Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `right_arm_fat_score` | Right Arm: Fat Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `right_arm_fat_mass_kg` | Right Arm: Fat Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `trunk_muscle_score` | Trunk: Muscle Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `trunk_muscle_mass_kg` | Trunk: Muscle Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `trunk_fat_score` | Trunk: Fat Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `trunk_fat_mass_kg` | Trunk: Fat Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `left_leg_muscle_score` | Left Leg: Muscle Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `left_leg_muscle_mass_kg` | Left Leg: Muscle Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `left_leg_fat_score` | Left Leg: Fat Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `left_leg_fat_mass_kg` | Left Leg: Fat Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `right_leg_muscle_score` | Right Leg: Muscle Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `right_leg_muscle_mass_kg` | Right Leg: Muscle Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |
| `right_leg_fat_score` | Right Leg: Fat Score | decimal(8,2) score | No | — | -4 | 4 | — | nullable\|numeric\|between:-4,4 | — | User Input | Device score; a negative score means below the reference. |
| `right_leg_fat_mass_kg` | Right Leg: Fat Mass (kg) | decimal(8,2) kg | No | — | 0 | 9999 | — | nullable\|numeric\|min:0\|max:9999 | — | User Input | — |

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
| Field / Column | Storage Type | Notes |
| --- | --- | --- |
| `measurement_date` | Database Field | — |
| `age` | Calculated Field | Persisted so the record keeps the age at measurement. |
| `gender` | Database Field | Persisted snapshot. |
| `height_cm` | Database Field | — |
| `height_inch` | Calculated Field | — |
| `weight_kg` | Database Field | — |
| `body_type` | Database Field | — |
| `body_fat_percentage` | Database Field | — |
| `fat_mass_kg` | Calculated Field | — |
| `bmi` | Calculated Field | — |
| `fat_free_mass_kg` | Calculated Field | — |
| `lean_body_mass_kg` | Database Field | — |
| `muscle_mass_kg` | Database Field | — |
| `muscle_mass_percentage` | Calculated Field | — |
| `ffmi` | Calculated Field | — |
| `skeletal_muscle_mass_kg` | Calculated Field | — |
| `visceral_fat_score` | Database Field | — |
| `bone_mass_kg` | Database Field | — |
| `total_body_water_kg` | Calculated Field | — |
| `total_body_water_percentage` | Calculated Field | — |
| `extracellular_water_kg` | Database Field | — |
| `intracellular_water_kg` | Calculated Field | — |
| `ecw_icw_ratio` | Calculated Field | — |
| `ecw_tbw_ratio` | Calculated Field | — |
| `phase_angle` | Database Field | — |
| `bmr_kcal` | Calculated Field | — |
| `bmr_katch_kcal` | Calculated Field | — |
| `tanita_bmr_kcal` | Database Field | — |
| `tanita_bmr_kj` | Database Field | — |
| `basal_metabolic_rate` | Database Field | — |
| `metabolic_age` | Database Field | — |
| `metabolic_age_difference` | Calculated Field | Not stored (model attribute computed on read). |
| `physique_rating` | Database Field | — |
| `left_arm_muscle_score` | Database Field | Table `body_composition_segmentals`. |
| `left_arm_muscle_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `left_arm_fat_score` | Database Field | Table `body_composition_segmentals`. |
| `left_arm_fat_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `right_arm_muscle_score` | Database Field | Table `body_composition_segmentals`. |
| `right_arm_muscle_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `right_arm_fat_score` | Database Field | Table `body_composition_segmentals`. |
| `right_arm_fat_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `trunk_muscle_score` | Database Field | Table `body_composition_segmentals`. |
| `trunk_muscle_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `trunk_fat_score` | Database Field | Table `body_composition_segmentals`. |
| `trunk_fat_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `left_leg_muscle_score` | Database Field | Table `body_composition_segmentals`. |
| `left_leg_muscle_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `left_leg_fat_score` | Database Field | Table `body_composition_segmentals`. |
| `left_leg_fat_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `right_leg_muscle_score` | Database Field | Table `body_composition_segmentals`. |
| `right_leg_muscle_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `right_leg_fat_score` | Database Field | Table `body_composition_segmentals`. |
| `right_leg_fat_mass_kg` | Database Field | Table `body_composition_segmentals`. |
| `<segment>_fat_percent`, `<segment>_fat_amount`, `<segment>_free_fat_score` (x5) | Database Field | Imported. Columns exist; no form input and no import screen yet. |
| `id`, `profilee_id` | System Generated | `profilee_id` cascades from `profilees`; index on (`profilee_id`, `measurement_date`). |
| `body_composition_segmentals.body_composition_id` | System Generated | Unique foreign key; created/updated together with the main record in one transaction. |
| `created_by`, `updated_by`, `deleted_by`, timestamps, `deleted_at` | System Generated | Audit columns and soft delete (main record). |
| Metabolic age text, lifestyle context panel | Read-Only Display Field | Computed for display; not persisted. |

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
