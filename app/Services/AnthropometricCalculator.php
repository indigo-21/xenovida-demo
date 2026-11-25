<?php

namespace App\Services;

/**
 * Derives the calculated Anthropometric fields. Mirrored in
 * public/js/assessment/anthropometrics.js for real-time display.
 */
class AnthropometricCalculator
{
    /**
     * Recommended resting ranges used to raise bp_alert_triggered.
     * The source specification references these thresholds without listing them,
     * so they are centralised here and use common clinical reference values.
     */
    public const BP_LIMITS = [
        'systolic' => ['min' => 90, 'max' => 140],
        'diastolic' => ['min' => 60, 'max' => 90],
        'map' => ['min' => 70, 'max' => 100],
        'heart_rate' => [
            'Male' => ['min' => 50, 'max' => 100],
            'Female' => ['min' => 55, 'max' => 100],
            'default' => ['min' => 50, 'max' => 100],
        ],
    ];

    public static function waistToHip(?float $waist, ?float $hip): ?float
    {
        return ($waist > 0 && $hip > 0) ? round($waist / $hip, 3) : null;
    }

    public static function meanArterialPressure(?float $sbp, ?float $dbp): ?float
    {
        return ($sbp && $dbp) ? round($dbp + (($sbp - $dbp) / 3), 2) : null;
    }

    public static function hba1cPercent(?float $mmol): ?float
    {
        return $mmol === null ? null : round((0.09148 * $mmol) + 2.152, 2);
    }

    public static function ratio(?float $numerator, ?float $denominator): ?float
    {
        return ($numerator !== null && $denominator > 0) ? round($numerator / $denominator, 2) : null;
    }

    /**
     * Whether any recorded reading falls outside the recommended range.
     */
    public static function bpAlert(?float $sbp, ?float $dbp, ?float $map, ?float $heartRate, ?string $gender): bool
    {
        $outside = fn (?float $value, array $limit) => $value !== null && ($value < $limit['min'] || $value > $limit['max']);

        $hr = self::BP_LIMITS['heart_rate'][$gender] ?? self::BP_LIMITS['heart_rate']['default'];

        return $outside($sbp, self::BP_LIMITS['systolic'])
            || $outside($dbp, self::BP_LIMITS['diastolic'])
            || $outside($map, self::BP_LIMITS['map'])
            || $outside($heartRate, $hr);
    }

    /**
     * 172.7 cm => 5'8" (12 in rolls over to the next foot).
     */
    public static function cmToFtIn(?float $cm): ?string
    {
        if ($cm === null || $cm <= 0) {
            return null;
        }

        $totalInches = $cm / BodyCompositionCalculator::CM_PER_INCH;
        $feet = (int) floor($totalInches / 12);
        $inches = (int) round(fmod($totalInches, 12));

        if ($inches === 12) {
            $feet++;
            $inches = 0;
        }

        return "{$feet}'{$inches}\"";
    }

    /**
     * Accepts 5'9, 5'9" and 5ft 9in. Feet 0-8, inches below 12. Returns cm to 1 decimal.
     */
    public static function ftInToCm(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (! preg_match('/^\s*(\d{1,2})\s*(?:\'|ft|feet)\s*(?:(\d{1,2})\s*(?:"|in|inches)?)?\s*$/i', $value, $m)) {
            return null;
        }

        $feet = (int) $m[1];
        $inches = (int) ($m[2] ?? 0);

        if ($feet > 8 || $inches >= 12) {
            return null;
        }

        return round((($feet * 12) + $inches) * BodyCompositionCalculator::CM_PER_INCH, 1);
    }

    /**
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    public static function calculate(array $in, ?string $gender = null): array
    {
        $f = fn (string $key): ?float => (isset($in[$key]) && $in[$key] !== '' && is_numeric($in[$key]))
            ? (float) $in[$key] : null;

        $sbp = $f('systolic_bp');
        $dbp = $f('diastolic_bp');
        $hr = $f('heart_rate');
        $chol = $f('cholesterol');
        $hdl = $f('hdl');
        $ldl = $f('ldl');
        $height = $f('height_cm');

        $map = self::meanArterialPressure($sbp, $dbp);

        return [
            'waist_to_hip_ratio' => self::waistToHip($f('waist_circumference'), $f('hip_circumference')),
            'mean_arterial_pressure' => $map,
            // A manually supplied ratio is kept only when its inputs are missing (API path).
            'chol_hdl_ratio' => self::ratio($chol, $hdl) ?? $f('chol_hdl_ratio'),
            'ldl_hdl_ratio' => self::ratio($ldl, $hdl) ?? $f('ldl_hdl_ratio'),
            'bp_alert_triggered' => self::bpAlert($sbp, $dbp, $map, $hr, $gender),
            'height_ft_in' => $height !== null ? self::cmToFtIn($height) : null,
        ];
    }
}
