# Essential+ Report sliders: open threshold questions

Companion to `documentation/.slider-bar-reference.md` (the source of truth). The report's scales are implemented in
`app/Support/Reports/ReferenceRanges.php`; this note lists what the reference does not define yet, so each can be
completed later. Each scale in that file names the reference section it comes from.

## Values shown without a slider (no range in the reference)

| Report section | Value | Notes |
|---|---|---|
| 2 Body Composition | Bone mass (kg) | The reference prints the value only. Needs a range (usually by gender and weight band). |
| 2 Body Composition | Height, total weight | Inputs, no classification expected. |
| 3 Body Distribution | Skeletal muscle mass, fat-free mass, hips | Value only in the reference. |
| 5 Water | Total body water (L), ECW, ICW | Value only in the reference. |
| 5 Water | ECW : ICW ratio, ECW : TBW ratio | Value only in the reference. Earlier report builds drew a slider from literature values; those were removed. |
| 8 Metabolic Age | BMRs, metabolic age | Value only; the age difference is shown as text. |

## Choices made where the reference has two versions or no wording

| Topic | Decision | Reference |
|---|---|---|
| Waist | PDF version (Male 94 / 102 cm, Female 80 / 88 cm). The web form uses 80 / 88 cm for everyone. | Section 9, issue 1 |
| Diastolic | Server classification (Optimal up to 90 mmHg), as the PDF and the BP alert use it. | Section 9, issue 2 |
| Body fat scale window | PDF version: underfat - 5 to overfat + 8. | Section 9, issue 5 |
| Diet | Four classifications (Very Poor, Poor, Borderline, Good) drawn in three colours; Poor and Borderline are both yellow. Scales 0-100 / 0-100 / 0-50 as the PDF. | Sections 7.2, 9 issue 12 |
| Diabetes UK score | Moderate and High Risk are both red, as the PDF. "White European" is taken as White - British, White - Irish and Any other White background. | Section 7.1 |
| Lifestyle Activity Score | Implemented as described; the reference marks the formula as inferred and to be confirmed. Band wording uses the report legend (Attention / Borderline / Optimal). | Section 7.3, 9 issue 11 |
| Fat mass / muscle mass (kg) | The reference prints a "Desirable range" only. The report draws the body fat % and muscle mass % scales multiplied by the weight, so they match those two sliders. A clinician-entered range replaces it (green inside, yellow outside, because no red limit is defined for a custom range). | Section 8.1 |
| BMI labels | Four bands as the reference (Underweight, Normal Weight, Overweight, Obese). The request example also listed "Severely Obese", which has no threshold in the reference. | Section 6 |

## Not yet aligned elsewhere in the application

- The Measurement blood pressure alert (`MeasurementCalculator::BP_LIMITS`) still uses its own limits, not section 5.1 of the reference.
- The public `/demo` page draws its own sliders with additional colours (orange, dark red, blue).
