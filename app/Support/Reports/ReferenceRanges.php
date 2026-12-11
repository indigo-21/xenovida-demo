<?php

namespace App\Support\Reports;

/**
 * Slider scales for the Essential+ Report builder, taken from documentation/.slider-bar-reference.md
 * (the single source of truth). Section numbers in the comments point at that document.
 *
 * Where the reference has two versions of a bar (web form and PDF), the PDF version is used because the
 * report mirrors the PDF. Where it gives no wording for a band, the report legend words are used
 * (Optimal / Borderline / Attention).
 *
 * Only three statuses exist, drawn green, yellow and red:
 *   good = normal / healthy / optimal / within range
 *   warn = borderline / moderate / slightly elevated / requires monitoring
 *   bad  = high risk / poor / abnormal / outside the recommended range
 *
 * Every scale has the same shape:
 *   ['min' => float, 'max' => float, 'open' => bool (max is "and above"),
 *    'bands' => list<['from', 'to', 'label', 'status']>,   // contiguous, left to right; `to` is exclusive
 *    'ticks' => list<['at' => float, 'label' => string]>,  // threshold labels under the bar, ends included
 *    'source' => string]
 */
class ReferenceRanges
{
    public const GOOD = 'good';

    public const WARN = 'warn';

    public const BAD = 'bad';

    public const STATUSES = [self::GOOD, self::WARN, self::BAD];

    /** Body fat % limits by gender and age band: [underfat, healthy, overfat] (section 6). */
    private const BODY_FAT = [
        'Male' => [[8, 20, 25], [11, 22, 28], [13, 25, 30]],
        'Female' => [[21, 33, 39], [23, 34, 40], [24, 36, 42]],
    ];

    /** Muscle mass % limits by gender and age band: [low, slightlyLow, optimalHigh] (section 6). */
    private const MUSCLE = [
        'Male' => [[71, 76, 88], [68, 74, 85], [66, 71, 83]],
        'Female' => [[57, 63, 75], [56, 62, 73], [54, 60, 72]],
    ];

    /** FFMI limits by gender: [low, slightlyLow, optimalHigh] and scale (section 6). */
    private const FFMI = [
        'Male' => [[16, 18, 23], 12, 29],
        'Female' => [[14, 15, 19], 10, 25],
    ];

    // ------------------------------------------------------------------ builders

    /**
     * @param  list<array{0: float, 1: string, 2: string}>  $bands  [upper bound (exclusive), label, status]
     * @param  list<float|array{0: float, 1: string}>  $ticks  boundary positions, optionally with their printed label
     */
    private static function scale(float $min, float $max, array $bands, array $ticks, string $source, bool $open = true): array
    {
        $out = [];
        $from = $min;
        foreach ($bands as [$to, $label, $status]) {
            $out[] = ['from' => $from, 'to' => min((float) $to, $max), 'label' => $label, 'status' => $status];
            $from = min((float) $to, $max);
        }

        $tickList = [['at' => $min, 'label' => self::num($min)]];
        foreach ($ticks as $tick) {
            [$at, $label] = is_array($tick) ? $tick : [$tick, self::num($tick)];
            if ($at > $min && $at < $max) {
                $tickList[] = ['at' => (float) $at, 'label' => $label];
            }
        }
        $tickList[] = ['at' => $max, 'label' => self::num($max).($open ? '+' : '')];

        return ['min' => $min, 'max' => $max, 'open' => $open, 'bands' => $out, 'ticks' => $tickList, 'source' => $source];
    }

    private static function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }

    private static function ageBand(?int $age): int
    {
        return ($age ?? 0) >= 60 ? 2 : (($age ?? 0) >= 40 ? 1 : 0);
    }

    private static function gender(?string $gender): string
    {
        return $gender === 'Female' ? 'Female' : 'Male';
    }

    // ------------------------------------------------------------------ body composition (section 6, 8.1)

    /** S14: <= 18.49 Underweight, <= 24.90 Normal Weight, <= 27.00 Overweight, above Obese. */
    public static function bmi(): array
    {
        return self::scale(15, 35, [
            [18.5, 'Underweight', self::WARN], [25, 'Normal Weight', self::GOOD],
            [27.01, 'Overweight', self::WARN], [35, 'Obese', self::BAD],
        ], [18.5, 25, [27.01, '27']], 'S14 BMI');
    }

    /** S15: < underfat Underfat, <= healthy Healthy, <= overfat Overfat, above Obese. Needs gender and age. */
    public static function bodyFatPercentage(?string $gender, ?int $age): array
    {
        [$under, $healthy, $over] = self::BODY_FAT[self::gender($gender)][self::ageBand($age)];

        return self::scale(max(0, $under - 5), $over + 8, [
            [$under, 'Underfat', self::WARN], [$healthy + 0.01, 'Healthy', self::GOOD],
            [$over + 0.01, 'Overfat', self::WARN], [$over + 8, 'Obese', self::BAD],
        ], [$under, [$healthy + 0.01, self::num($healthy)], [$over + 0.01, self::num($over)]], 'S15 Body fat %');
    }

    /** S17: < low Too Low, < slightlyLow Slightly Low, <= optimalHigh Optimal, above Slightly High. */
    public static function muscleMassPercentage(?string $gender, ?int $age): array
    {
        [$low, $slightly, $high] = self::MUSCLE[self::gender($gender)][self::ageBand($age)];

        return self::scale(max(0, $low - 10), min(100, $high + 10), [
            [$low, 'Too Low', self::BAD], [$slightly, 'Slightly Low', self::WARN],
            [$high + 0.01, 'Optimal', self::GOOD], [min(100, $high + 10), 'Slightly High', self::WARN],
        ], [$low, $slightly, [$high + 0.01, self::num($high)]], 'S17 Muscle mass %', false);
    }

    /**
     * Fat mass (kg): the body fat % scale applied to the weight. The reference prints this as the
     * "Desirable range" weight x underfat % to weight x healthy % (section 8.1); the bar shows the same limits.
     */
    public static function fatMassKg(float $weight, ?string $gender, ?int $age): array
    {
        $pct = self::bodyFatPercentage($gender, $age);
        [$under, $healthy, $over] = self::BODY_FAT[self::gender($gender)][self::ageBand($age)];
        $kg = fn (float $p) => round($weight * $p / 100, 1);

        return self::scale($kg($pct['min']), $kg($pct['max']), [
            [$kg($under), 'Underfat', self::WARN], [$kg($healthy) + 0.01, 'Healthy', self::GOOD],
            [$kg($over) + 0.01, 'Overfat', self::WARN], [$kg($pct['max']), 'Obese', self::BAD],
        ], [$kg($under), [$kg($healthy) + 0.01, self::num($kg($healthy))], [$kg($over) + 0.01, self::num($kg($over))]], 'Fat mass kg (S15 x weight)')
            + ['desirable' => [$kg($under), $kg($healthy)]];
    }

    /** Muscle mass (kg): the muscle mass % scale applied to the weight; desirable range slightlyLow % to optimalHigh %. */
    public static function muscleMassKg(float $weight, ?string $gender, ?int $age): array
    {
        $pct = self::muscleMassPercentage($gender, $age);
        [$low, $slightly, $high] = self::MUSCLE[self::gender($gender)][self::ageBand($age)];
        $kg = fn (float $p) => round($weight * $p / 100, 1);

        return self::scale($kg($pct['min']), $kg($pct['max']), [
            [$kg($low), 'Too Low', self::BAD], [$kg($slightly), 'Slightly Low', self::WARN],
            [$kg($high) + 0.01, 'Optimal', self::GOOD], [$kg($pct['max']), 'Slightly High', self::WARN],
        ], [$kg($low), $kg($slightly), [$kg($high) + 0.01, self::num($kg($high))]], 'Muscle mass kg (S17 x weight)', false)
            + ['desirable' => [$kg($slightly), $kg($high)]];
    }

    /** A clinician-set desirable range (kg). Outside it is "requires monitoring" because no red limit is defined. */
    public static function customKg(float $min, float $max): array
    {
        $span = max($max - $min, 0.1);
        $lo = max(0, round($min - $span, 1));
        $hi = round($max + $span, 1);

        return self::scale($lo, $hi, [
            [$min, 'Below range', self::WARN], [$max + 0.01, 'Within range', self::GOOD], [$hi, 'Above range', self::WARN],
        ], [$min, [$max + 0.01, self::num($max)]], 'Clinician range', false) + ['desirable' => [$min, $max]];
    }

    /** S16: same rule as muscle mass %, gender-specific scale. */
    public static function ffmi(?string $gender): array
    {
        [[$low, $slightly, $high], $min, $max] = self::FFMI[self::gender($gender)];

        return self::scale($min, $max, [
            [$low, 'Too Low', self::BAD], [$slightly, 'Slightly Low', self::WARN],
            [$high + 0.01, 'Optimal', self::GOOD], [$max, 'Slightly High', self::WARN],
        ], [$low, $slightly, [$high + 0.01, self::num($high)]], 'S16 FFMI');
    }

    /** S18: <= 7 Healthy, <= 12 Normal Range, above Elevated Risk (PDF ticks 1, 8, 13). */
    public static function visceralFat(): array
    {
        return self::scale(1, 20, [
            [8, 'Healthy', self::GOOD], [13, 'Normal Range', self::WARN], [20, 'Elevated Risk', self::BAD],
        ], [8, 13], 'S18 Visceral fat');
    }

    /** S19: Male < 50 Too Low, < 55 Slightly Low, else Optimal. Female 45 / 50. */
    public static function totalBodyWaterPercentage(?string $gender): array
    {
        [$low, $slightly] = self::gender($gender) === 'Female' ? [45, 50] : [50, 55];

        return self::scale(35, 75, [
            [$low, 'Too Low', self::BAD], [$slightly, 'Slightly Low', self::WARN], [75, 'Optimal', self::GOOD],
        ], [$low, $slightly], 'S19 Total body water %');
    }

    /** S20: Male < 5.0 Too Low, < 6.0 Slightly Low, else Optimal. Female 4.5 / 5.5. */
    public static function phaseAngle(?string $gender): array
    {
        [$low, $slightly] = self::gender($gender) === 'Female' ? [4.5, 5.5] : [5.0, 6.0];

        return self::scale(2, 10, [
            [$low, 'Too Low', self::BAD], [$slightly, 'Slightly Low', self::WARN], [10, 'Optimal', self::GOOD],
        ], [$low, $slightly], 'S20 Phase angle');
    }

    // ------------------------------------------------------------------ measurements (section 5, 5.1, 8.1)

    /** S12 (PDF version, gender-specific): Male 94 / 102, Female 80 / 88. */
    public static function waist(?string $gender): array
    {
        [$a, $b] = self::gender($gender) === 'Female' ? [80, 88] : [94, 102];

        return self::scale(60, 130, [
            [$a + 0.01, 'Optimal', self::GOOD], [$b + 0.01, 'Slightly High', self::WARN], [130, 'Too High', self::BAD],
        ], [[$a + 0.01, (string) $a], [$b + 0.01, (string) $b]], 'S12 Waist');
    }

    /** S13: < 0.64 Slightly Low, 0.64 to 0.849 Optimal, 0.85 to 1.00 Slightly High, above Too High. */
    public static function waistToHip(): array
    {
        return self::scale(0.5, 1.3, [
            [0.64, 'Slightly Low', self::WARN], [0.85, 'Optimal', self::GOOD],
            [1.001, 'Slightly High', self::WARN], [1.3, 'Too High', self::BAD],
        ], [0.64, 0.85, [1.001, '1.00']], 'S13 Waist-to-hip ratio');
    }

    /** S1 server classification (5.1): Male < 80 / 80-90 / 91-140 / 141-160 / > 160. Female < 70 / 70-99 / 100-140. */
    public static function systolic(?string $gender): array
    {
        [$a, $b] = self::gender($gender) === 'Female' ? [70, 100] : [80, 91];

        return self::scale(60, 200, [
            [$a, 'Too Low', self::BAD], [$b, 'Slightly Low', self::WARN], [141, 'Optimal', self::GOOD],
            [161, 'Slightly High', self::WARN], [200, 'Too High', self::BAD],
        ], [$a, $b, [141, '140'], [161, '160']], 'S1 Systolic (server 5.1)');
    }

    /** S2 server classification (5.1): Male < 60 / 60-69 / 70-90 / 91-100 / > 100. Female < 50 / 50-59 / 60-90. */
    public static function diastolic(?string $gender): array
    {
        [$a, $b] = self::gender($gender) === 'Female' ? [50, 60] : [60, 70];

        return self::scale(40, 130, [
            [$a, 'Too Low', self::BAD], [$b, 'Slightly Low', self::WARN], [91, 'Optimal', self::GOOD],
            [101, 'Slightly High', self::WARN], [130, 'Too High', self::BAD],
        ], [$a, $b, [91, '90'], [101, '100']], 'S2 Diastolic (server 5.1)');
    }

    /** S4 server classification (5.1), value rounded to a whole number first: Male < 65 / 65-84 / 85-110 / 111-120. */
    public static function meanArterialPressure(?string $gender): array
    {
        $a = self::gender($gender) === 'Female' ? 55 : 65;

        return self::scale(45, 140, [
            [$a, 'Too Low', self::BAD], [85, 'Slightly Low', self::WARN], [111, 'Optimal', self::GOOD],
            [121, 'Slightly High', self::WARN], [140, 'Too High', self::BAD],
        ], [$a, 85, [111, '110'], [121, '120']], 'S4 MAP (server 5.1)') + ['round' => true];
    }

    /** S3: < 80 Optimal, 80-109 Slightly High, 110 or more Too High (no "too low" band). */
    public static function heartRate(): array
    {
        return self::scale(40, 140, [
            [80, 'Optimal', self::GOOD], [110, 'Slightly High', self::WARN], [140, 'Too High', self::BAD],
        ], [80, 110], 'S3 Heart rate');
    }

    /** S6: < 3.0 Slightly Low, 3.0-4.99 Optimal, 5.0-6.19 Slightly High, 6.2+ Too High. */
    public static function cholesterol(): array
    {
        return self::scale(2, 8, [
            [3, 'Slightly Low', self::WARN], [5, 'Optimal', self::GOOD], [6.2, 'Slightly High', self::WARN], [8, 'Too High', self::BAD],
        ], [3, 5, 6.2], 'S6 Total cholesterol');
    }

    /** S7: < 1.0 Too Low, 1.0-1.39 Slightly Low, 1.4+ Optimal. */
    public static function hdl(): array
    {
        return self::scale(0.5, 3, [
            [1.0, 'Too Low', self::BAD], [1.4, 'Slightly Low', self::WARN], [3, 'Optimal', self::GOOD],
        ], [1.0, 1.4], 'S7 HDL');
    }

    /** S10 (PDF bands): < 1.3 Slightly Low, 1.3-3.3 Optimal, 3.4-4.09 Slightly High, 4.1+ Too High. */
    public static function ldl(): array
    {
        return self::scale(0.5, 6, [
            [1.3, 'Slightly Low', self::WARN], [3.4, 'Optimal', self::GOOD], [4.1, 'Slightly High', self::WARN], [6, 'Too High', self::BAD],
        ], [1.3, [3.4, '3.3'], 4.1], 'S10 LDL');
    }

    /** S8: <= 4.0 Optimal, 4.01-5.09 Slightly High, 5.1+ Too High. */
    public static function cholesterolHdlRatio(): array
    {
        return self::scale(1, 8, [
            [4.01, 'Optimal', self::GOOD], [5.1, 'Slightly High', self::WARN], [8, 'Too High', self::BAD],
        ], [[4.01, '4.0'], 5.1], 'S8 Cholesterol:HDL');
    }

    /** S11: <= 3.0 Optimal, 3.01-3.49 Slightly High, 3.5+ Too High. */
    public static function ldlHdlRatio(): array
    {
        return self::scale(0.5, 6, [
            [3.01, 'Optimal', self::GOOD], [3.5, 'Slightly High', self::WARN], [6, 'Too High', self::BAD],
        ], [[3.01, '3.0'], 3.5], 'S11 LDL:HDL');
    }

    /** S5: < 4.5 Slightly Low, 4.5-5.69 Optimal, 5.7-6.49 Slightly High, 6.5+ Too High. */
    public static function hba1c(): array
    {
        return self::scale(3, 8, [
            [4.5, 'Slightly Low', self::WARN], [5.7, 'Optimal', self::GOOD], [6.5, 'Slightly High', self::WARN], [8, 'Too High', self::BAD],
        ], [4.5, 5.7, 6.5], 'S5 HbA1c %');
    }

    // ------------------------------------------------------------------ questionnaires (section 7)

    /** S21: 0-6 Low Risk, 7-15 Increased Risk, 16-24 Moderate Risk, 25-47 High Risk (Moderate and High drawn red, as the PDF). */
    public static function diabetesRisk(): array
    {
        return self::scale(0, 47, [
            [7, 'Low Risk', self::GOOD], [16, 'Increased Risk', self::WARN], [25, 'Moderate Risk', self::BAD], [47, 'High Risk', self::BAD],
        ], [7, 16, 25], 'S21 Diabetes UK score', false);
    }

    /**
     * S22 to S24 diet points. Four web classifications drawn in three colours, Poor and Borderline both yellow (section 7.2).
     */
    public static function diet(string $score): array
    {
        [$max, $poor, $borderline, $good, $name] = match ($score) {
            'inflammation' => [100, 20, 38, 56, 'S23 Inflammatory diet score'],
            'carbohydrate' => [50, 17, 23, 30, 'S24 Carbohydrate diet score'],
            default => [100, 42, 62, 82, 'S22 Diet score'],
        };

        return self::scale(0, $max, [
            [$poor, 'Very Poor', self::BAD], [$borderline, 'Poor', self::WARN],
            [$good, 'Borderline', self::WARN], [$max, 'Good', self::GOOD],
        ], [$poor, $borderline, $good], $name);
    }

    /** S26: four categories in equal cells, coloured red, yellow, green, green. Value = centre of the category. */
    public static function physicalActivityIndex(): array
    {
        return self::scale(0, 4, [
            [1, 'Inactive', self::BAD], [2, 'Moderately Inactive', self::WARN],
            [3, 'Moderately Active', self::GOOD], [4, 'Active', self::GOOD],
        ], [], 'S26 Physical Activity Index', false) + ['categorical' => true];
    }

    public const PAI_POSITION = ['Inactive' => 0.5, 'Moderately Inactive' => 1.5, 'Moderately Active' => 2.5, 'Active' => 3.5];

    /** S27: 0-12; below 3 Attention, 3 to 5.99 Borderline, 6 and over Optimal (formula inferred by the reference). */
    public static function lifestyleActivity(): array
    {
        return self::scale(0, 12, [
            [3, 'Attention', self::BAD], [6, 'Borderline', self::WARN], [12, 'Optimal', self::GOOD],
        ], [3, 6], 'S27 Lifestyle Activity Score', false);
    }

    // ------------------------------------------------------------------ segmental and physique

    /** Section 8.2: score 2 or more High, -2 or less Low, otherwise Average. */
    public static function segmentClass(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return $score >= 2 ? 'High' : ($score <= -2 ? 'Low' : 'Average');
    }

    /**
     * Physique Rating Chart (reference section 11, and the chart image supplied with it): codes 11 to 69.
     * Tens digit = fat row 1 to 6, units digit = muscle column 1 to 9 (1-3 "-", 4-6 "0", 7-9 "+").
     * Cell colours follow the chart: Obese and Low fat red, Over fat and Under fat yellow,
     * Healthy red with "-" muscle and green with "0" or "+" muscle.
     */
    public const PHYSIQUE_ROWS = [
        1 => ['Obese', self::BAD],
        2 => ['Over fat', self::WARN],
        3 => ['Healthy', self::GOOD],
        4 => ['Healthy', self::GOOD],
        5 => ['Under fat', self::WARN],
        6 => ['Low fat', self::BAD],
    ];

    /** Muscle band => [label, status of the band in the chart footer, first column, last column]. */
    public const PHYSIQUE_MUSCLE = [
        '-' => ['-', self::WARN, 1, 3],
        '0' => ['0', self::GOOD, 4, 6],
        '+' => ['+', self::GOOD, 7, 9],
    ];

    /** A valid code: tens 1 to 6, units 1 to 9. */
    public static function isPhysiqueCode(mixed $code): bool
    {
        if (! is_numeric($code) || (int) $code != $code) {
            return false;
        }
        $code = (int) $code;

        return intdiv($code, 10) >= 1 && intdiv($code, 10) <= 6 && $code % 10 >= 1;
    }

    /**
     * One cell of the chart.
     *
     * @return array{code: int, row: int, col: int, fat: string, muscle: string, status: string, label: string}|null
     */
    public static function physiqueCell(mixed $code): ?array
    {
        if (! self::isPhysiqueCode($code)) {
            return null;
        }
        $code = (int) $code;
        $row = intdiv($code, 10);
        $col = $code % 10;
        [$fat, $rowStatus] = self::PHYSIQUE_ROWS[$row];
        $muscle = $col <= 3 ? '-' : ($col <= 6 ? '0' : '+');

        // Only the Healthy rows change colour across the muscle bands.
        $status = $rowStatus === self::GOOD && $muscle === '-' ? self::BAD : $rowStatus;

        return [
            'code' => $code, 'row' => $row, 'col' => $col, 'fat' => $fat, 'muscle' => $muscle, 'status' => $status,
            'label' => "Fat: {$fat} · Muscle mass: {$muscle}",
        ];
    }

    /** @return list<list<array>> the full 6 x 9 chart, row by row */
    public static function physiqueChart(): array
    {
        $rows = [];
        foreach (array_keys(self::PHYSIQUE_ROWS) as $row) {
            $rows[] = array_map(fn ($col) => self::physiqueCell($row * 10 + $col), range(1, 9));
        }

        return $rows;
    }

    // ------------------------------------------------------------------ classification

    /**
     * The band the value falls in; outside the scale the nearest end band applies (the marker pins to the edge).
     *
     * @return array{classification: string, status: string}
     */
    public static function classify(float $value, array $range): array
    {
        if (! empty($range['round'])) {
            $value = round($value);
        }

        $bands = $range['bands'];
        foreach ($bands as $i => $band) {
            $last = $i === array_key_last($bands);
            if ($value >= $band['from'] && ($value < $band['to'] || $last)) {
                return ['classification' => $band['label'], 'status' => $band['status']];
            }
        }

        $band = $bands[0];

        return ['classification' => $band['label'], 'status' => $band['status']];
    }

    /** Marker position on the bar, 0 to 100 (%). */
    public static function position(float $value, array $range): float
    {
        $span = max($range['max'] - $range['min'], 0.000001);

        return max(0.0, min(100.0, ($value - $range['min']) / $span * 100));
    }
}
