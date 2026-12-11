# Essential+ Report UI Refinements: Slider Bars, Labels, Colors, and Clinician Notes

## Objective

Refine the Essential+ Report Builder UI to ensure consistency across all report sections, improve readability of health indicators, and standardize how clinicians provide commentary and recommendations.

All slider bars, thresholds, labels, colors, and classifications must follow the reference definitions documented in:

```text
/documentation/.slider-bar-reference.md
```

Please review the document thoroughly and use it as the single source of truth for all slider-based visualisations within the report.

---

# 1. Slider Bar Labels

## Current Issue

Several slider bars display only the indicator position but do not clearly show the threshold labels or classification breakpoints.

## Required Change

Every slider bar must display its corresponding reference labels directly beneath the slider.

### Example: Body Mass Index (BMI)

Display the threshold markers below the slider:

```text
15     18.5     25     27     35+
```

Example classification:

```text
Underweight | Healthy | Overweight | Obese | Severely Obese
```

### Requirement

Each slider must display:

- Minimum threshold
- Intermediate thresholds
- Maximum threshold
- Classification labels where applicable

This should apply consistently throughout the report.

---

# 2. Slider Bar Colors

## Standardize Color Scheme

All slider bars throughout the application should use only the following three colors:

### Green

Represents:

```text
Normal
Healthy
Optimal
Within Range
```

### Yellow

Represents:

```text
Borderline
Moderate Risk
Slightly Elevated
Requires Monitoring
```

### Red

Represents:

```text
High Risk
Poor
Abnormal
Outside Recommended Range
```

---

## Important

Remove any other slider colors currently being used, including:

- Blue
- Orange
- Purple
- Grey risk zones
- Custom color variations

Only:

```text
Green
Yellow
Red
```

should be used for all report indicators.

---

# 3. Consolidate "YOUR DATA" Sections

## Current Issue

Some report sections separate clinician notes into multiple fields such as:

- Interpretation
- Clinical Observations
- Recommendations

This creates unnecessary complexity and data duplication.

---

## Required Change

Each report section should contain only a single clinician comment area:

### Field

```text
YOUR DATA
```

### Type

```text
Textarea
```

### Purpose

This single field should allow clinicians to enter:

- Interpretation
- Clinical Observations
- Recommendations
- Advice
- Follow-up Notes
- Areas of Concern

within one consolidated narrative.

---

## Example

```text
YOUR DATA

The profilee demonstrates a healthy body fat percentage and hydration status. Continued focus on resistance training and improving sleep quality is recommended. Follow-up assessment suggested in 12 weeks.
```

---

# 4. Update Slider Bar Coverage

Please review:

```text
/documentation/.slider-bar-reference.md
```

and ensure every metric defined in that document has a corresponding slider bar implementation in the Essential+ Report.

---

## Missing Slider Bars

I noticed several fields currently do not display slider bars despite being defined in the reference document.

### Body Composition

Add slider bars for:

#### Fat Mass (kg)

Display:

- Value
- Slider
- Threshold Labels
- Status Classification

---

#### Muscle Mass (kg)

Display:

- Value
- Slider
- Threshold Labels
- Status Classification

---

#### Bone Mass (kg)

If defined in the reference document, include:

- Slider
- Threshold Labels
- Classification

---

### Water Distribution & Cellular Integrity

Validate that all applicable fields defined in the slider reference include:

- Slider Visualization
- Labels
- Status Indicators

---

### Cardiovascular Section

Validate that all applicable indicators include:

- Slider
- Labels
- Status Indicators

Examples:

- Blood Pressure
- Heart Rate
- Mean Arterial Pressure
- Cholesterol Ratios

---

### Diabetes Risk

Validate all Diabetes-related risk indicators include:

- Slider
- Threshold Labels
- Risk Classification

---

# 5. Diet Questionnaire Visual Indicators

## Current Issue

The Diet Questionnaire results display scores only and do not visually indicate performance.

## Required Change

Implement slider bars for:

### Diet Score

Display:

- Score
- Slider
- Classification
- Threshold Labels

---

### Inflammatory Diet Score

Display:

- Score
- Slider
- Classification
- Threshold Labels

---

### Carbohydrate Diet Score

Display:

- Score
- Slider
- Classification
- Threshold Labels

---

## Reference Source

Thresholds, ranges, and classifications must be derived from:

```text
/documentation/.slider-bar-reference.md
```

where available.

If a score classification definition is missing, implement the slider structure now and document any missing threshold requirements for future completion.

---

# Implementation Rules

## Consistency

Every slider component across the application should use a common reusable component.

### Standard Structure

```text
Metric Name

Value

[ Slider ]

Threshold Labels

Classification / Status
```

### Example

```text
BMI :23.8 [Green Slider Position] - Status: Healthy
          15     18.5     25     27     35+

```

---

## Accessibility

All slider visualizations must:

- Be readable on desktop and mobile.
- Display labels clearly.
- Display current value clearly.
- Use consistent spacing and alignment.
- Maintain visual consistency across all report sections.

---

# Expected Result

After implementation:

1. Every slider bar displays threshold labels beneath the slider.
2. Slider bars use only:
   - Green
   - Yellow
   - Red
3. Every report section contains a single consolidated **YOUR DATA** textarea.
4. All slider-based metrics defined in `/documentation/.slider-bar-reference.md` are implemented.
5. Fat Mass and Muscle Mass include slider bars and health classifications.
6. Diet Questionnaire scores include slider visualizations and classifications.
7. All report sections present indicators consistently using a shared slider component.
8. The Essential+ Report becomes significantly easier for clinicians and profilees to interpret.
9. The implementation follows the existing UI standards, report architecture, and slider reference definitions.