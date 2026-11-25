<?php

namespace App\Services;

use Carbon\CarbonInterface;

/**
 * Derives every calculated Body Composition field from the user-entered inputs.
 *
 * Pure (no database access) so the same rules can be unit tested and mirrored by
 * public/js/assessment/body-composition.js for real-time display.
 */
class BodyCompositionCalculator
{
    public const CM_PER_INCH = 2.54;

    public static function cmToInch(?float $cm): ?float
    {
        return $cm === null ? null : round($cm / self::CM_PER_INCH, 1);
    }

    public static function inchToCm(?float $inch): ?float
    {
        return $inch === null ? null : round($inch * self::CM_PER_INCH, 1);
    }

    /**
     * Whole years between the date of birth and the measurement date; 0 without a DOB.
     */
    public static function age(?CarbonInterface $dob, CarbonInterface $measurementDate): int
    {
        if ($dob === null || $dob->greaterThan($measurementDate)) {
            return 0;
        }

        return (int) floor($dob->diffInYears($measurementDate));
    }

    /**
     * @param  array<string, mixed>  $in  user inputs (strings or numbers)
     * @return array<string, mixed> derived fields, null where not computable
     */
    public static function calculate(array $in, int $age): array
    {
        $weight = self::num($in['weight_kg'] ?? null);
        $height = self::num($in['height_cm'] ?? null);
        $gender = $in['gender'] ?? null;
        $bodyFat = self::num($in['body_fat_percentage'] ?? null);
        $muscle = self::num($in['muscle_mass_kg'] ?? null);
        $ecw = self::num($in['extracellular_water_kg'] ?? null);
        $submittedFat = self::num($in['fat_mass_kg'] ?? null);
        $submittedIcw = self::num($in['intracellular_water_kg'] ?? null);
        $tanitaKcal = self::num($in['tanita_bmr_kcal'] ?? null);
        $tanitaKj = self::num($in['tanita_bmr_kj'] ?? null);

        $out = [
            'age' => $age,
            'height_inch' => self::cmToInch($height),
        ];

        $heightM = $height > 0 ? $height / 100 : null;

        // BMI
        $out['bmi'] = ($weight > 0 && $heightM) ? round($weight / ($heightM ** 2), 1) : null;

        // Fat mass, fat-free mass, FFMI, Katch-McArdle BMR (all need body fat %)
        $ffm = null;
        if ($bodyFat !== null && $weight > 0) {
            $fatMass = $weight * $bodyFat / 100;          // unrounded
            $ffm = $weight - $fatMass;                    // unrounded
            $out['fat_mass_kg'] = round($fatMass, 1);
            $out['fat_free_mass_kg'] = round($ffm, 1);
            $out['ffmi'] = $heightM ? round($ffm / ($heightM ** 2), 1) : null;
            $out['bmr_katch_kcal'] = (int) round(370 + 21.6 * $ffm);
        } else {
            $out['fat_mass_kg'] = $submittedFat;          // keep a submitted value
            $out['fat_free_mass_kg'] = null;
            $out['ffmi'] = null;
            $out['bmr_katch_kcal'] = null;
        }

        // Muscle mass %
        $out['muscle_mass_percentage'] = ($muscle !== null && $weight > 0)
            ? round(($muscle / $weight) * 100, 1)
            : null;

        // Total body water (Watson) and its share of weight
        $tbw = null;
        if ($weight > 0 && $height > 0 && in_array($gender, ['Male', 'Female'], true)) {
            $tbw = $gender === 'Male'
                ? 2.447 - (0.09516 * $age) + (0.1074 * $height) + (0.3362 * $weight)
                : -2.097 + (0.1069 * $height) + (0.2466 * $weight);
        }
        $out['total_body_water_kg'] = $tbw !== null ? round($tbw, 1) : null;
        $out['total_body_water_percentage'] = ($tbw !== null && $weight > 0) ? round(($tbw / $weight) * 100, 1) : null;

        // Intracellular water, SMM and the ECW ratios
        $icw = $ecw !== null && $out['total_body_water_kg'] !== null
            ? round($out['total_body_water_kg'] - $ecw, 1)
            : $submittedIcw;
        $out['intracellular_water_kg'] = $icw;
        $out['skeletal_muscle_mass_kg'] = $icw > 0 ? round(1.34 * $icw, 1) : null;
        $out['ecw_icw_ratio'] = ($icw > 0 && $ecw !== null) ? round($ecw / $icw, 2) : null;
        $out['ecw_tbw_ratio'] = ($ecw !== null && $out['total_body_water_kg'] > 0)
            ? round($ecw / $out['total_body_water_kg'], 3)
            : null;

        // BMR, Mifflin-St Jeor
        if ($weight > 0 && $height > 0 && in_array($gender, ['Male', 'Female'], true)) {
            $base = 10 * $weight + 6.25 * $height - 5 * $age;
            $out['bmr_kcal'] = (int) round($base + ($gender === 'Male' ? 5 : -161));
        } else {
            $out['bmr_kcal'] = null;
        }

        // Device BMR in kJ, only when not supplied
        $out['tanita_bmr_kj'] = $tanitaKj !== null
            ? (int) $tanitaKj
            : ($tanitaKcal !== null ? (int) round($tanitaKcal * 4.184) : null);

        return $out;
    }

    private static function num(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
