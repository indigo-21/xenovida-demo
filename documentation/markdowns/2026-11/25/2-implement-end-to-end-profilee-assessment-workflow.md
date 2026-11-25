# Profilees Module Refactor & Assessment Workflow Implementation

## Objective

Refactor the existing **Patients Module** into a **Profilees Module** and implement a structured assessment workflow that supports Profile Management, Questionnaires, Body Composition Analysis, and Anthropometric Assessments.

This refactor must be applied consistently across the entire application, including backend services, database structures, routes, views, and business logic.

---

# 1. Module Refactor: Patients → Profilees

Rename all Patient-related components to Profilee-related components.

## Backend Components

Update and rename all related:

- Models
- Controllers
- Services
- Form Requests
- Policies
- API Resources
- Repositories
- Factories
- Seeders
- Events
- Jobs
- Commands

## Frontend Components

Update and rename all related:

- Routes
- Blade Views
- View Directories
- Components
- Navigation Menus
- Breadcrumbs
- Page Titles
- Buttons
- Labels
- Validation Messages

## Database Components

Review and update:

- Tables (where applicable)
- Foreign Keys
- Model Relationships
- Migration References
- Database Constraints

Ensure all routes, relationships, queries, permissions, and references continue to function after the refactor.

---

# 2. Profilee Assessment Workflow

The Profilee journey must follow the workflow below:

```text
1. Create Profilee
2. Complete Questionnaires
3. Complete Body Composition Assessment
4. Complete Anthropometrics Assessment
5. Generate Results & Reports
```

The workflow should be guided and structured to minimize duplicate data entry while maintaining data consistency.

---

# 3. Profilee Information

Migrate the current forms from:

```php
/resources/views/pages/patient/form.blade.php
/resources/views/pages/patient/show.blade.php
```

into the new Profilees module.

## Profilee Information Fields

The Profilee Information record will serve as the single source of truth and contain only:

- First Name
- Last Name
- Email Address
- Date of Birth
- Gender
- Postcode
- Mobile Number

---

# 4. Profilee Detail Page

Display Profilee information using a tab-based interface.

## Tab 1: Profilee Information

### Purpose

- View Profilee information.
- Edit Profilee information.

### Fields

- First Name
- Last Name
- Email Address
- Date of Birth
- Gender
- Postcode
- Mobile Number

---

# 5. Tab 2: Questionnaires

Implement a Questionnaire module containing the following sections.

## 5.1 Initial Questionnaire

### Category A: Why Are You Interested in a Health Check?

Implement all supplied checkbox options:
- I want to find out about myself
- To improve my health
- My health risks and cardiovascular age
- To improve my sleep
- How well I am ageing
- Whether my hormones are in balance
- My metabolic age
- The amount of fat and muscle I have
- My visceral fat score
- My energy utilisation
- Why I struggle with weight gain
- What impact my lifestyle is having on my health
- What impact my diet is having on my health
- Coping strategies; how to manage stress

```text
Other
```

with an associated textarea.

### Category B: Do You Suffer From Any of the Following?

Implement all supplied checkbox options:
- Chronic health conditions
- Fatigue, low energy levels or alertness
- Ongoing problems with your weight
- Suffering with stress and anxiety
- Chronic pain
- General feeling of being run down, not as healthy as you would like
- Poor skin condition
- Poor appetite control, feeling hungry most of the time
- Poor sleep
- Food intolerance or issues with your diet

```text
Other
```

with an associated textarea.

---

## 5.2 General Health Lifestyle Questionnaire (GHLQ)

Implement all provided questions and sections.

### Section A: Personal Details

Fields include:

- Gender at Birth
- Do you consider that you are post menopause?
    - Yes | No
- What is your ethnic group?
    - Any other
    - Any other Asian background
    - Any other Black background
    - Any other Mixed background
    - Any other White background
    - Asian or Asian British - Bangladeshi
    - Asian or Asian British - Indian
    - Asian or Asian British - Pakistani
    - Black or Black British - African
    - Black or Black British - Caribbean
    - Chinese
    - Hispanic
    - Mixed - White &amp; Asian
    - Mixed - White &amp; Black African
    - Mixed - White &amp; Black Carribean
    - White - British
    - White - Irish
- Are you registered with a GP(General Practitioner)?
    - Yes | No

### Auto-Population Rules

When data already exists in the Profilee record:

| Questionnaire Field | Source |
|----------|----------|
| Gender at Birth | Profilee Gender |

Users may override questionnaire-specific values where applicable.

---

### Section B: Medical History

Implement all supplied Medical History questions.

Note: This section asks questions about your medical history and that of your immediate family (children, brothers, sisters, parents and grandparents). Please tick the appropriate box to answer Yes or No to each question and give addition information about treatments you are having.

Information:  If 'Yes', please give additional information about yourself (not your family) and indicate whether you are currently receiving treatment for the condition.

#### Questions
- Raised Sugar (Diabetes / abnormal blood or urine test) — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Raised Sugar — Parent/Brother/Sister/Child with Diabetes
    - Radio Buttons:
        - Yes 
        - No
        - Don't Know
- Low Sugar (Hypoglycaemia) — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Raised Blood Pressure — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Raised Blood Pressure — Family Member
    - Radio Buttons:
        - Yes 
        - No
        - Don't Know
- Raised Lipids (High cholesterol / triglycerides) — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Raised Lipids — Family Member
    - Radio Buttons:
        - Yes 
        - No
        - Don't Know
- Heart Attack, Angina, Stroke or TIA — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Heart Attack or Angina Before Age 60 — Father
    - Radio Buttons:
        - Yes 
        - No
        - Don't Know
- Heart Attack or Angina Before Age 60 — Mother
    - Radio Buttons:
        - Yes 
        - No
        - Don't Know
- Atrial Fibrillation — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Glandular Disorders — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Glandular Disorders — Family Member
    - Radio Buttons:
        - Yes 
        - No
        - Don't Know
- Psychological Problems — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Chronic Kidney Disease — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Rheumatoid Arthritis — You
    - Radio Buttons:
        - Yes 
            - If Yes:
                TextArea are:
                    - Medication
                    - Lifestyle Change
                    - Psychological Interventions
        - No
        - Don't Know
- Do you suffer from any other long-term medical condition, even if not currently treated?
    Radio Button:
        - Yes
        - No

---

### Section C: General Health & Lifestyle

Implement all supplied questions and response options.

#### Questions
- 9.Do you smoke? 
    Options Are:
        - Yes | No (Never Smoked) | No (Stop Smoking)
- 9.aCigarettes per day
    Input field that accepts Number
- 10.Do you vape?
    Options Are:
        - Yes | No
- 11.Do you drink alcohol?
    Options Are:
        - Yes | No
- 12.General Health Over the Past Month
    Options Are:
        - Very Good | Fairly Good | Fairly Poor | Poor
        - When its Fairly Poor and Poor Selected it needs to display the TextArea 
            - Placeholder: Please give a reason why it is Poor or Fairly Poor
- 13.Sleep Quality Over the Past Month
    Options Are:
        - Very Good | Fairly Good | Fairly Poor | Poor
        - When its Fairly Poor and Poor Selected it needs to display the TextArea 
            - Placeholder: Please give a reason why it is Poor or Fairly Poor
- 13.aContributing Factor
    Options are:
        - Shift Worker
        - International Travel
        - Baby / Young Children
        - Frequent Toilet Visits
        - Stress
        - Overactive Mind
- 14.Frequently suffer stress at work?
    Radio Button:
        - Yes | No
- 15.Frequently suffer stress outside work / at home?
    Radio Button:
        - Yes | No
- 16.Often feel isolated or lonely?
    Radio Button:
        - Yes | No
- 17.If going through menopause, experiencing issues?
    Radio Button:
        - Yes | No | N/a
- 18.Are you taking any regular oral or injectable treatments?
    Radio Button:
        - Yes | No
- 19.Are you taking any dietary supplements?
    Radio Button:
        - Yes | No
- 20.Please rank in order of importance (1 high, 3 low) from the list below, the 3 most important things you would like to achieve:
    - To find out about myself
    - Improve specific health issues
        - Please Specify
    - Achieve and maintain body weight change
        - How many KG would you like to lose/gain?
    - Increase my energy levels
    - Improve my diet
    - Improve my fitness
    - Improve my stress management
    - Improve my general health
    - Age healthily
    - Improve my appearance
    - Improve my life balance
    - Improve my sleep
    - Improve my confidence
    - Help with issues associated with the menopause

### Dynamic Behaviors

#### General Health / Sleep Quality

When a user selects:

```text
Fairly Poor
Poor
```

display:

```text
Reason for Poor/Fairly Poor Health or Sleep
```

textarea.

#### Improve Specific Health Issues

Display:

```text
Please Specify
```

textarea.

#### Body Weight Change Goal

Display:

```text
How Many KG Would You Like to Lose/Gain?
```

input field.

---

## 5.3 Diet Questionnaire

Implement all 27 questions exactly as documented.

#### Questions
| # | Question | Type | Choices (Diet / Carbohydrate / Inflamation) |
|---|---|---|---|
| 1 | How many teaspoons of sugar do you add to your food and drink daily? | radio | 5 or more (1/0/0); 3-4 (2/1/0); 1-2 (3/2/0); 0 (4/4/0) |
| 2 | Do you use artificial sweeteners in your food or drink? | radio | Yes (1/0/0); No (4/0/4) |
| 3 | How many cups of caffeinated teas/coffees do you drink daily? | radio | 4 or more (1/0/0); 2-3 (2/0/0); 1 (3/0/0); <1 (4/0/0) |
| 4 | Estimate your alcohol consumption. How often do you drink the equivalent of one glass (175ml) of wine, 1 pint (600ml) of beer, or one measure of spirits? | radio | at least 2 per day (1/0/0); 1-2 most days (2/2/0); 1-2 per week (3/4/0); less than weekly (4/4/0) |
| 5 | How often do you eat fried foods? | radio | everyday or most days (1/0/0); once or twice weekly (2/0/2); once or twice monthly (3/0/3); rarely or never (4/0/4) |
| 6 | How often do you eat processed "fast food" (e.g. ready meals or takeaways)? | radio | everyday or most days (1/0/0); once or twice weekly (2/0/2); once or twice monthly (3/0/3); rarely or never (4/0/4) |
| 7 | How often do you eat processed meats (such as sausages, ham or smoked salmon), or meat alternatives (e.g. Quorn)? | radio | everyday or most days (1/0/0); once or twice weekly (2/0/2); once or twice monthly (3/0/3); rarely or never (4/0/4) |
| 8 | How often do you eat meals that are homemade from scratch (e.g. sauces made rather than bought)? | radio | everyday or most days (4/0/4); once or twice weekly (3/0/2); once or twice monthly (2/0/1); rarely or never (1/0/0) |
| 9 | How often do you eat milk chocolate (< 70%), pastries, cakes, biscuits or sweets? | radio | everyday or most days (1/0/0); once or twice weekly (2/2/2); once or twice monthly (3/3/3); rarely or never (4/4/4) |
| 10 | How many portions of vegetables (including vegetable juices, beans, lentils, pulses, sweet potatoes but NOT potatoes) do you typically eat daily (portion = 80g, i.e. 1 medium carrot or equivalent)? | radio | 0 (1/0/0); 1-2 (2/0/2); 3-4 (3/0/4); 5 or more (4/0/4) |
| 11 | How many portions of fresh fruit (excluding bananas and fruit juices) do you typically eat daily (portion = 80g, i.e. 1 medium apple or equivalent)? | radio | 0 (1/2/1); 1-2 (3/4/2); 3-4 (4/2/4); 5 or more (2/1/3) |
| 12 | How much fluid do you drink each day (include water and herbal teas, but not caffeinated drinks, fruit juices, sodas or sports drinks)? | radio | a small glass (200ml) (1/0/0); up to 1 litre (2/0/0); 1-2 litres (4/0/0); more than 2 litres (3/0/0) |
| 13 | How often do you choose whole grain foods rather than white rice/pasta, foods made with white flour or white bread? | radio | always (4/0/4); often (3/0/3); occasionally (2/0/1); rarely or never (1/0/0) |
| 14 | How many slices of bread do you eat per day, on average? | radio | none (4/4/0); 1-2 (3/3/0); 3-4 (2/1/0); more than 4 (1/0/0) |
| 15 | Are there some foods you feel addicted to or that you crave? | radio | Yes (1/0/0); No (4/0/0) |
| 16 | If your answer to question 15 is yes, then which foods do you crave? | textarea | Free text, not scored |
| 17 | How often do you eat oily fish (e.g. salmon, sardines, mackerel)? Don't include tinned tuna. | radio | 4 or more times or week (3/0/3); 2-3 times or week (4/0/4); once per week (2/0/2); less than weekly (1/0/0) |
| 18 | How often do you eat nuts or seeds (e.g. pumpkin, sunflower, flax, sesame)? | radio | 3 or more times per week (4/0/4); 2-3 times or week (3/0/3); once per week (2/0/2); less than weekly (1/0/1) |
| 19 | Which oils do you typically use for cooking (frying, baking)? Please select TWO options that best apply to you. | checkbox | sunflower/vegetable oil/margarine (1/0/0); olive oil (3/0/2); butter (3/0/2); lard/dripping/goose fat (4/0/2); coconut oil/ghee (4/0/2); rapeseed oil (2/0/1) |
| 20 | If you repeatedly diet to try to lose weight, how often do you try out different diets, or go back to a diet after a break (YoYo dieting)? | radio | Always (1/0/0); Frequently (2/0/0); Occasionally (3/0/0); Never (4/0/0) |
| 21 | What quality of meat and fish do you usually most often eat? | radio | free range/organic/wild (4/0/4); supermarket best quality or superior range (3/0/4); supermarket value range or processed meats (1/0/1); do not eat meat or fish (2/0/3) |
| 22 | How often do you drink sports drinks or carbonated drinks such as colas (diet or original)? | radio | every or most days (1/1/1); once or twice weekly (2/3/3); once or twice monthly (3/4/4); rarely or never (4/4/4) |
| 23 | Do you choose foods labelled "low fat" over the standard version? | radio | Yes (4/4/4); No (1/0/0) |
| 24 | How often do you eat crisps or savoury snacks including dry roasted peanuts? | radio | every or most days (1/0/0); once or twice weekly (2/2/2); once or twice monthly (3/3/4); rarely or never (4/4/4) |
| 25 | How often do you drink "shop bought" fruit juices or smoothies? | radio | every or most days (1/0/0); once or twice weekly (2/2/1); once or twice monthly (3/3/2); rarely or never (4/4/3) |
| 26 | How often do you eat fermented foods such as natural yogurt, sauerkraut, kimchi, kombucha etc? | radio | every or most days (4/0/4); once or twice weekly (3/0/3); once or twice monthly (2/0/1); rarely or never (1/0/0) |
| 27 | Is there anything else regarding your current diet that you would like us to be aware of, for example any intolerances? | textarea | Free text, not scored |

### Scoring Rules

Calculate:

- Diet Score
- Carbohydrate Score
- Inflammation Score

### Formula

```text
Diet Score = Average(Diet Values)

Carbohydrate Score = Average(Carbohydrate Values)

Inflammation Score = Average(Inflammation Values)
```

### Total Score

```text
Total Score =
Diet Score +
Carbohydrate Score +
Inflammation Score
```

### Additional Rules

- Question 19 supports multiple selections.
- Do not enforce the two-choice limit.
- Questions 16 and 27 are stored only and excluded from scoring.

---

## 5.4 General Practice Physical Activity Questionnaire (GPPAQ)

Implement all provided questions and classifications.

#### Questions
Choice positions (0, 1, 2, ...) are the `sort_order` values the classification uses.

| # | Question | Type | Choices (position) |
|---|---|---|---|
| 1 | What is your current job or occupation? | textbox | Free text, not scored |
| 2 | Please describe the type and amount of physical activity involved in your work: | radio | 0: I am not in employment (e.g. retired, unemployed, student); 1: I spend most of my time at work sitting (e.g. office, driving); 2: I spend most of my time at work standing or walking but not carrying/lifting (e.g. shop assistant, teaching); 3: My work involves definite physical effort including handling heavy objects and use of tools (e.g. plumber, electrician); 4: My work involves vigorous physical activity including handling very heavy objects (e.g. builder, labourer) |
| 3 | During the last week, how many hours did you spend on each of the following activities? Walking: | radio | Hours scale (see below) |
| 4 | During the last week, how many hours did you spend cycling? | radio | Hours scale |
| 5 | During the last week, how many hours did you spend on swimming/keep fit/gym? | radio | Hours scale |
| 6 | During the last week, how many hours did you spend on housework/childcare? | radio | Hours scale |
| 7 | During the last week, how many hours did you spend gardening/DIY? | radio | Hours scale |
| 8 | How would you describe your usual walking pace? | radio | 0: Slow pace (i.e. less than 3 mph); 1: Steady average pace; 2: Brisk pace; 3: Fast pace (i.e. over 4 mph) |
| 9 | How active would you say you are compared to other people your age? | radio | 0: Much less active; 1: Less active; 2: About the same; 3: More active; 4: Much more active |
| 10 | Are there any physical activities you would like to do more of, or barriers preventing you from being more active? | textarea | Free text, not scored |

**Hours scale** (Q3 to Q7):
| Position | Choice |
|---|---|
| 0 | None |
| 1 | Some but less than 1 hour |
| 2 | 1 hour but less than 3 hours |
| 3 | 3 hours or more |

### Output

The questionnaire should calculate:

```text
Physical Activity Index (PAI)
```

| Work activity (Q2) | Exercise band 0 (none) | Band 1 (under 1 h) | Band 2 (1 to under 3 h) | Band 3 (3 h or more) |
|---|---|---|---|---|
| 0 Not in employment | Inactive | Moderately Inactive | Moderately Active | Active |
| 1 Sitting | Inactive | Moderately Inactive | Moderately Active | Active |
| 2 Standing or walking | Inactive | Moderately Inactive | Moderately Active | Active |
| 3 Definite physical effort | Moderately Active | Active | Active | Active |
| 4 Vigorous physical activity | Active | Active | Active | Active |

### Supported Results

- Inactive
- Moderately Inactive
- Moderately Active
- Active


Generate the result using the supplied Work Activity × Exercise Band classification matrix.

---

# 6. Tab 3: Body Composition

Implement all provided Body Composition fields, dependencies, and calculations exactly as documented.

## Fields
### Basic information

| Field | Description | Type | Unit | Status | Formula | Dependencies |
|---|---|---|---|---|---|---|
| `age` | Age at measurement | unsigned tinyint | years | Needs To auto-populate since there is a data from Profilee Information (Date Of Birth) | `diffInYears(profilee.dob, measurement_date)`. 0 when the patient has no DOB. | Patient DOB, `current day` |
| `gender` | Gender | enum Male or Female | | Input (required) | Needs To auto-populate since there is a data from Profilee Information (Date Of Birth) | |
| `height_cm` | Height | decimal(5,1) | cm | Input (required, 20 to 250) | | |
| `height_inch` | Height | decimal(5,1) | inch | Input (required, 20 to 250) | | |
| `weight_kg` | Weight | decimal(5,1) | kg | Input (required, 20 to 350) | | |
| `body_type` | Device body type setting | enum Normal or Athletic | | Input (required) | | |

The Height CM and Inches are need to be Auto Compute vice Versa

### Body fat, lean mass, BMI

| Field | Description | Type | Unit | Status | Formula | Dependencies |
|---|---|---|---|---|---|---|
| `body_fat_percentage` | Body fat | decimal(4,1) | % | Input (3 to 75) | | |
| `fat_mass_kg` | Fat mass | decimal(5,1) | kg | Auto when body fat % is present. Otherwise the submitted value is kept (file or API). | `round(weight × body_fat% / 100, 1)` | `weight_kg`, `body_fat_percentage` |
| `bmi` | Body mass index | decimal(4,1) | kg/m² | Auto (manual entry). Taken from the BMI column on Tanita import. | `round(weight / (height_cm / 100)², 1)` | `weight_kg`, `height_cm` |
| `fat_free_mass_kg` (FFM) | Weight minus fat mass | decimal(5,1) | kg | Auto when body fat % is present, otherwise cleared. Taken from FFMAMT on Tanita import. | `round(weight − fat_mass, 1)` using the unrounded fat mass | `weight_kg`, `body_fat_percentage` |
| `lean_body_mass_kg` | Lean body mass | decimal(5,1) | kg | Input (15 to 150). Never derived. | | |
| `muscle_mass_kg` | Muscle mass | decimal(5,1) | kg | Input (10 to 100) | | |
| `muscle_mass_percentage` | Muscle mass as share of weight | decimal(4,1) | % | Auto (empty when muscle mass is missing) | `round((muscle_mass_kg / weight) × 100, 1)` | `muscle_mass_kg`, `weight_kg` |
| `ffmi` | Fat-free mass index | decimal(4,1) | kg/m² | Auto, requires body fat %. On import: from FFMAMT and height. | `round(FFM / (height_cm / 100)², 1)` | `fat_free_mass_kg`, `height_cm` |
| `skeletal_muscle_mass_kg` (SMM) | Skeletal muscle mass | decimal(5,1) | kg | Auto, requires ICW above 0 | `round(1.34 × ICW, 1)` | `intracellular_water_kg` |
| `visceral_fat_score` | Visceral fat rating | unsigned tinyint | score | Input (1 to 59) | | |
| `bone_mass_kg` | Bone mass | decimal(3,1) | kg | Input (0.5 to 5) | | |

### Water and cellular integrity

| Field | Description | Type | Unit | Status | Formula | Dependencies |
|---|---|---|---|---|---|---|
| `total_body_water_kg` (TBW) | Total body water | decimal(5,1) | L (stored in kg column) | Auto on manual entry (Watson). Taken from WTRAMT on import. | Male: `2.447 − (0.09516 × age) + (0.1074 × height_cm) + (0.3362 × weight)`. Female: `−2.097 + (0.1069 × height_cm) + (0.2466 × weight)`. Rounded to 1 decimal. | `age`, `height_cm`, `weight_kg`, `gender` |
| `total_body_water_percentage` | TBW share of weight | decimal(4,1) | % | Auto on manual entry. From WTRPER on import. | `round((TBW / weight) × 100, 1)` using unrounded TBW | TBW, `weight_kg` |
| `extracellular_water_kg` (ECW) | Extracellular water | decimal(5,1) | L | Input (5 to 30) | | |
| `intracellular_water_kg` (ICW) | Intracellular water | decimal(5,1) | L | Auto when ECW is present. When ECW is empty, the submitted value is kept. | `round(TBW − ECW, 1)` | TBW, ECW |
| `ecw_icw_ratio` | ECW to ICW ratio | decimal(4,2) | ratio | Auto, needs ICW above 0 | `round(ECW / ICW, 2)` | ECW, ICW |
| `ecw_tbw_ratio` | ECW to TBW ratio | decimal(5,3) | ratio | Auto | `round(ECW / TBW, 3)` | ECW, TBW |
| `extracellular_water_percent` | ECW percent from device | decimal(4,1) | % | Tanita import only | | |
| `phase_angle` | Bioimpedance phase angle | decimal(4,1) | degrees | Input (1 to 15) | | |

### Energy and metabolism

| Field | Description | Type | Unit | Status | Formula | Dependencies |
|---|---|---|---|---|---|---|
| `bmr_kcal` | BMR, Mifflin-St Jeor | unsigned smallint | kcal | Auto on manual entry | Male: `round(10 × weight + 6.25 × height_cm − 5 × age + 5)`. Female: same with `− 161` instead of `+ 5`. | `weight_kg`, `height_cm`, `age`, `gender` |
| `bmr_katch_kcal` | BMR, Katch-McArdle | unsigned smallint | kcal | Auto, requires body fat % | `round(370 + 21.6 × FFM)` | FFM |
| `tanita_bmr_kcal` | Device BMR | unsigned smallint | kcal | Input | | |
| `tanita_bmr_kj` | Device BMR | unsigned smallint | kJ | Input. If empty and kcal is present, auto. | `round(tanita_bmr_kcal × 4.184)` | `tanita_bmr_kcal` |
| `basal_metabolic_rate` | Device BMR (analyser field) | unsigned smallint | kcal | Input | | |
| `basal_metabolic_rate_joules`, `basal_metabolic_rate_score` | Device BMR in joules and device score | smallint, tinyint | | Tanita import only | | |
| `metabolic_age` | Device metabolic age | unsigned tinyint | years | Input (form 12 to 90, API 1 to 120) | | |
| Metabolic age difference | Not stored. Model attribute. | int | years | Auto (read time) | `age − metabolic_age`. Positive is shown as "N yrs younger", negative as "N yrs older", zero as "same as actual". | `age`, `metabolic_age` |

### Segmental analysis (`body_composition_segmentals`)
| Field | Description | Type | Status |
|---|---|---|---|
| `physique_rating` | Physique rating code | unsigned tinyint | Input. See section 2.2 for the 1 to 9 versus 11 to 69 mismatch. |
| `muscle_mass_score`, `standard_weight`, `obesity_score`, `standard_fat`, `standard_muscle`, `arm_balance`, `leg_balance` | Device scores and standard values | tinyint or decimal | Tanita import only. No reference ranges in the app. |

Five segments: left arm, right arm, trunk, left leg, right leg.

| Field per segment | Type | Unit | Status |
|---|---|---|---|
| `<segment>_muscle_score` | numeric | score | Input |
| `<segment>_muscle_mass_kg` | numeric | kg | Input |
| `<segment>_fat_score` | numeric | score | Input |
| `<segment>_fat_mass_kg` | numeric | kg | Input |
| `<segment>_fat_percent`, `_fat_amount`, `_free_fat_score` | numeric | %, kg, score | Tanita import (stored, not shown in the entry form) |

The display table shows Muscle Score, Muscle Mass (kg), Fat Score and Fat Mass (kg, read from `fat_amount`). No reference ranges apply.
---

## Auto-Populated Fields

The following values must automatically populate from the Profilee Information record:

| Field | Source |
|---------|---------|
| Age | Profilee Date of Birth |
| Gender | Profilee Gender |

### Age Calculation

```php
Carbon::parse($profilee->date_of_birth)->age
```

These fields should never require duplicate manual entry.

---

## Height Synchronization

Maintain bidirectional conversion between:

```text
Height (CM)
Height (Inches)
```

Updating either field must immediately update the other.

---

## Calculated Metrics

Implement all documented formulas, including:

- BMI
- Fat Mass
- Fat-Free Mass (FFM)
- FFMI
- Muscle Mass %
- Skeletal Muscle Mass
- Total Body Water (TBW)
- ECW/ICW Ratio
- ECW/TBW Ratio
- BMR (Mifflin-St Jeor)
- BMR (Katch-McArdle)
- Metabolic Age Difference

All calculations must follow the supplied specifications.

---

## Segmental Analysis

Implement support for:

- Left Arm
- Right Arm
- Trunk
- Left Leg
- Right Leg

Each segment should support:

- Muscle Score
- Muscle Mass
- Fat Score
- Fat Mass

Display a summarized segmental analysis table for review and reporting.

---

# 7. Tab 4: Anthropometrics

Implement all Anthropometric fields, calculations, and validations as documented.

## Fields
Input means the user supplies it. Auto means the system computes it. "Server" means calculated in PHP on save. "Form" means calculated in browser JavaScript for display.

| Field | Description | Type | Unit | Status | Formula | Dependencies |
|---|---|---|---|---|---|---|
| `measurement_date` | Date of the measurement | date | | Input (required) | | |
| `electrical_implant` | Patient has an electrical implant | boolean | | Input | | |
| `exercised_this_morning` | Patient exercised before the measurement | boolean | | Input | | |
| `height_cm` | Height | decimal(6,2) | cm | Input. Pre-filled from the latest Body Composition `height_cm` when empty. | | Body Composition height (suggestion only) |
| `height_ft_in` | Height as feet and inches | string | ft'in" | Input, kept in sync with `height_cm` in the form | cm to ft/in: `total_in = cm / 2.54`, `ft = floor(total_in / 12)`, `in = round(total_in mod 12)`, 12 in rolls over to the next foot. ft/in to cm: `((ft × 12) + in) × 2.54`, rounded to 1 decimal. Accepts `5'9`, `5'9"` and `5ft 9in`; feet 0 to 8, inches below 12. | `height_cm` |
| `waist_circumference` | Waist measurement | decimal(6,2) | cm | Input | | |
| `hip_circumference` | Hip measurement | decimal(6,2) | cm | Input | | |
| `waist_to_hip_ratio` | Waist-to-hip ratio | decimal(5,3) | ratio | Auto (server and form) | `round(waist / hip, 3)`. Empty unless both values are greater than 0. | `waist_circumference`, `hip_circumference` |
| `type_of_exercise` | Free-text exercise description | text | | Input | | |
| `body_analyser_comments` | Free-text comments | text | | Input | | |
| `systolic_bp` | Systolic blood pressure | integer | mmHg | Input | | |
| `diastolic_bp` | Diastolic blood pressure | integer | mmHg | Input | | |
| `heart_rate` | Resting heart rate | integer | bpm | Input | | |
| `mean_arterial_pressure` | Mean arterial pressure (MAP) | decimal(6,2) | mmHg | Auto (server and form) | `round(DBP + ((SBP − DBP) / 3), 2)`. Empty unless both are non-zero. | `systolic_bp`, `diastolic_bp` |
| `blood_pressure_comments` | Free-text comments | text | | Input | | |
| `bp_alert_triggered` | Reading outside the recommended range | boolean | | Auto (server) | See section 1.3 | `systolic_bp`, `diastolic_bp`, MAP, `heart_rate`, patient gender |
| `patient_advised` | Patient was advised to see a GP | boolean | | Input | | |
| `hba1c_mmol` | HbA1c | decimal(6,2) | mmol/mol | Input | | |
| `hba1c_percent` | HbA1c | decimal(5,2) | % | Form fills it from `hba1c_mmol`. The field stays editable. The server stores whatever is submitted. | `(0.09148 × mmol) + 2.152`, shown to 2 decimals. Clearing the mmol/mol value clears this field. | `hba1c_mmol` |
| `cholesterol` | Total cholesterol | decimal(6,2) | mmol/L | Input | | |
| `hdl` | HDL cholesterol | decimal(6,2) | mmol/L | Input | | |
| `chol_hdl_ratio` | Total cholesterol to HDL ratio | decimal(5,2) | ratio | Auto (server and form). A manually supplied value is kept only when cholesterol or HDL is missing (API path). | `round(cholesterol / hdl, 2)`, only when both are present and HDL is above 0 | `cholesterol`, `hdl` |
| `triglycerides` | Triglycerides | decimal(6,2) | mmol/L | Input | | |
| `ldl` | LDL cholesterol | decimal(6,2) | mmol/L | Input | | |
| `ldl_hdl_ratio` | LDL to HDL ratio | decimal(5,2) | ratio | Auto (server and form). A manual value is kept only when LDL or HDL is missing (API path). | `round(ldl / hdl, 2)`, only when both are present and HDL is above 0 | `ldl`, `hdl` |
| `cardiac_risk_assessment` | Free-text assessment | text | | Input | | |
| `clinical_measures_taken_by` | Name of the person who took the measures | string | | Input | | |

---

## Auto-Populated Data

### From Profilee Information

- Age
- Gender

### From Latest Body Composition Assessment

- Height
- Weight

These values should automatically populate whenever available.

---

## Automatic Calculations

Implement automatic calculation of:

### Waist-to-Hip Ratio

```php
waist_circumference / hip_circumference
```

### Mean Arterial Pressure (MAP)

```php
DBP + ((SBP - DBP) / 3)
```

### HbA1c Percentage

```php
(0.09148 * hba1c_mmol) + 2.152
```

### Cholesterol / HDL Ratio

```php
cholesterol / hdl
```

### LDL / HDL Ratio

```php
ldl / hdl
```

All calculations should be available both:

- Client-side (real-time display)
- Server-side (data integrity)

---

# 8. Duplicate Data Elimination

A major goal of this refactor is to eliminate duplicate data entry throughout the platform.

## Data Reuse Strategy

When information already exists in the system:

- Auto-populate related forms.
- Reuse values for calculations.
- Display read-only values where appropriate.
- Prevent unnecessary duplicate entry.

### Primary Sources

| Data | Source |
|--------|--------|
| Date of Birth | Profilee Information |
| Age | Calculated from DOB |
| Gender | Profilee Information |
| Height | Latest Body Composition |
| Weight | Latest Body Composition |

---

# 9. Workflow Validation Rules

## Step 1: Questionnaires

The Profilee must complete:

- Initial Questionnaire
- GHLQ
- Diet Questionnaire
- GPPAQ

before advancing.

### Validation

All required questionnaire sections must be completed before proceeding to Body Composition.

---

## Step 2: Body Composition

Complete the Body Composition assessment.

### Auto-Filled Data

Populate data from:

- Profilee Information
- Questionnaire Responses

Examples:

- Age
- Gender
- Relevant lifestyle or health indicators

---

## Step 3: Anthropometrics

Complete the Anthropometric assessment.

### Auto-Filled Data

Populate data from:

- Profilee Information
- Questionnaire Responses
- Latest Body Composition Measurement

---

# Expected Result

After implementation:

1. The Patients Module is fully renamed to Profilees.
2. All backend, frontend, routes, services, database relationships, and views are updated consistently.
3. Profilee Information becomes the single source of truth for personal information.
4. Duplicate fields and duplicate data entry are eliminated wherever possible.
5. Questionnaires support dynamic fields, conditional logic, scoring, and classifications.
6. Body Composition automatically reuses Profilee and Questionnaire data.
7. Anthropometrics automatically reuses Profilee and Body Composition data.
8. Users follow a structured assessment workflow:
   - Profilee Information
   - Questionnaires
   - Body Composition
   - Anthropometrics
   - Results & Reports
9. Data integrity and consistency are maintained across all modules.
10. The implementation follows existing Laravel, Blade, Database, Service Layer, and project architecture standards.
11. Existing functionality must remain operational while remaining aligned with the new Profilee-centric workflow.
12. Must follow the current system Design Theme