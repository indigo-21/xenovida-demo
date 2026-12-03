# Generate Structured Payload Documentation from Existing Requirements

I have created a collection of Markdown files under:

```text
/documentation/payloads/*
```

Please review all files within this application and extract the complete field requirements, business rules, validations, dependencies, calculations, and data structures related to the following modules:

## Modules to Review

### Questionnaires

- Initial Questionnaire
- General Health & Lifestyle Questionnaire (GHLQ)
- Diet Questionnaire
- Physical Activity Questionnaire (GPPAQ)

### Assessments

- Measurement
- Body Composition

---

# Objective

Create a dedicated documentation file for each module that serves as the **Source of Truth** for future development, API integration, database implementation, validation rules, UI generation, and reporting.

The extracted documentation should be detailed, structured, and implementation-ready.

---

# Required Output Files

Generate the following files under:

```text
/documentation/payloads/
```

### Questionnaires

```text
1 initial-questionnaire.md
2 general-health-lifestyle-questionnaire.md
3 diet-questionnaire.md
4 physical-activity-questionnaire.md
```

### Assessments

```text
5 measurement.md
6 body-composition.md
```

---

# Documentation Structure

Each generated Markdown file should follow a consistent structure.

## 1. Module Overview

Provide a brief description including:

- Purpose of the module
- When it is used in the workflow
- Dependencies on other modules
- Expected outputs/results

### Example

```markdown
## Overview

The Initial Questionnaire captures the Profilee's primary health interests, concerns, motivations, and known health issues before proceeding to Measurements and Body Composition assessments.

This questionnaire is completed immediately after Profilee creation and serves as the foundation for subsequent assessments.
```

---

## 2. Field Definitions

Create a field definition table for all extracted fields.

### Required Columns

| Column | Description |
|----------|-------------|
| Field Name | System field name |
| Label | User-facing label |
| Data Type | string, integer, decimal, boolean, enum, date, text, array, etc. |
| Required | Yes / No |
| Default Value | If applicable |
| Minimum Value | If applicable |
| Maximum Value | If applicable |
| Accepted Values | For enums, radios, checkboxes |
| Validation Rules | Laravel validation rules or equivalent |
| Conditional Logic | Dynamic show/hide behavior |
| Data Source | User Input, Auto-Generated, Profilee Information, Measurement, Questionnaire, etc. |
| Notes | Additional implementation notes |

---

## 3. Conditional Logic

Document all dynamic behaviors.

### Examples

- Show additional text areas when "Yes" is selected.
- Display explanation fields when "Poor" or "Fairly Poor" options are chosen.
- Reveal dependent questions based on previous answers.
- Auto-populate fields from Profilee Information.

For each condition include:

```markdown
Trigger Field
Trigger Value
Affected Field(s)
Behavior
```

---

## 4. Auto-Populated Fields

Document all fields populated automatically from another source.

### Example

| Field | Source |
|---------|---------|
| age | Profilee Date of Birth |
| gender | Profilee Information |
| height_cm | Latest Measurement |
| weight_kg | Latest Measurement |

Include formulas and dependencies where applicable.

---

## 5. Validation Rules

Document all validation requirements.

Examples:

- Required fields
- Numeric ranges
- String length limits
- Enum restrictions
- Date validations
- Multi-select restrictions (if any)

---

## 6. Calculations & Business Logic

Where applicable, document:

### Formula

```text
Formula Name
Calculation
Inputs
Dependencies
Output
```

### Examples

#### Diet Questionnaire

- Diet Score
- Carbohydrate Score
- Inflammation Score
- Total Score

#### GPPAQ

- Physical Activity Index (PAI)

#### Measurement

- Waist-to-Hip Ratio
- Mean Arterial Pressure
- HbA1c Percentage
- Cholesterol Ratios

#### Body Composition

- BMI
- Fat Mass
- Fat-Free Mass
- FFMI
- TBW
- BMR
- Metabolic Age Difference
- All derived fields

---

## 7. Storage Requirements

For each field, identify:

### Storage Type

```text
Database Field
Calculated Field
Temporary UI Field
Read-Only Display Field
```

### Notes

Indicate whether the field is:

- Persisted
- Derived
- Imported
- System Generated
- Display Only

---

## 8. Result Interpretation

For modules that generate results, document:

### Input Fields

### Calculation Method

### Expected Output

### Interpretation Rules

Examples:

- Diet Questionnaire Scoring
- GPPAQ Activity Classification
- Body Composition Calculations
- Measurement Risk Indicators

---

# Extraction Requirements

While reviewing the files, identify and document:

- All available fields
- Hidden dependencies
- Relationships between modules
- Auto-populated values
- Repeated fields
- Validation requirements
- Calculation formulas
- Required/Optional fields
- Derived fields
- Result interpretation rules

Where duplicate information exists across modules, clearly indicate the primary source of truth and recommend reuse instead of duplicate storage or entry.

---

# Expected Result

After completion:

1. Each module has its own dedicated Markdown documentation file.
2. All fields are fully documented with data types, validations, dependencies, and business rules.
3. Auto-populated fields are clearly identified.
4. All calculations and scoring methodologies are documented.
5. Conditional and dynamic UI behaviors are documented.
6. Data ownership and source-of-truth rules are clearly defined.
7. The resulting documents can be used directly for:
   - Database design
   - API payload design
   - Form generation
   - Validation implementation
   - Frontend development
   - Reporting and analytics
   - Future system maintenance