<?php

namespace App\Services;

/**
 * Diabetes UK risk score (documentation/.slider-bar-reference.md, section 7.1): seven answers, 0 to 47 points.
 * Pure: every input comes from Profilee, GHLQ, Measurement and Body Composition, so nothing is asked again.
 */
class DiabetesRiskCalculator
{
    /** GHLQ ethnic groups scored as "White European" (0 points); every other group scores 6. */
    public const WHITE_EUROPEAN = ['White - British', 'White - Irish', 'Any other White background'];

    /** Score band => [risk level, chance now, chance in 10 years]. */
    public const LEVELS = [
        [6, 'Low Risk', '1 in 200', '1 in 20'],
        [15, 'Increased Risk', '1 in 50', '1 in 10'],
        [24, 'Moderate Risk', '1 in 33', '1 in 7'],
        [47, 'High Risk', '1 in 14', '1 in 3'],
    ];

    /**
     * @param  array<string, mixed>  $ghlq  GHLQ answers
     * @return array{total: int|null, complete: bool, missing: list<string>, items: list<array{label: string, answer: string, points: int|null}>, level: string|null, chance_now: string|null, chance_10y: string|null}
     */
    public static function calculate(int $age, ?string $gender, array $ghlq, ?float $waist, ?float $bmi): array
    {
        $yesNo = fn (?string $v) => match ($v) {
            'yes' => ['Yes', 5],
            'no' => ['No', 0],
            default => [$v === 'dont_know' ? "Don't know" : 'Not answered', null],
        };

        $ethnic = $ghlq['ethnic_group'] ?? null;
        [$family, $familyPoints] = $yesNo($ghlq['mh_diabetes_family'] ?? null);
        [$bp, $bpPoints] = $yesNo($ghlq['mh_bp_you'] ?? null);

        $items = [
            ['label' => 'Age', 'answer' => "{$age} years", 'points' => match (true) {
                $age <= 0 => null,
                $age <= 49 => 0, $age <= 59 => 5, $age <= 69 => 9, default => 13,
            }],
            ['label' => 'Gender', 'answer' => $gender ?? 'Not recorded', 'points' => match ($gender) {
                'Female' => 0, 'Male' => 1, default => null,
            }],
            ['label' => 'Ethnicity', 'answer' => $ethnic ?? 'Not answered', 'points' => $ethnic === null ? null : (in_array($ethnic, self::WHITE_EUROPEAN, true) ? 0 : 6)],
            ['label' => 'Close relatives with diabetes', 'answer' => $family, 'points' => $familyPoints],
            ['label' => 'Waist measurement', 'answer' => $waist === null ? 'Not measured' : self::num($waist).' cm', 'points' => match (true) {
                $waist === null => null,
                $waist < 90 => 0, $waist < 100 => 4, $waist < 110 => 6, default => 9,
            }],
            ['label' => 'BMI', 'answer' => $bmi === null ? 'Not measured' : self::num($bmi).' kg/m²', 'points' => match (true) {
                $bmi === null => null,
                $bmi < 25 => 0, $bmi < 30 => 3, $bmi < 35 => 5, default => 8,
            }],
            ['label' => 'High blood pressure or medication for it', 'answer' => $bp, 'points' => $bpPoints],
        ];

        $missing = array_values(array_map(fn ($i) => $i['label'], array_filter($items, fn ($i) => $i['points'] === null)));
        $total = $missing ? null : array_sum(array_column($items, 'points'));

        $level = null;
        if ($total !== null) {
            foreach (self::LEVELS as $row) {
                if ($total <= $row[0]) {
                    $level = $row;
                    break;
                }
            }
        }

        return [
            'total' => $total,
            'complete' => $missing === [],
            'missing' => $missing,
            'items' => $items,
            'level' => $level[1] ?? null,
            'chance_now' => $level[2] ?? null,
            'chance_10y' => $level[3] ?? null,
        ];
    }

    private static function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
    }
}
