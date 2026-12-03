# Diet Questionnaire — Payload Specification

> **Source of truth** for this module's payload, validation, storage and reporting.
> Extracted from the implementation (`app/Support/Questionnaires/QuestionnaireDefinitions.php::diet, app/Services/QuestionnaireService.php::scoreDiet`) and the workflow specifications under `documentation/markdowns/`.
> The placeholder files originally in `documentation/payloads/` were empty (0 bytes), so nothing could be extracted from them.

## 1. Module Overview

- **Purpose:** assesses eating habits and produces three scores (Diet, Carbohydrate, Inflammation) and a total.
- **Workflow position:** step 2 (Questionnaires), third questionnaire.
- **Dependencies:** none (independent of other modules).
- **Outputs:** `scores` = `{diet, carbohydrate, inflammation, total, answered}`. The total is shown on the Results page and as "Diet score (total)" in the read-only context panel of later steps.
- **Type key:** `diet` (route `POST /profilee/{profilee}/questionnaire/diet`).
- **Size:** 27 questions: 24 single-choice radios, 1 multi-select (Q19) and 2 free-text (Q16, Q27). 25 are scored. Field names are `q1` ... `q27`.

## 2. Field Definitions

Answers are submitted as `answers[qN]`. For radios the stored value is the **position** (`0`, `1`, `2`, `3`) of the chosen option as listed in section 6.

| Field Name | Label | Data Type | Required | Default Value | Minimum Value | Maximum Value | Accepted Values | Validation Rules | Conditional Logic | Data Source | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `q1` | 1. How many teaspoons of sugar do you add to your food and drink daily? | enum (string) | Yes | — | — | — | `0` = 5 or more<br>`1` = 3-4<br>`2` = 1-2<br>`3` = 0 | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q2` | 2. Do you use artificial sweeteners in your food or drink? | enum (string) | Yes | — | — | — | `0` = Yes<br>`1` = No | required\|string\|in:0,1 | — | User Input | — |
| `q3` | 3. How many cups of caffeinated teas/coffees do you drink daily? | enum (string) | Yes | — | — | — | `0` = 4 or more<br>`1` = 2-3<br>`2` = 1<br>`3` = <1 | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q4` | 4. Estimate your alcohol consumption. How often do you drink the equivalent of one glass (175ml) of wine, 1 pint (600ml) of beer, or one measure of spirits? | enum (string) | Yes | — | — | — | `0` = at least 2 per day<br>`1` = 1-2 most days<br>`2` = 1-2 per week<br>`3` = less than weekly | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q5` | 5. How often do you eat fried foods? | enum (string) | Yes | — | — | — | `0` = everyday or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q6` | 6. How often do you eat processed "fast food" (e.g. ready meals or takeaways)? | enum (string) | Yes | — | — | — | `0` = everyday or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q7` | 7. How often do you eat processed meats (such as sausages, ham or smoked salmon), or meat alternatives (e.g. Quorn)? | enum (string) | Yes | — | — | — | `0` = everyday or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q8` | 8. How often do you eat meals that are homemade from scratch (e.g. sauces made rather than bought)? | enum (string) | Yes | — | — | — | `0` = everyday or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q9` | 9. How often do you eat milk chocolate (< 70%), pastries, cakes, biscuits or sweets? | enum (string) | Yes | — | — | — | `0` = everyday or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q10` | 10. How many portions of vegetables (including vegetable juices, beans, lentils, pulses, sweet potatoes but NOT potatoes) do you typically eat daily (portion = 80g, i.e. 1 medium carrot or equivalent)? | enum (string) | Yes | — | — | — | `0` = 0<br>`1` = 1-2<br>`2` = 3-4<br>`3` = 5 or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q11` | 11. How many portions of fresh fruit (excluding bananas and fruit juices) do you typically eat daily (portion = 80g, i.e. 1 medium apple or equivalent)? | enum (string) | Yes | — | — | — | `0` = 0<br>`1` = 1-2<br>`2` = 3-4<br>`3` = 5 or more | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q12` | 12. How much fluid do you drink each day (include water and herbal teas, but not caffeinated drinks, fruit juices, sodas or sports drinks)? | enum (string) | Yes | — | — | — | `0` = a small glass (200ml)<br>`1` = up to 1 litre<br>`2` = 1-2 litres<br>`3` = more than 2 litres | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q13` | 13. How often do you choose whole grain foods rather than white rice/pasta, foods made with white flour or white bread? | enum (string) | Yes | — | — | — | `0` = always<br>`1` = often<br>`2` = occasionally<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q14` | 14. How many slices of bread do you eat per day, on average? | enum (string) | Yes | — | — | — | `0` = none<br>`1` = 1-2<br>`2` = 3-4<br>`3` = more than 4 | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q15` | 15. Are there some foods you feel addicted to or that you crave? | enum (string) | Yes | — | — | — | `0` = Yes<br>`1` = No | required\|string\|in:0,1 | — | User Input | — |
| `q16` | 16. If your answer to question 15 is yes, then which foods do you crave? | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | Shown when `q15` is `0`. | User Input | Hidden answers are not validated and not stored. |
| `q17` | 17. How often do you eat oily fish (e.g. salmon, sardines, mackerel)? Don't include tinned tuna. | enum (string) | Yes | — | — | — | `0` = 4 or more times or week<br>`1` = 2-3 times or week<br>`2` = once per week<br>`3` = less than weekly | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q18` | 18. How often do you eat nuts or seeds (e.g. pumpkin, sunflower, flax, sesame)? | enum (string) | Yes | — | — | — | `0` = 3 or more times per week<br>`1` = 2-3 times or week<br>`2` = once per week<br>`3` = less than weekly | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q19` | 19. Which oils do you typically use for cooking (frying, baking)? Please select TWO options that best apply to you. | array<string> | Yes | — | — | — | `0` = sunflower/vegetable oil/margarine<br>`1` = olive oil<br>`2` = butter<br>`3` = lard/dripping/goose fat<br>`4` = coconut oil/ghee<br>`5` = rapeseed oil | required\|array\|min:1; each: string\|in:0,1,2,3,4,5 | — | User Input | — |
| `q20` | 20. If you repeatedly diet to try to lose weight, how often do you try out different diets, or go back to a diet after a break (YoYo dieting)? | enum (string) | Yes | — | — | — | `0` = Always<br>`1` = Frequently<br>`2` = Occasionally<br>`3` = Never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q21` | 21. What quality of meat and fish do you usually most often eat? | enum (string) | Yes | — | — | — | `0` = free range/organic/wild<br>`1` = supermarket best quality or superior range<br>`2` = supermarket value range or processed meats<br>`3` = do not eat meat or fish | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q22` | 22. How often do you drink sports drinks or carbonated drinks such as colas (diet or original)? | enum (string) | Yes | — | — | — | `0` = every or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q23` | 23. Do you choose foods labelled "low fat" over the standard version? | enum (string) | Yes | — | — | — | `0` = Yes<br>`1` = No | required\|string\|in:0,1 | — | User Input | — |
| `q24` | 24. How often do you eat crisps or savoury snacks including dry roasted peanuts? | enum (string) | Yes | — | — | — | `0` = every or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q25` | 25. How often do you drink "shop bought" fruit juices or smoothies? | enum (string) | Yes | — | — | — | `0` = every or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q26` | 26. How often do you eat fermented foods such as natural yogurt, sauerkraut, kimchi, kombucha etc? | enum (string) | Yes | — | — | — | `0` = every or most days<br>`1` = once or twice weekly<br>`2` = once or twice monthly<br>`3` = rarely or never | required\|string\|in:0,1,2,3 | — | User Input | — |
| `q27` | 27. Is there anything else regarding your current diet that you would like us to be aware of, for example any intolerances? | text | No | — | — | 5000 chars | — | nullable\|string\|max:5000 | — | User Input | — |

## 3. Conditional Logic

| Trigger Field | Trigger Value | Affected Field(s) | Behavior |
| --- | --- | --- | --- |
| `q15` | `0` | `q16` | Show the field and make it optional. When hidden it is neither validated nor stored. |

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
| Field | Value | Choice | D | C | I |
| --- | --- | --- | --- | --- | --- |
| `q1` | 0 | 5 or more | 1 | 0 | 0 |
| `q1` | 1 | 3-4 | 2 | 1 | 0 |
| `q1` | 2 | 1-2 | 3 | 2 | 0 |
| `q1` | 3 | 0 | 4 | 4 | 0 |
| `q2` | 0 | Yes | 1 | 0 | 0 |
| `q2` | 1 | No | 4 | 0 | 4 |
| `q3` | 0 | 4 or more | 1 | 0 | 0 |
| `q3` | 1 | 2-3 | 2 | 0 | 0 |
| `q3` | 2 | 1 | 3 | 0 | 0 |
| `q3` | 3 | <1 | 4 | 0 | 0 |
| `q4` | 0 | at least 2 per day | 1 | 0 | 0 |
| `q4` | 1 | 1-2 most days | 2 | 2 | 0 |
| `q4` | 2 | 1-2 per week | 3 | 4 | 0 |
| `q4` | 3 | less than weekly | 4 | 4 | 0 |
| `q5` | 0 | everyday or most days | 1 | 0 | 0 |
| `q5` | 1 | once or twice weekly | 2 | 0 | 2 |
| `q5` | 2 | once or twice monthly | 3 | 0 | 3 |
| `q5` | 3 | rarely or never | 4 | 0 | 4 |
| `q6` | 0 | everyday or most days | 1 | 0 | 0 |
| `q6` | 1 | once or twice weekly | 2 | 0 | 2 |
| `q6` | 2 | once or twice monthly | 3 | 0 | 3 |
| `q6` | 3 | rarely or never | 4 | 0 | 4 |
| `q7` | 0 | everyday or most days | 1 | 0 | 0 |
| `q7` | 1 | once or twice weekly | 2 | 0 | 2 |
| `q7` | 2 | once or twice monthly | 3 | 0 | 3 |
| `q7` | 3 | rarely or never | 4 | 0 | 4 |
| `q8` | 0 | everyday or most days | 4 | 0 | 4 |
| `q8` | 1 | once or twice weekly | 3 | 0 | 2 |
| `q8` | 2 | once or twice monthly | 2 | 0 | 1 |
| `q8` | 3 | rarely or never | 1 | 0 | 0 |
| `q9` | 0 | everyday or most days | 1 | 0 | 0 |
| `q9` | 1 | once or twice weekly | 2 | 2 | 2 |
| `q9` | 2 | once or twice monthly | 3 | 3 | 3 |
| `q9` | 3 | rarely or never | 4 | 4 | 4 |
| `q10` | 0 | 0 | 1 | 0 | 0 |
| `q10` | 1 | 1-2 | 2 | 0 | 2 |
| `q10` | 2 | 3-4 | 3 | 0 | 4 |
| `q10` | 3 | 5 or more | 4 | 0 | 4 |
| `q11` | 0 | 0 | 1 | 2 | 1 |
| `q11` | 1 | 1-2 | 3 | 4 | 2 |
| `q11` | 2 | 3-4 | 4 | 2 | 4 |
| `q11` | 3 | 5 or more | 2 | 1 | 3 |
| `q12` | 0 | a small glass (200ml) | 1 | 0 | 0 |
| `q12` | 1 | up to 1 litre | 2 | 0 | 0 |
| `q12` | 2 | 1-2 litres | 4 | 0 | 0 |
| `q12` | 3 | more than 2 litres | 3 | 0 | 0 |
| `q13` | 0 | always | 4 | 0 | 4 |
| `q13` | 1 | often | 3 | 0 | 3 |
| `q13` | 2 | occasionally | 2 | 0 | 1 |
| `q13` | 3 | rarely or never | 1 | 0 | 0 |
| `q14` | 0 | none | 4 | 4 | 0 |
| `q14` | 1 | 1-2 | 3 | 3 | 0 |
| `q14` | 2 | 3-4 | 2 | 1 | 0 |
| `q14` | 3 | more than 4 | 1 | 0 | 0 |
| `q15` | 0 | Yes | 1 | 0 | 0 |
| `q15` | 1 | No | 4 | 0 | 0 |
| `q17` | 0 | 4 or more times or week | 3 | 0 | 3 |
| `q17` | 1 | 2-3 times or week | 4 | 0 | 4 |
| `q17` | 2 | once per week | 2 | 0 | 2 |
| `q17` | 3 | less than weekly | 1 | 0 | 0 |
| `q18` | 0 | 3 or more times per week | 4 | 0 | 4 |
| `q18` | 1 | 2-3 times or week | 3 | 0 | 3 |
| `q18` | 2 | once per week | 2 | 0 | 2 |
| `q18` | 3 | less than weekly | 1 | 0 | 1 |
| `q19` | 0 | sunflower/vegetable oil/margarine | 1 | 0 | 0 |
| `q19` | 1 | olive oil | 3 | 0 | 2 |
| `q19` | 2 | butter | 3 | 0 | 2 |
| `q19` | 3 | lard/dripping/goose fat | 4 | 0 | 2 |
| `q19` | 4 | coconut oil/ghee | 4 | 0 | 2 |
| `q19` | 5 | rapeseed oil | 2 | 0 | 1 |
| `q20` | 0 | Always | 1 | 0 | 0 |
| `q20` | 1 | Frequently | 2 | 0 | 0 |
| `q20` | 2 | Occasionally | 3 | 0 | 0 |
| `q20` | 3 | Never | 4 | 0 | 0 |
| `q21` | 0 | free range/organic/wild | 4 | 0 | 4 |
| `q21` | 1 | supermarket best quality or superior range | 3 | 0 | 4 |
| `q21` | 2 | supermarket value range or processed meats | 1 | 0 | 1 |
| `q21` | 3 | do not eat meat or fish | 2 | 0 | 3 |
| `q22` | 0 | every or most days | 1 | 1 | 1 |
| `q22` | 1 | once or twice weekly | 2 | 3 | 3 |
| `q22` | 2 | once or twice monthly | 3 | 4 | 4 |
| `q22` | 3 | rarely or never | 4 | 4 | 4 |
| `q23` | 0 | Yes | 4 | 4 | 4 |
| `q23` | 1 | No | 1 | 0 | 0 |
| `q24` | 0 | every or most days | 1 | 0 | 0 |
| `q24` | 1 | once or twice weekly | 2 | 2 | 2 |
| `q24` | 2 | once or twice monthly | 3 | 3 | 4 |
| `q24` | 3 | rarely or never | 4 | 4 | 4 |
| `q25` | 0 | every or most days | 1 | 0 | 0 |
| `q25` | 1 | once or twice weekly | 2 | 2 | 1 |
| `q25` | 2 | once or twice monthly | 3 | 3 | 2 |
| `q25` | 3 | rarely or never | 4 | 4 | 3 |
| `q26` | 0 | every or most days | 4 | 0 | 4 |
| `q26` | 1 | once or twice weekly | 3 | 0 | 3 |
| `q26` | 2 | once or twice monthly | 2 | 0 | 1 |
| `q26` | 3 | rarely or never | 1 | 0 | 0 |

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

| Field / Column | Storage Type | Notes |
| --- | --- | --- |
| `questionnaire_responses.profilee_id` | Database Field | Foreign key to `profilees`; with `type` it is unique, so a Profilee has one response per questionnaire (re-saving updates it). |
| `questionnaire_responses.type` | Database Field | Constant `diet`. |
| `questionnaire_responses.answers` (JSON) | Database Field | Persisted. One key per visible, answered question (field names in section 2). Empty answers are omitted. |
| `questionnaire_responses.scores` (JSON) | Calculated Field | Derived on every save from `answers`; never entered by the user. |
| `questionnaire_responses.completed_at` | System Generated | Set on every successful save. A questionnaire counts as complete when it is not null. |
| `created_by`, `updated_by`, `deleted_by` | System Generated | Audit columns (authenticated user id). Soft deletes via `deleted_at`. |
| Read-only context panel in later steps | Read-Only Display Field | Selected answers or scores (see section 9) are shown, not copied, in Measurement and Body Composition. |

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
```json
{
    "answers": {
        "q1": "0",
        "q2": "0",
        "q3": "0",
        "q4": "0",
        "q5": "0",
        "q6": "0",
        "q7": "0",
        "q8": "0",
        "q9": "0",
        "q10": "0",
        "q11": "0",
        "q12": "0",
        "q13": "0",
        "q14": "0",
        "q15": "0",
        "q16": "Free text",
        "q17": "0",
        "q18": "0",
        "q19": [
            "0"
        ],
        "q20": "0",
        "q21": "0",
        "q22": "0",
        "q23": "0",
        "q24": "0",
        "q25": "0",
        "q26": "0",
        "q27": "Free text"
    }
}
```
