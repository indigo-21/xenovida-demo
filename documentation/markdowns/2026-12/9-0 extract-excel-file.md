# Import Body Composition Data from CSV/Excel Template

## Objective

I have updated:

```php
/resources/views/pages/profilee/tabs/body-composition.blade.php
```

specifically around:

```text
Line 50-59
```

where the **Import File** button is located.

Please implement a CSV/Excel import feature that allows clinicians to upload a completed Tanita MC-780 export file and automatically populate the Body Composition form fields.

The purpose of this feature is to eliminate the need for clinicians to manually enter Body Composition values one field at a time.

---

# Import Requirements

## Supported File Types

Allow import of:

```text
.csv
.xlsx
.xls
```

---

## Reference Format

Use the following file as the source of truth for the import structure:

```text
/documentation/reference-documents/Tanita MC-780.csv
```

The import process should map the uploaded file columns directly to the corresponding Body Composition fields.

---

# Import Scope

The import process should:

1. Read and validate the uploaded file.
2. Extract data from the supported columns.
3. Populate the Body Composition form fields.
4. Immediately trigger all Body Composition calculations and derived values.
5. Display the populated values in the form for review.
6. Allow the clinician to make manual adjustments before saving.

---

# Important Constraint

This feature should **NOT automatically save data to the database**.

## Expected Flow

```text
Upload File
→ Extract Values
→ Map Fields
→ Populate Form
→ Calculate Derived Fields
→ User Reviews Data
→ User Clicks Save
```

At the import stage, the data should only populate the form.

Database persistence should continue to occur only through the existing Save process.

---

# Excluded Fields

The following values already originate from the Measurement module and should be ignored during import:

| Field |
|---------|
| Gender |
| Age |
| Height |
| Weight |

These values should continue to be sourced from:

```text
Profilee Information
Measurement
```

and should not be overwritten by imported data.

---

# Column Mapping

The imported file should support the following mappings:

| Import Column | Description |
|------------|-------------|
| MDATE | Measurement Date |
| MTIME | Measurement Time |
| Body | Body Type (0 = Standard, 1 = Athletic) |
| FATPER | Body Fat (%) |
| FATAMT | Fat Mass (kg) |
| FFMAMT | Fat-Free Mass (FFM) (kg) |
| MSLAMT | Muscle Mass (kg) |
| BONE | Bone Mass (kg) |
| WTRAMT | Total Body Water (TBW) |
| WTRPER | TBW Share of Weight (%) |
| ICW | Intracellular Water (ICW) |
| ECW | Extracellular Water (ECW) |
| BMI | Body Mass Index |
| VFR | Visceral Fat Rating |
| BMRAMT | BMR (Analyser) (kcal) |
| BMRAMTJ | Device BMR (kJ) |
| BMRSCORE | Device BMR (kcal) |
| MAGE | Metabolic Age |
| RLGFATSCORE | Right Leg Fat Score |
| RLGFATAMT | Right Leg Fat Mass (kg) |
| RLGMSLAMT | Right Leg Muscle Mass (kg) |
| RLGMSLSCORE | Right Leg Muscle Score |
| LLGFATSCORE | Left Leg Fat Score |
| LLGFATAMT | Left Leg Fat Mass (kg) |
| LLGMSLAMT | Left Leg Muscle Mass (kg) |
| LLGMSLSCORE | Left Leg Muscle Score |
| RAMFATSCORE | Right Arm Fat Score |
| RAMFATAMT | Right Arm Fat Mass (kg) |
| RAMMSLAMT | Right Arm Muscle Mass (kg) |
| RAMMSLSCORE | Right Arm Muscle Score |
| LAMFATSCORE | Left Arm Fat Score |
| LAMFATAMT | Left Arm Fat Mass (kg) |
| LAMMSLAMT | Left Arm Muscle Mass (kg) |
| LAMMSLSCORE | Left Arm Muscle Score |
| MBDFATSCORE | Trunk Fat Score |
| MBDFATAMT | Trunk Fat Mass (kg) |
| MBDMSLAMT | Trunk Muscle Mass (kg) |
| MBDMSLSCORE | Trunk Muscle Score |

---

# Auto-Computed Fields

After importing the values, ensure all Body Composition calculations are triggered automatically.

## Examples

Recalculate and populate:

- Muscle Mass Percentage
- Fat-Free Mass Index (FFMI)
- Skeletal Muscle Mass
- Total Body Water Percentage
- ECW/ICW Ratio
- ECW/TBW Ratio
- BMR Calculations
- Metabolic Age Difference
- Any other derived Body Composition fields

### Requirement

The imported values should behave exactly the same as if a clinician manually entered them into the form.

Any dependent:

- Slider Bars
- Health Status Indicators
- Reference Range Calculations
- Summary Metrics

must refresh automatically after import.

---

# Segmental Analysis Population

The following areas must also be populated automatically from the imported file:

### Right Leg

- Fat Score
- Fat Mass
- Muscle Score
- Muscle Mass

### Left Leg

- Fat Score
- Fat Mass
- Muscle Score
- Muscle Mass

### Right Arm

- Fat Score
- Fat Mass
- Muscle Score
- Muscle Mass

### Left Arm

- Fat Score
- Fat Mass
- Muscle Score
- Muscle Mass

### Trunk

- Fat Score
- Fat Mass
- Muscle Score
- Muscle Mass

The Segmental Analysis table should update immediately after import.

---

# Validation Requirements

Before processing the file:

### Verify

- File type is supported.
- Required columns exist.
- File structure matches the Tanita MC-780 format.

### Error Handling

If required columns are missing:

```text
Unable to import file.

The uploaded file does not match the expected Tanita MC-780 format.

Missing Columns:
- FATPER
- MSLAMT
- WTRAMT
```

Display clear validation messages to the user.

---

# Frontend Requirements

Under:

```php
/resources/views/pages/profilee/tabs/body-composition.blade.php
```

implement:

### Import File Button

```text
Import File
```

### Import Workflow

```text
Select File
→ Upload
→ Extract Values
→ Populate Form
→ Execute Calculations
→ Review Results
```

Provide immediate visual feedback when the import completes successfully.

---

# Backend Requirements

Please review and update all affected components, including:

### Controllers

- Import processing
- Column mapping
- Validation

### Services

- Tanita file parser
- Field mapping service
- Body Composition population service

### Requests

- File validation
- Format validation

### Views

- Upload modal/form
- Success and error messages

---

# Expected Result

After implementation:

1. Clinicians can upload a Tanita MC-780 CSV or Excel file.
2. The system extracts supported values and maps them to the Body Composition form.
3. Age, Gender, Height, and Weight are not overwritten by imported data.
4. Imported values populate the form without immediately saving to the database.
5. All Body Composition calculations execute automatically after import.
6. Slider Bars, Status Indicators, and Segmental Analysis update immediately.
7. Users can review and modify imported data before saving.
8. Invalid files are rejected with clear validation messages.
9. The implementation follows the existing Laravel architecture, Body Composition workflow, and Profilee assessment design.