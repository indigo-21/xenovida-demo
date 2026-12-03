# Essential+ Report API: Integration Guide

Version 1. Base path `/api/v1`.

## 1. Overview

The Essential+ Report API turns a completed health assessment into an Essential+ PDF report. Your system sends the raw assessment data. XenoVida validates it, stores it, calculates every derived value and returns the finished report.

| You send | XenoVida calculates |
|---|---|
| Patient reference, date of birth, gender | Age |
| Initial questionnaire (optional), GHLQ, GPPAQ and Diet answers | GPPAQ Physical Activity Index, Diet / Carbohydrate / Inflammation scores, lifestyle score |
| Measurements (blood pressure, waist and hip, lipids, HbA1c) | Waist-to-hip ratio, mean arterial pressure, cholesterol ratios, HbA1c % (from mmol/mol) |
| Body composition device values | BMI, fat mass, fat-free mass, FFMI, muscle %, skeletal muscle mass, body water, BMR |
| nothing | **Heart Age and cardiovascular risk** (QRISK3), **Diabetes Risk** |

Do not send any calculated value. They are ignored or recomputed.

### Workflow

```
Your system
   | POST /api/v1/essential-report  (API key)
   v
1. Authenticate the API key and its scope
2. Validate the payload (formats, ranges, required fields, questionnaire answers)
3. Store the assessment (patient, body composition, measurements, questionnaires)
4. Calculate derived values, Diabetes Risk and Heart Age
5. Generate the Essential+ PDF
6. Return the PDF (or a link to it) and the patient reference and measurement date
7. Log the successful request. This is the billable usage event.
```

### Important rules

- **One request, one complete assessment.** Questionnaires, measurements and body composition are all required (the Initial questionnaire is optional).
- **Nothing is saved when validation fails**, and a failed request is not billed.
- **Each successful request is billed once**, including a re-submission. Downloading a `report_url` is not billed.
- **Re-submitting the same `measurement_date` for the same patient updates that day's records** instead of creating duplicates.
- **A `measurement_date` earlier than the patient's latest stored assessment is rejected.** Derived assessments are always built from the latest data, so back-dating would mix old and new values.
- A `patient_reference` belongs to the client that first submitted it. Another client cannot use it.

## 2. Authentication

Requests are authenticated with a client API key. Keys are created by your administrator (Admin > Client Keys) and shown in the Client Portal under **API Key**. The key must hold the **Essential+ Report** access scope (`essential_report`) and be active and not expired.

| Header | Value |
|---|---|
| `Authorization` | `Bearer <api_key>` (or send the key in `X-Api-Key: <api_key>`) |
| `Content-Type` | `application/json` |
| `Accept` | `application/json` for a JSON response with a link, or `application/pdf` for the raw PDF |

Keep the key secret and send it only over HTTPS. Rate limit: 60 requests per minute per key.

```bash
curl -X POST https://your-host/api/v1/essential-report \
  -H "Authorization: Bearer xv_your_api_key" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d @assessment.json
```

## 3. Endpoints

### POST `/api/v1/essential-report`

Submit an assessment and generate the report. Requires an API key.

| `Accept` header | Response |
|---|---|
| `application/json` (default, also used when no header or `*/*` is sent) | JSON with `patient_reference_number`, `measurement_date` and a `report_url` |
| `application/pdf` | The raw PDF, with the patient reference and date in response headers |

### GET `/api/v1/essential-report/files/{file}`

The `report_url` returned in the JSON response. It is a signed link and needs no API key. It is valid for **24 hours** and the file is kept for 7 days. A modified or expired link returns `403`. This endpoint is not billed.

## 4. Request payload

Dates use `YYYY-MM-DD`. Numbers are sent as JSON numbers. Booleans are `true` / `false`.

### Complete example

The questionnaire `answers` are abbreviated here. Send every required question (see section 4.5).

```json
{
  "patient_reference": "PAT-00001",
  "measurement_date": "2026-12-01",
  "patient": { "dob": "1981-03-14", "gender": "Male" },

  "measurements": {
    "waist_circumference": 94.5,
    "hip_circumference": 109.5,
    "systolic_bp": 129,
    "diastolic_bp": 75,
    "heart_rate": 57,
    "hba1c_mmol": 29,
    "cholesterol": 4.55,
    "hdl": 1.37,
    "ldl": 2.64
  },

  "body_composition": {
    "height_cm": 180,
    "weight_kg": 95.9,
    "body_type": "Normal",
    "body_fat_percentage": 24.3,
    "muscle_mass_kg": 69.0,
    "bone_mass_kg": 3.6,
    "visceral_fat_score": 10,
    "extracellular_water_kg": 20.8,
    "phase_angle": 7.1,
    "metabolic_age": 47,
    "basal_metabolic_rate": 1891,
    "segmental": {
      "left_arm":  { "muscle_score": 0, "muscle_mass_kg": 3.9,  "fat_score": 2, "fat_mass_kg": 1.4 },
      "right_arm": { "muscle_score": 0, "muscle_mass_kg": 3.8,  "fat_score": 2, "fat_mass_kg": 1.4 },
      "trunk":     { "muscle_score": 1, "muscle_mass_kg": 35.9, "fat_score": 1, "fat_mass_kg": 15.8 },
      "left_leg":  { "muscle_score": 2, "muscle_mass_kg": 12.5, "fat_score": -2, "fat_mass_kg": 2.3 },
      "right_leg": { "muscle_score": 2, "muscle_mass_kg": 12.9, "fat_score": -2, "fat_mass_kg": 2.4 }
    }
  },

  "questionnaires": {
    "ghlq": {
      "ethnic_group": "White - British",
      "smoke_status": "No (Never Smoked)",
      "drink_alcohol": true,
      "alcohol_units_per_week": "10",
      "general_health": "Fairly Good",
      "sleep_quality": "Fairly Poor",
      "sleep_reason": "Work-related stress",
      "medical_history": {
        "raised_sugar_family": { "status": "no" },
        "raised_bp_you": { "status": "no" },
        "cvd_father": { "status": "no" }
      }
    },
    "gppaq": {
      "answers": {
        "1": "Office manager",
        "2": "I spend most of my time at work sitting (e.g. office, driving)",
        "3": "3 hours or more"
      }
    },
    "diet": {
      "answers": {
        "1": "0",
        "2": "No",
        "19": ["olive oil", "rapeseed oil"]
      }
    },
    "initial": {
      "answers": {
        "1": ["To improve my health", "To improve my sleep"],
        "2": ["Poor sleep quality"]
      }
    }
  }
}
```

### 4.1 Top level and patient

| Field | Type | Required | Validation | Description |
|---|---|---|---|---|
| `patient_reference` | string | Yes | max 255 | Your unique patient reference. Created on first use. |
| `measurement_date` | date | Yes | `YYYY-MM-DD`, not in the future, not earlier than the patient's latest stored assessment | Date of the assessment. Printed on the report. |
| `patient.dob` | date | Yes | `YYYY-MM-DD`, after 1900-01-01, before today | Date of birth. Used for age. |
| `patient.gender` | string | Yes | `Male` or `Female` | Used for reference ranges and risk calculations. |

No names, addresses or contact details are accepted or stored.

### 4.2 `measurements`

| Field | Type | Required | Validation | Description |
|---|---|---|---|---|
| `waist_circumference` | number | Yes | 30 to 250 (cm) | Waist |
| `hip_circumference` | number | Yes | 30 to 250 (cm) | Hips |
| `systolic_bp` | integer | Yes | 50 to 300 (mmHg) | Systolic blood pressure |
| `diastolic_bp` | integer | Yes | 30 to 200 (mmHg) | Diastolic blood pressure |
| `heart_rate` | integer | Yes | 20 to 250 (bpm) | Resting heart rate |
| `hba1c_percent` | number | Yes, unless `hba1c_mmol` is sent | 2 to 20 (%) | HbA1c in % |
| `hba1c_mmol` | number | Yes, unless `hba1c_percent` is sent | 10 to 200 (mmol/mol) | HbA1c in mmol/mol. Converted to % when `hba1c_percent` is not sent. |
| `cholesterol` | number | Yes | 0.5 to 20 (mmol/L) | Total cholesterol |
| `hdl` | number | Yes | 0.1 to 6 (mmol/L) | HDL |
| `ldl` | number | Yes | 0.1 to 15 (mmol/L) | LDL |
| `triglycerides` | number | No | 0.1 to 30 (mmol/L) | Triglycerides |
| `height_cm` | number | No | 50 to 250 | Defaults to `body_composition.height_cm` |
| `electrical_implant`, `exercised_this_morning`, `patient_advised` | boolean | No | | Flags recorded with the measurement |
| `type_of_exercise`, `body_analyser_comments`, `blood_pressure_comments`, `cardiac_risk_assessment` | string | No | max 2000 | Free text |
| `clinical_measures_taken_by` | string | No | max 255 | Name of the person who took the measurements |

Calculated by XenoVida: waist-to-hip ratio, mean arterial pressure, cholesterol-to-HDL ratio, LDL-to-HDL ratio, blood pressure alert.

### 4.3 `body_composition`

| Field | Type | Required | Validation | Description |
|---|---|---|---|---|
| `height_cm` | number | Yes | 50 to 250 | Height |
| `weight_kg` | number | Yes | 20 to 350 | Weight |
| `body_type` | string | Yes | `Normal` or `Athletic` | Analyser body type setting |
| `body_fat_percentage` | number | Yes | 3 to 75 | Body fat % |
| `muscle_mass_kg` | number | Yes | 10 to 100 | Muscle mass |
| `bone_mass_kg` | number | Yes | 0.5 to 5 | Bone mass |
| `visceral_fat_score` | integer | Yes | 1 to 59 | Visceral fat rating |
| `extracellular_water_kg` | number | Yes | 5 to 30 | Extracellular water |
| `phase_angle` | number | Yes | 1 to 15 | Phase angle in degrees |
| `metabolic_age` | integer | Yes | 1 to 120 | Metabolic age |
| `basal_metabolic_rate` | integer | Yes | 500 to 6000 (kcal) | BMR |
| `intracellular_water_kg` | number | No | 10 to 50 | When omitted it is calculated as total body water minus extracellular water |
| `lean_body_mass_kg` | number | No | 15 to 150 | |
| `tanita_bmr_kcal`, `tanita_bmr_kj` | integer | No | 500 to 6000, 2000 to 25000 | |
| `physique_rating` | integer | No | 1 to 69 | Physique rating code |
| `device_model` | string | No | max 100 | |
| `segmental` | object | No | | Per-segment values. Without it the segmental page of the report states that no data was recorded. |

`segmental` keys: `left_arm`, `right_arm`, `trunk`, `left_leg`, `right_leg`. Each holds:

| Field | Type | Validation |
|---|---|---|
| `muscle_score` | number | -4 to 4 |
| `muscle_mass_kg` | number | 0 to 100 |
| `fat_score` | number | -4 to 4 |
| `fat_mass_kg` | number | 0 to 100 |

Calculated by XenoVida: age, BMI, fat mass, fat-free mass, FFMI, muscle %, skeletal muscle mass, total body water (kg and %), ECW/ICW and ECW/TBW ratios, Mifflin and Katch-McArdle BMR.

### 4.4 `questionnaires.ghlq` (General Health & Lifestyle Questionnaire)

| Field | Type | Required | Accepted values |
|---|---|---|---|
| `ethnic_group` | string | Yes | `Any other`, `Any other Asian background`, `Any other Black background`, `Any other Mixed background`, `Any other White background`, `Asian or Asian British - Bangladeshi`, `Asian or Asian British - Indian`, `Asian or Asian British - Pakistani`, `Black or Black British - African`, `Black or Black British - Caribbean`, `Chinese`, `Hispanic`, `Mixed - White & Asian`, `Mixed - White & Black African`, `Mixed - White & Black Caribbean`, `White - British`, `White - Irish` |
| `smoke_status` | string | Yes | `Yes`, `No (Never Smoked)`, `No (Stopped Smoking)` |
| `cigarettes_per_day` | integer | When `smoke_status` is `Yes` | 0 to 100 |
| `drink_alcohol` | boolean | Yes | `true` / `false` |
| `alcohol_units_per_week` | string | No | e.g. `"10"` |
| `alcohol_pattern` | string | No | `Spread throughout the week`, `Consumed within 1-2 days` |
| `general_health` | string | Yes | `Very Good`, `Fairly Good`, `Fairly Poor`, `Poor` |
| `general_health_reason` | string | When `general_health` is `Fairly Poor` or `Poor` | max 2000 |
| `sleep_quality` | string | Yes | `Very Good`, `Fairly Good`, `Fairly Poor`, `Poor` |
| `sleep_reason` | string | When `sleep_quality` is `Fairly Poor` or `Poor` | max 2000 |
| `sleep_factor` | string | No | `Shift Worker`, `International Travel`, `Baby / Young Children`, `Frequent Toilet Visits`, `Stress`, `Overactive Mind` |
| `medical_history` | object | Yes | See below |
| `gender_at_birth` | string | No | `Male`, `Female`. Defaults to `patient.gender`. |
| `post_menopause`, `registered_with_gp`, `vape`, `stress_at_work`, `stress_outside_work`, `isolated_lonely`, `regular_treatments`, `dietary_supplements`, `other_condition` | boolean | No | |
| `menopause_issues` | string | No | `Yes`, `No`, `N/A` |
| `other_condition_name`, `other_condition_medication`, `other_condition_lifestyle`, `other_condition_psychological`, `treatment_name`, `treatment_reason`, `supplement_name`, `supplement_reason`, `menopause_issues_detail`, `goal_health_issue`, `goal_weight_change` | string | No | max 2000 |
| `goals` | object | No | Goal key to rank 1, 2 or 3 |

`medical_history` is an object keyed by row. Each row is `{ "status": "yes" | "no" | "dont_know", "medication": "...", "lifestyle": "...", "psychological": "..." }`. The three text fields are optional and only used for rows ending `_you`.

| Row key | Meaning | Required |
|---|---|---|
| `raised_sugar_family` | Parent, brother, sister or child with diabetes | **Yes** (`yes` or `no`) |
| `raised_bp_you` | Raised blood pressure, the patient | **Yes** (`yes` or `no`) |
| `raised_sugar_you` | Raised sugar (diabetes), the patient | No |
| `low_sugar_you`, `raised_lipids_you`, `cvd_you`, `atrial_fib_you`, `glandular_you`, `psychological_you`, `kidney_you`, `rheumatoid_you` | The patient's own conditions | No |
| `raised_bp_family`, `raised_lipids_family`, `glandular_family`, `cvd_father`, `cvd_mother` | Family members | No |

`cvd_you` is heart attack, angina, stroke or TIA. `cvd_father` and `cvd_mother` are heart attack or angina before age 60. `raised_sugar_family` and `raised_bp_you` drive Diabetes Risk, so `dont_know` is not accepted for them. Any other key is rejected.

### 4.5 Questionnaire answers (`initial`, `gppaq`, `diet`)

Each of `questionnaires.initial`, `questionnaires.gppaq` and `questionnaires.diet` has an `answers` object:

- **Key:** the question number from the tables below, as a string (`"1"`, `"2"`, ...).
- **Choice questions:** the exact choice text from the table. Case and repeated spaces are ignored. Any other text is rejected and the error lists the accepted values.
- **List questions:** an array of choice texts.
- **Text questions:** a string of up to 2000 characters.
- Every question marked **Required** must be answered. Unknown question numbers are rejected.
- `questionnaires.initial` is optional. When it is sent, its required questions must be answered.

#### Initial Questionnaire (`questionnaires.initial.answers`)

| No. | Question | Type | Required | Accepted answers |
|---|---|---|---|---|
| 1 | Why are you interested in a health check? | list of choices | Yes | `I want to find out about myself`<br>`To improve my health`<br>`My health risks and cardiovascular age`<br>`To improve my sleep`<br>`How well I am ageing`<br>`Whether my hormones are in balance`<br>`My metabolic age`<br>`The amount of fat and muscle I have`<br>`My visceral fat score`<br>`My energy utilisation`<br>`Why I struggle with weight gain`<br>`What impact my lifestyle is having on my health`<br>`What impact my diet is having on my health`<br>`Coping strategies and stress management` |
| 2 | Do you suffer from any of the following? | list of choices | Yes | `Chronic health conditions`<br>`Fatigue, low energy levels, or lack of alertness`<br>`Weight management issues`<br>`Stress and anxiety`<br>`Chronic pain`<br>`General feeling of poor health`<br>`Poor skin condition`<br>`Poor appetite control`<br>`Poor sleep quality`<br>`Food intolerance or dietary concerns` |

#### GPPAQ (`questionnaires.gppaq.answers`)

| No. | Question | Type | Required | Accepted answers |
|---|---|---|---|---|
| 1 | What is your current job or occupation? | text | No | Free text (max 2000 characters) |
| 2 | Please describe the type and amount of physical activity involved in your work: | one choice | Yes | `I am not in employment (e.g. retired, unemployed, student)`<br>`I spend most of my time at work sitting (e.g. office, driving)`<br>`I spend most of my time at work standing or walking but not carrying/lifting (e.g. shop assistant, teaching)`<br>`My work involves definite physical effort including handling heavy objects and use of tools (e.g. plumber, electrician)`<br>`My work involves vigorous physical activity including handling very heavy objects (e.g. builder, labourer)` |
| 3 | During the last week, how many hours did you spend on each of the following activities? Walking: | one choice | Yes | `None`<br>`Some but less than 1 hour`<br>`1 hour but less than 3 hours`<br>`3 hours or more` |
| 4 | During the last week, how many hours did you spend cycling? | one choice | Yes | `None`<br>`Some but less than 1 hour`<br>`1 hour but less than 3 hours`<br>`3 hours or more` |
| 5 | During the last week, how many hours did you spend on swimming/keep fit/gym? | one choice | Yes | `None`<br>`Some but less than 1 hour`<br>`1 hour but less than 3 hours`<br>`3 hours or more` |
| 6 | During the last week, how many hours did you spend on housework/childcare? | one choice | Yes | `None`<br>`Some but less than 1 hour`<br>`1 hour but less than 3 hours`<br>`3 hours or more` |
| 7 | During the last week, how many hours did you spend gardening/DIY? | one choice | Yes | `None`<br>`Some but less than 1 hour`<br>`1 hour but less than 3 hours`<br>`3 hours or more` |
| 8 | How would you describe your usual walking pace? | one choice | Yes | `Slow pace (i.e. less than 3 mph)`<br>`Steady average pace`<br>`Brisk pace`<br>`Fast pace (i.e. over 4 mph)` |
| 9 | How active would you say you are compared to other people your age? | one choice | Yes | `Much less active`<br>`Less active`<br>`About the same`<br>`More active`<br>`Much more active` |
| 10 | Are there any physical activities you would like to do more of, or barriers preventing you from being more active? | text | No | Free text (max 2000 characters) |

#### Diet Questionnaire (`questionnaires.diet.answers`)

| No. | Question | Type | Required | Accepted answers |
|---|---|---|---|---|
| 1 | How many teaspoons of sugar do you add to your food and drink daily? | one choice | Yes | `5 or more`<br>`3-4`<br>`1-2`<br>`0` |
| 2 | Do you use artificial sweeteners in your food or drink? | one choice | Yes | `Yes`<br>`No` |
| 3 | How many cups of caffeinated teas/ coffees do you drink daily? | one choice | Yes | `4 or more`<br>`2-3`<br>`1`<br>`<1` |
| 4 | Estimate your alcohol consumption. How often do you drink the equivalent of one glass (175ml) of wine or 1 pint (600 ml) of beer, or one measure of spirits | one choice | Yes | `at least 2 per day`<br>`1-2 most days`<br>`1-2 per week`<br>`less than weekly` |
| 5 | How often do you eat fried foods? | one choice | Yes | `everyday or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 6 | How often do you eat processed 'fast food' (e.g. ready meals or takeaways)? | one choice | Yes | `everyday or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 7 | How often do you eat processed meats (such as sausages, ham or smoked salmon), or meat alternatives (e.g. Quorn)? | one choice | Yes | `everyday or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 8 | How often do you eat meals that are homemade from scratch (e.g. sauces made rather than bought)? | one choice | Yes | `everyday or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 9 | How often do you eat milk chocolate (< 70%), pastries, cakes, biscuits or sweets? | one choice | Yes | `everyday or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 10 | How many portions of vegetables (including vegetable juices, beans, lentils, pulses, sweet potatoes but NOT potatoes) do you typically eat daily (portion= 80g i.e.1 medium carrot or equivalent)? | one choice | Yes | `0`<br>`1-2`<br>`3-4`<br>`5 or more` |
| 11 | How many portions of fresh fruit (excluding bananas and fruit juices) do you typically eat daily (portion= 80g I.e. 1 medium apple or equivalent)? | one choice | Yes | `0`<br>`1-2`<br>`3-4`<br>`5 or more` |
| 12 | How much fluid do you drink each day (include water and herbals teas, but not caffeinated drinks, fruit juices, sodas or sports drinks)? | one choice | Yes | `a small glass (200ml)`<br>`up to 1litre`<br>`1-2litres`<br>`more than 2litres` |
| 13 | How often do you choose whole grain foods rather than white rice/pasta, foods made with white flour or white bread? | one choice | Yes | `always`<br>`often`<br>`occasionally`<br>`rarely or never` |
| 14 | How many slices of bread do you eat per day, on average? | one choice | Yes | `none`<br>`1-2`<br>`3-4`<br>`more than 4` |
| 15 | Are there some foods you feel addicted to or that you crave? | one choice | Yes | `Yes`<br>`No` |
| 16 | If your answer to question 15 is yes, then which foods do you crave? | text | No | Free text (max 2000 characters) |
| 17 | How often do you eat oily fish (eg. salmon, sardines, mackerel)? Don't include tinned tuna. | one choice | Yes | `4 or more times or week`<br>`2-3 times or week`<br>`once per week`<br>`less than weekly` |
| 18 | How often do you eat nuts or seeds (eg pumpkin, sunflower, flax, sesame)? | one choice | Yes | `3 or more times per week`<br>`2-3 times or week`<br>`once per week`<br>`less than weekly` |
| 19 | Which oils do you typically use for cooking (frying, baking)? Please select TWO options that best apply to you | list of choices | Yes | `sunflower/vegetable oil/margarine`<br>`olive oil`<br>`butter`<br>`lard/dripping/goose fat`<br>`coconut oil/ghee`<br>`rapeseed oil` |
| 20 | If you repeatedly diet to try to lose weight, how often do you try out different diets, or go back to a diet after a break (YoYo dieting)? | one choice | Yes | `Always`<br>`Frequently`<br>`Occasionally`<br>`Never` |
| 21 | What quality of meat and fish do you usually most often eat? | one choice | Yes | `free range/organic/wild`<br>`supermarket best quality or superior range`<br>`supermarket value range or processed meats`<br>`do not eat meat or fish` |
| 22 | How often do you drink sports drinks or carbonated drinks such as colas (diet or original)? | one choice | Yes | `every or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 23 | Do you choose foods labelled "low fat" over the standard version? | one choice | Yes | `Yes`<br>`No` |
| 24 | How often do you eat crisps or savoury snacks including dry roasted peanuts? | one choice | Yes | `every or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 25 | How often do you drink 'shop bought' fruit juices or smoothies? | one choice | Yes | `every or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 26 | How often do you eat fermented foods such as natural yogurt, sauerkraut, kimchi, kombucha etc? | one choice | Yes | `every or most days`<br>`once or twice weekly`<br>`once or twice monthly`<br>`rarely or never` |
| 27 | Is there anything else regarding your current diet that you would like us to be aware of, for example any intolerances? | text | No | Free text (max 2000 characters) |


## 5. Validation rules

- Validation covers the structure, required fields, formats, accepted values and numeric ranges listed in section 4.
- All errors are returned together. Nothing is stored when any error is present.
- Values inside the accepted range but outside the range of the cardiovascular risk engine (for example systolic pressure below 70 or above 210, a cholesterol ratio outside 1 to 12, a BMI outside 15 to 47, or an age outside 25 to 84) are stored and the report is produced, but Heart Age is not available and a `warnings` entry explains why.

## 6. Responses

### 200 OK: JSON (`Accept: application/json`)

```json
{
  "patient_reference_number": "PAT-00001",
  "measurement_date": "2026-12-01",
  "report_url": "https://your-host/api/v1/essential-report/files/6f1d...?expires=1764664800&signature=...",
  "report_expires_at": "2026-12-02T10:00:00+00:00",
  "warnings": []
}
```

`warnings` lists anything that did not stop the report, for example:

```json
"warnings": ["Heart Age is not available: Heart age not available for this calculation."]
```

### 200 OK: PDF (`Accept: application/pdf`)

The body is the PDF (`Content-Type: application/pdf`). Metadata is in the headers:

| Header | Value |
|---|---|
| `X-Patient-Reference-Number` | `PAT-00001` |
| `X-Measurement-Date` | `2026-12-01` |
| `X-Report-Warnings` | Number of warnings (use the JSON mode to read them) |

### 401 Unauthorized

```json
{ "message": "Invalid or expired API key." }
```
Also returned when no key is sent (`API key is required.`).

### 403 Forbidden

```json
{ "message": "This API key does not grant access to this resource." }
```
The key does not hold the Essential+ Report scope. Ask your administrator to enable it.

### 422 Unprocessable Entity (validation)

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "measurements.systolic_bp": ["The measurements.systolic bp field must be between 50 and 300."],
    "questionnaires.diet.answers.1": ["Question 1: \"a thousand teaspoons\" is not a valid choice. Allowed: 5 or more | 3-4 | 1-2 | 0"],
    "questionnaires.gppaq.answers.2": ["Question 2 is required: Please describe the type and amount of physical activity involved in your work:"],
    "measurement_date": ["A newer assessment (2026-12-01) already exists for this patient. The measurement_date must be 2026-12-01 or later."],
    "patient_reference": ["This patient reference is not available for your account."]
  }
}
```

### 429 Too Many Requests

Returned when the 60 requests per minute limit is exceeded. Retry after the `Retry-After` header.

### 500 Processing or report generation error

```json
{
  "success": false,
  "message": "The report could not be generated. No charge has been made. Please try again or contact support."
}
```
Only successful (2xx) requests are logged and billed, so a failed request is not charged. Details are written to the XenoVida application log.

## 7. PDF generation workflow

1. **Data submission.** `POST /api/v1/essential-report` with the payload above.
2. **Validation.** Structure and values are checked, then every questionnaire answer is matched to a stored choice. Any error stops the request with `422`.
3. **Assessment processing.** The patient, body composition, measurements, GHLQ, GPPAQ, Diet and optional Initial questionnaire are stored. A repeat submission for the same date updates the earlier records.
4. **Score calculation.** BMI, FFMI, ratios, body water, GPPAQ Physical Activity Index, Diet / Carbohydrate / Inflammation scores and the other derived values are calculated. Diabetes Risk is scored from the patient's age, gender, ethnic group, family history, waist, BMI and blood pressure history. Heart Age and 10-year cardiovascular risk are calculated with QRISK3.
5. **Essential+ Report generation.** The report is rendered from the stored data. Clinician commentary sections currently contain placeholder text.
6. **PDF delivery.** The PDF is returned directly, or stored and returned as a signed `report_url`.
7. **Usage logging.** One usage event is recorded for the client and patient reference. Usage and invoices are built from these events.

## 8. Usage and billing

Each successful report generation is one billable usage event, charged per report. A monthly platform fee also applies. Charges appear in the Client Portal Billing page and are invoiced monthly. Requests that fail validation, authentication or processing are not billed. Retrieving a `report_url` is not billed.
