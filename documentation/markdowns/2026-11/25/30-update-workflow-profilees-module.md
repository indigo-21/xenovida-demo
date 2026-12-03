# Profilees Module Workflow Update: Rename Anthropometrics to Measurement and Reorder Assessment Process

## Objective

Update the Profilees Assessment Workflow to improve data flow, reduce duplicate data entry, and ensure measurements are captured before performing Body Composition analysis.

---

# 1. Rename Anthropometrics Module to Measurement

Rename the existing **Anthropometrics** module and all related components to **Measurement**.

## Components to Update

### Backend

- Models
- Controllers
- Services
- Requests
- Policies
- Resources
- Repositories

### Frontend

- Blade Views
- View Folders
- Navigation Items
- Breadcrumbs
- Page Titles
- Buttons
- Labels
- Validation Messages

### Database

- Table Names (if applicable)
- Foreign Keys
- Relationship Methods
- Migration References

### Routes

Update all route names, route groups, permissions, and references from:

```text
anthropometrics
```

to:

```text
measurement
```

Ensure all existing functionality continues to work after the refactor.

---

# 2. Update Assessment Workflow Sequence

Reorder the Profilee assessment process to follow the workflow below:

```text
1. Profilee Information
2. Questionnaires
3. Measurement
4. Body Composition
5. Results & Reports
```

### Previous Workflow

```text
Questionnaires
→ Body Composition
→ Anthropometrics
```

### New Workflow

```text
Questionnaires
→ Measurement
→ Body Composition
```

The workflow should guide users through data collection in the correct order and ensure required information is available before Body Composition calculations are performed.

---

# 3. Measurement as the Source of Physical Metrics

The Measurement module should become the primary source of collected physical measurements.

### Key Fields

Examples include:

- Height
- Weight
- Waist Circumference
- Hip Circumference
- Blood Pressure
- Heart Rate
- Cholesterol Metrics
- HbA1c
- Other clinical measurements

These values should be captured and stored before a Body Composition assessment is created.

---

# 4. Body Composition Auto-Population

Once a Measurement record exists, Body Composition should automatically retrieve and pre-fill applicable values from the latest Measurement record.

## Auto-Populated Fields

| Body Composition Field | Source |
|----------|----------|
| Age | Profilee Information |
| Gender | Profilee Information |
| Height (CM) | Latest Measurement |
| Height (Inches) | Derived from Latest Measurement |
| Weight (KG) | Latest Measurement |

### Requirements

- Users should not need to enter Height or Weight twice.
- The latest Measurement record should be used by default.
- Auto-populated values should remain editable if business rules allow manual adjustment.
- Any dependent Body Composition calculations should immediately use the auto-filled values.

---

# 5. Data Reuse and Duplication Prevention

Review the entire workflow and eliminate duplicated data entry wherever possible.

## Profilee Information Provides

- Date of Birth
- Age (calculated)
- Gender
- Contact Information

## Questionnaires Provide

- Lifestyle Information
- Medical History
- Health Goals
- Activity Data

## Measurement Provides

- Height
- Weight
- Clinical Measurements
- Blood Pressure Readings
- Laboratory Values

## Body Composition Uses

- Profilee Information
- Questionnaire Responses
- Latest Measurement Data

The Body Composition module should primarily focus on body composition analysis and calculations rather than re-collecting information that already exists elsewhere in the system.

---

# Expected Result

After implementation:

1. All references to **Anthropometrics** are renamed to **Measurement**.
2. The assessment workflow becomes:

   ```text
   Profilee Information
   → Questionnaires
   → Measurement
   → Body Composition
   → Results & Reports
   ```

3. Measurement becomes the primary source of physical and clinical measurement data.
4. Body Composition automatically retrieves Height and Weight from the latest Measurement record.
5. Age and Gender continue to be automatically populated from Profilee Information.
6. Duplicate user input is minimized across all assessment modules.
7. Existing calculations, validations, and business logic remain functional after the workflow changes.
8. All changes follow the existing Laravel architecture, coding standards, relationships, services, and UI conventions.