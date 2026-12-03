<?php

namespace App\Support\EssentialReport;

/**
 * Exact choice texts accepted by the Essential+ Report API (documentation/api/essential-report.md, section 4).
 * Lists are in the same order as the application's questionnaire options, so a stored option position
 * maps straight to the provider's text. Change here when the provider changes a wording.
 */
class Choices
{
    public const HOURS = ['None', 'Some but less than 1 hour', '1 hour but less than 3 hours', '3 hours or more'];

    private const FREQUENCY = ['everyday or most days', 'once or twice weekly', 'once or twice monthly', 'rarely or never'];

    private const FREQUENCY_SHORT = ['every or most days', 'once or twice weekly', 'once or twice monthly', 'rarely or never'];

    private const PORTIONS = ['0', '1-2', '3-4', '5 or more'];

    private const YES_NO = ['Yes', 'No'];

    /** Diet question number => choices by option position. Questions 16 and 27 are free text. */
    public const DIET = [
        1 => ['5 or more', '3-4', '1-2', '0'],
        2 => self::YES_NO,
        3 => ['4 or more', '2-3', '1', '<1'],
        4 => ['at least 2 per day', '1-2 most days', '1-2 per week', 'less than weekly'],
        5 => self::FREQUENCY,
        6 => self::FREQUENCY,
        7 => self::FREQUENCY,
        8 => self::FREQUENCY,
        9 => self::FREQUENCY,
        10 => self::PORTIONS,
        11 => self::PORTIONS,
        12 => ['a small glass (200ml)', 'up to 1litre', '1-2litres', 'more than 2litres'],
        13 => ['always', 'often', 'occasionally', 'rarely or never'],
        14 => ['none', '1-2', '3-4', 'more than 4'],
        15 => self::YES_NO,
        17 => ['4 or more times or week', '2-3 times or week', 'once per week', 'less than weekly'],
        18 => ['3 or more times per week', '2-3 times or week', 'once per week', 'less than weekly'],
        19 => ['sunflower/vegetable oil/margarine', 'olive oil', 'butter', 'lard/dripping/goose fat', 'coconut oil/ghee', 'rapeseed oil'],
        20 => ['Always', 'Frequently', 'Occasionally', 'Never'],
        21 => ['free range/organic/wild', 'supermarket best quality or superior range', 'supermarket value range or processed meats', 'do not eat meat or fish'],
        22 => self::FREQUENCY_SHORT,
        23 => self::YES_NO,
        24 => self::FREQUENCY_SHORT,
        25 => self::FREQUENCY_SHORT,
        26 => self::FREQUENCY_SHORT,
    ];

    public const DIET_TEXT = [16, 27];

    public const DIET_MULTI = [19];

    /** GPPAQ question number => choices by option position. Questions 1 and 10 are free text. */
    public const GPPAQ = [
        2 => [
            'I am not in employment (e.g. retired, unemployed, student)',
            'I spend most of my time at work sitting (e.g. office, driving)',
            'I spend most of my time at work standing or walking but not carrying/lifting (e.g. shop assistant, teaching)',
            'My work involves definite physical effort including handling heavy objects and use of tools (e.g. plumber, electrician)',
            'My work involves vigorous physical activity including handling very heavy objects (e.g. builder, labourer)',
        ],
        3 => self::HOURS,
        4 => self::HOURS,
        5 => self::HOURS,
        6 => self::HOURS,
        7 => self::HOURS,
        8 => ['Slow pace (i.e. less than 3 mph)', 'Steady average pace', 'Brisk pace', 'Fast pace (i.e. over 4 mph)'],
        9 => ['Much less active', 'Less active', 'About the same', 'More active', 'Much more active'],
    ];

    /** Application GPPAQ field => API question number. */
    public const GPPAQ_FIELDS = [
        'occupation' => 1, 'work_activity' => 2, 'walking_hours' => 3, 'cycling_hours' => 4, 'gym_hours' => 5,
        'housework_hours' => 6, 'gardening_hours' => 7, 'walking_pace' => 8, 'relative_activity' => 9, 'barriers' => 10,
    ];

    /** Initial questionnaire: application option value => API text (null = no API equivalent). */
    public const INITIAL_INTEREST = [
        'find_out_about_myself' => 'I want to find out about myself',
        'improve_health' => 'To improve my health',
        'cardiovascular_age' => 'My health risks and cardiovascular age',
        'improve_sleep' => 'To improve my sleep',
        'ageing' => 'How well I am ageing',
        'hormones' => 'Whether my hormones are in balance',
        'metabolic_age' => 'My metabolic age',
        'fat_and_muscle' => 'The amount of fat and muscle I have',
        'visceral_fat' => 'My visceral fat score',
        'energy_utilisation' => 'My energy utilisation',
        'weight_gain' => 'Why I struggle with weight gain',
        'lifestyle_impact' => 'What impact my lifestyle is having on my health',
        'diet_impact' => 'What impact my diet is having on my health',
        'stress_coping' => 'Coping strategies and stress management',
        'other' => null,
    ];

    public const INITIAL_SUFFER = [
        'chronic_conditions' => 'Chronic health conditions',
        'fatigue' => 'Fatigue, low energy levels, or lack of alertness',
        'weight_problems' => 'Weight management issues',
        'stress_anxiety' => 'Stress and anxiety',
        'chronic_pain' => 'Chronic pain',
        'run_down' => 'General feeling of poor health',
        'poor_skin' => 'Poor skin condition',
        'poor_appetite_control' => 'Poor appetite control',
        'poor_sleep' => 'Poor sleep quality',
        'food_intolerance' => 'Food intolerance or dietary concerns',
        'other' => null,
    ];

    public const ETHNIC_GROUPS = [
        'Any other', 'Any other Asian background', 'Any other Black background', 'Any other Mixed background',
        'Any other White background', 'Asian or Asian British - Bangladeshi', 'Asian or Asian British - Indian',
        'Asian or Asian British - Pakistani', 'Black or Black British - African', 'Black or Black British - Caribbean',
        'Chinese', 'Hispanic', 'Mixed - White & Asian', 'Mixed - White & Black African',
        'Mixed - White & Black Caribbean', 'White - British', 'White - Irish',
    ];

    /** The application stores this option with the spelling used in the source questionnaire. */
    public const ETHNIC_GROUP_SPELLING = ['Mixed - White & Black Carribean' => 'Mixed - White & Black Caribbean'];

    public const SMOKE_STATUS = ['yes' => 'Yes', 'never' => 'No (Never Smoked)', 'stopped' => 'No (Stopped Smoking)'];

    public const HEALTH_SCALE = ['very_good' => 'Very Good', 'fairly_good' => 'Fairly Good', 'fairly_poor' => 'Fairly Poor', 'poor' => 'Poor'];

    public const SLEEP_FACTORS = [
        'shift_worker' => 'Shift Worker',
        'international_travel' => 'International Travel',
        'young_children' => 'Baby / Young Children',
        'toilet_visits' => 'Frequent Toilet Visits',
        'stress' => 'Stress',
        'overactive_mind' => 'Overactive Mind',
    ];

    public const MENOPAUSE_ISSUES = ['yes' => 'Yes', 'no' => 'No', 'na' => 'N/A'];

    /** Application medical-history question => API row key. */
    public const MEDICAL_HISTORY = [
        'mh_diabetes_you' => 'raised_sugar_you',
        'mh_diabetes_family' => 'raised_sugar_family',
        'mh_hypoglycaemia_you' => 'low_sugar_you',
        'mh_bp_you' => 'raised_bp_you',
        'mh_bp_family' => 'raised_bp_family',
        'mh_lipids_you' => 'raised_lipids_you',
        'mh_lipids_family' => 'raised_lipids_family',
        'mh_cardiac_you' => 'cvd_you',
        'mh_cardiac_father' => 'cvd_father',
        'mh_cardiac_mother' => 'cvd_mother',
        'mh_af_you' => 'atrial_fib_you',
        'mh_glandular_you' => 'glandular_you',
        'mh_glandular_family' => 'glandular_family',
        'mh_psychological_you' => 'psychological_you',
        'mh_kidney_you' => 'kidney_you',
        'mh_rheumatoid_you' => 'rheumatoid_you',
    ];

    /** Rows that drive Diabetes Risk: "dont_know" is not accepted for these. */
    public const MEDICAL_HISTORY_YES_NO_ONLY = ['raised_sugar_family', 'raised_bp_you'];

    public const SEGMENTS = ['left_arm', 'right_arm', 'trunk', 'left_leg', 'right_leg'];
}
