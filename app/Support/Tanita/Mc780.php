<?php

namespace App\Support\Tanita;

/**
 * Column layout of the Tanita MC-780 export (documentation/reference-documents/Tanita MC-780.csv)
 * and how each column maps to a Body Composition form field. Change here when the device format changes.
 */
class Mc780
{
    public const MACHINE = 'MC-780';

    /** Segment prefix in the file => segment name used by the application. */
    public const SEGMENT_PREFIXES = [
        'RLG' => 'right_leg',
        'LLG' => 'left_leg',
        'RAM' => 'right_arm',
        'LAM' => 'left_arm',
        'MBD' => 'trunk',
    ];

    /** Segment column suffix => application field suffix. */
    public const SEGMENT_SUFFIXES = [
        'FATSCORE' => 'fat_score',
        'FATAMT' => 'fat_mass_kg',
        'MSLAMT' => 'muscle_mass_kg',
        'MSLSCORE' => 'muscle_score',
    ];

    /** Single-value columns that fill a form input: column => [field, type]. */
    public const FIELDS = [
        'BODY' => ['body_type', 'body'],
        'FATPER' => ['body_fat_percentage', 'float'],
        'MSLAMT' => ['muscle_mass_kg', 'float'],
        'BONE' => ['bone_mass_kg', 'float'],
        'ECW' => ['extracellular_water_kg', 'float'],
        'VFR' => ['visceral_fat_score', 'int'],
        'BMRAMT' => ['basal_metabolic_rate', 'int'],
        'BMRAMTJ' => ['tanita_bmr_kj', 'int'],
        'BMRSCORE' => ['tanita_bmr_kcal', 'int'],
        'MAGE' => ['metabolic_age', 'int'],
    ];

    /**
     * Values the device calculates itself. The form recalculates them with the application's formulas,
     * so these are only reported for comparison and are never written to the form: column => [field, label, decimals].
     */
    public const DEVICE_DERIVED = [
        'FATAMT' => ['fat_mass_kg', 'Fat mass (kg)', 1],
        'FFMAMT' => ['fat_free_mass_kg', 'Fat-free mass (kg)', 1],
        'WTRAMT' => ['total_body_water_kg', 'Total body water (L)', 1],
        'WTRPER' => ['total_body_water_percentage', 'TBW share of weight (%)', 1],
        'ICW' => ['intracellular_water_kg', 'Intracellular water (L)', 1],
        'BMI' => ['bmi', 'BMI (kg/m²)', 1],
    ];

    /** Columns that come from Profilee Information / Measurement and must never overwrite the form. */
    public const EXCLUDED = ['GENDER', 'AGE', 'HEIGHT', 'WEIGHT KG', 'PT KG'];

    /** Accepted ranges, identical to the save validation, so a bad value is flagged at import. field => [min, max, label]. */
    public const RANGES = [
        'body_fat_percentage' => [3, 75, 'Body fat'],
        'muscle_mass_kg' => [10, 100, 'Muscle mass'],
        'bone_mass_kg' => [0.5, 5, 'Bone mass'],
        'extracellular_water_kg' => [5, 30, 'Extracellular water'],
        'visceral_fat_score' => [1, 59, 'Visceral fat score'],
        'basal_metabolic_rate' => [0, 65535, 'Device BMR (analyser)'],
        'tanita_bmr_kj' => [0, 65535, 'Device BMR (kJ)'],
        'tanita_bmr_kcal' => [0, 65535, 'Device BMR (kcal)'],
        'metabolic_age' => [12, 90, 'Metabolic age'],
    ];

    /** Segment score columns are -4..4, mass columns 0..100. */
    public const SEGMENT_RANGES = [
        'fat_score' => [-4, 4],
        'muscle_score' => [-4, 4],
        'fat_mass_kg' => [0, 100],
        'muscle_mass_kg' => [0, 100],
    ];

    /** A kcal value below this is a device score (BMRSCORE is 1-9 in the reference export), not energy. */
    public const MIN_PLAUSIBLE_KCAL = 500;

    /**
     * Every column the import expects, in the order of the specification.
     *
     * @return list<string>
     */
    public static function requiredColumns(): array
    {
        $columns = ['MDATE', 'MTIME', 'BODY', 'FATPER', 'FATAMT', 'FFMAMT', 'MSLAMT', 'BONE', 'WTRAMT', 'WTRPER', 'ICW', 'ECW', 'BMI', 'VFR', 'BMRAMT', 'BMRAMTJ', 'BMRSCORE', 'MAGE'];

        foreach (self::SEGMENT_PREFIXES as $prefix => $segment) {
            foreach (array_keys(self::SEGMENT_SUFFIXES) as $suffix) {
                $columns[] = $prefix.$suffix;
            }
        }

        return $columns;
    }

    /** @return array<string, string> file column => form field, for every segmental column */
    public static function segmentColumns(): array
    {
        $map = [];
        foreach (self::SEGMENT_PREFIXES as $prefix => $segment) {
            foreach (self::SEGMENT_SUFFIXES as $suffix => $field) {
                $map[$prefix.$suffix] = "{$segment}_{$field}";
            }
        }

        return $map;
    }
}
