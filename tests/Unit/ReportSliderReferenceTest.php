<?php

namespace Tests\Unit;

use App\Services\DiabetesRiskCalculator;
use App\Support\Reports\ReferenceRanges as R;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Every slider scale is checked against documentation/.slider-bar-reference.md.
 */
class ReportSliderReferenceTest extends TestCase
{
    /** @return array<string, array{0: array}> every scale the report can draw */
    public static function scales(): array
    {
        return [
            'bmi' => [R::bmi()],
            'body fat male' => [R::bodyFatPercentage('Male', 36)], 'body fat female 65' => [R::bodyFatPercentage('Female', 65)],
            'muscle % male' => [R::muscleMassPercentage('Male', 45)], 'muscle % female' => [R::muscleMassPercentage('Female', 30)],
            'fat kg' => [R::fatMassKg(80, 'Male', 36)], 'muscle kg' => [R::muscleMassKg(80, 'Male', 36)], 'custom kg' => [R::customKg(46.1, 58.5)],
            'ffmi male' => [R::ffmi('Male')], 'ffmi female' => [R::ffmi('Female')], 'visceral' => [R::visceralFat()],
            'tbw male' => [R::totalBodyWaterPercentage('Male')], 'tbw female' => [R::totalBodyWaterPercentage('Female')],
            'phase male' => [R::phaseAngle('Male')], 'phase female' => [R::phaseAngle('Female')],
            'waist male' => [R::waist('Male')], 'waist female' => [R::waist('Female')], 'whr' => [R::waistToHip()],
            'systolic male' => [R::systolic('Male')], 'systolic female' => [R::systolic('Female')],
            'diastolic male' => [R::diastolic('Male')], 'diastolic female' => [R::diastolic('Female')],
            'map male' => [R::meanArterialPressure('Male')], 'map female' => [R::meanArterialPressure('Female')],
            'heart rate' => [R::heartRate()], 'cholesterol' => [R::cholesterol()], 'hdl' => [R::hdl()], 'ldl' => [R::ldl()],
            'chol:hdl' => [R::cholesterolHdlRatio()], 'ldl:hdl' => [R::ldlHdlRatio()], 'hba1c' => [R::hba1c()],
            'diabetes' => [R::diabetesRisk()], 'diet' => [R::diet('diet')], 'inflammation' => [R::diet('inflammation')],
            'carbohydrate' => [R::diet('carbohydrate')], 'pai' => [R::physicalActivityIndex()], 'lifestyle' => [R::lifestyleActivity()],
        ];
    }

    #[DataProvider('scales')]
    public function test_every_scale_uses_only_green_yellow_and_red(array $scale): void
    {
        foreach ($scale['bands'] as $band) {
            $this->assertContains($band['status'], R::STATUSES, $band['label']);
        }
    }

    #[DataProvider('scales')]
    public function test_every_scale_is_contiguous_and_labels_its_minimum_and_maximum(array $scale): void
    {
        $this->assertSame($scale['min'], $scale['bands'][0]['from']);
        $this->assertSame((float) $scale['max'], (float) end($scale['bands'])['to']);
        for ($i = 1; $i < count($scale['bands']); $i++) {
            $this->assertSame($scale['bands'][$i - 1]['to'], $scale['bands'][$i]['from'], 'bands must touch');
            $this->assertGreaterThan($scale['bands'][$i]['from'], $scale['bands'][$i]['to'], 'band has width');
        }

        $ticks = $scale['ticks'];
        $this->assertSame($scale['min'], $ticks[0]['at'], 'minimum threshold labelled');
        $this->assertSame((float) $scale['max'], (float) end($ticks)['at'], 'maximum threshold labelled');
        $this->assertGreaterThanOrEqual(2, count($ticks));
    }

    public function test_bmi_matches_the_reference(): void
    {
        $bmi = R::bmi();
        $this->assertSame(['15', '18.5', '25', '27', '35+'], array_column($bmi['ticks'], 'label'));
        $this->assertSame(['Underweight', 'Normal Weight', 'Overweight', 'Obese'], array_column($bmi['bands'], 'label'));

        $c = fn (float $v) => R::classify($v, $bmi)['classification'];
        $this->assertSame('Underweight', $c(18.4));
        $this->assertSame('Normal Weight', $c(18.5));
        $this->assertSame('Normal Weight', $c(24.9));
        $this->assertSame('Overweight', $c(25.0));
        $this->assertSame('Overweight', $c(27.0), '27.00 is still overweight');
        $this->assertSame('Obese', $c(27.1));
        $this->assertSame('Obese', $c(42), 'above the scale');
    }

    public function test_body_composition_limits_match_the_reference(): void
    {
        $c = fn (float $v, array $s) => R::classify($v, $s)['classification'];

        // Body fat: male under 40 is 8 / 20 / 25; female 60+ is 24 / 36 / 42.
        $this->assertSame('Underfat', $c(7.9, R::bodyFatPercentage('Male', 30)));
        $this->assertSame('Healthy', $c(20.0, R::bodyFatPercentage('Male', 30)));
        $this->assertSame('Overfat', $c(25.0, R::bodyFatPercentage('Male', 30)));
        $this->assertSame('Obese', $c(25.1, R::bodyFatPercentage('Male', 30)));
        $this->assertSame('Healthy', $c(36.0, R::bodyFatPercentage('Female', 65)));
        $this->assertSame(19.0, R::bodyFatPercentage('Female', 65)['min'], 'underfat - 5');
        $this->assertSame(50.0, (float) R::bodyFatPercentage('Female', 65)['max'], 'overfat + 8');

        // FFMI male 16 / 18 / 23: exactly 16.0 is Slightly Low, 18.0 and 23.0 Optimal.
        $this->assertSame('Too Low', $c(15.9, R::ffmi('Male')));
        $this->assertSame('Slightly Low', $c(16.0, R::ffmi('Male')));
        $this->assertSame('Optimal', $c(18.0, R::ffmi('Male')));
        $this->assertSame('Optimal', $c(23.0, R::ffmi('Male')));
        $this->assertSame('Slightly High', $c(23.1, R::ffmi('Male')));

        // Visceral fat: <= 7 Healthy, <= 12 Normal Range, above Elevated Risk.
        $this->assertSame('Healthy', $c(7, R::visceralFat()));
        $this->assertSame('Normal Range', $c(12, R::visceralFat()));
        $this->assertSame('Elevated Risk', $c(13, R::visceralFat()));

        // TBW % and phase angle are gender-specific.
        $this->assertSame('Slightly Low', $c(52, R::totalBodyWaterPercentage('Male')));
        $this->assertSame('Optimal', $c(52, R::totalBodyWaterPercentage('Female')));
        $this->assertSame('Too Low', $c(4.9, R::phaseAngle('Male')));
        $this->assertSame('Slightly Low', $c(4.9, R::phaseAngle('Female')));
    }

    public function test_blood_pressure_uses_the_server_classification(): void
    {
        $c = fn (float $v, array $s) => R::classify($v, $s)['classification'];

        $this->assertSame('Slightly Low', $c(90, R::systolic('Male')));
        $this->assertSame('Optimal', $c(91, R::systolic('Male')));
        $this->assertSame('Optimal', $c(140, R::systolic('Male')));
        $this->assertSame('Slightly High', $c(141, R::systolic('Male')));
        $this->assertSame('Too High', $c(161, R::systolic('Male')));
        $this->assertSame('Slightly Low', $c(99, R::systolic('Female')));
        $this->assertSame('Optimal', $c(100, R::systolic('Female')));

        $this->assertSame('Optimal', $c(90, R::diastolic('Male')), 'server: optimal up to 90');
        $this->assertSame('Slightly High', $c(91, R::diastolic('Male')));
        $this->assertSame('Optimal', $c(60, R::diastolic('Female')));

        // MAP is rounded to a whole number first: 110.4 is Optimal, 110.6 rounds to 111 (Slightly High).
        $this->assertSame('Optimal', $c(110.4, R::meanArterialPressure('Male')));
        $this->assertSame('Slightly High', $c(110.6, R::meanArterialPressure('Male')));
        $this->assertSame('Too Low', $c(64, R::meanArterialPressure('Male')));
        $this->assertSame('Slightly Low', $c(64, R::meanArterialPressure('Female')));

        $this->assertSame('Optimal', $c(79, R::heartRate()));
        $this->assertSame('Slightly High', $c(80, R::heartRate()));
        $this->assertSame('Too High', $c(110, R::heartRate()));
    }

    public function test_lipids_hba1c_and_waist_match_the_reference(): void
    {
        $c = fn (float $v, array $s) => R::classify($v, $s)['classification'];

        $this->assertSame('Slightly Low', $c(2.9, R::cholesterol()));
        $this->assertSame('Optimal', $c(4.99, R::cholesterol()));
        $this->assertSame('Slightly High', $c(6.19, R::cholesterol()));
        $this->assertSame('Too High', $c(6.2, R::cholesterol()));
        $this->assertSame('Too Low', $c(0.99, R::hdl()));
        $this->assertSame('Optimal', $c(1.4, R::hdl()));
        $this->assertSame('Optimal', $c(3.3, R::ldl()));
        $this->assertSame('Too High', $c(4.1, R::ldl()));
        $this->assertSame('Optimal', $c(4.0, R::cholesterolHdlRatio()));
        $this->assertSame('Slightly High', $c(4.01, R::cholesterolHdlRatio()));
        $this->assertSame('Too High', $c(5.1, R::cholesterolHdlRatio()));
        $this->assertSame('Optimal', $c(3.0, R::ldlHdlRatio()));
        $this->assertSame('Too High', $c(3.5, R::ldlHdlRatio()));
        $this->assertSame('Optimal', $c(5.69, R::hba1c()));
        $this->assertSame('Slightly High', $c(5.7, R::hba1c()));
        $this->assertSame('Too High', $c(6.5, R::hba1c()));
        $this->assertSame('Optimal', $c(94, R::waist('Male')));
        $this->assertSame('Slightly High', $c(85, R::waist('Female')));
        $this->assertSame('Too High', $c(94, R::waist('Female')), 'female limits are 80 / 88');
        $this->assertSame('Too High', $c(102.1, R::waist('Male')));
        $this->assertSame('Optimal', $c(0.849, R::waistToHip()));
        $this->assertSame('Slightly High', $c(1.0, R::waistToHip()));
        $this->assertSame('Too High', $c(1.01, R::waistToHip()));
    }

    public function test_diet_scores_have_four_classifications_in_three_colours(): void
    {
        $diet = R::diet('diet');
        $this->assertSame(['Very Poor', 'Poor', 'Borderline', 'Good'], array_column($diet['bands'], 'label'));
        $this->assertSame(['bad', 'warn', 'warn', 'good'], array_column($diet['bands'], 'status'));
        $this->assertSame(['0', '42', '62', '82', '100+'], array_column($diet['ticks'], 'label'));

        $c = fn (float $v, string $s) => R::classify($v, R::diet($s))['classification'];
        $this->assertSame('Very Poor', $c(41, 'diet'));
        $this->assertSame('Poor', $c(42, 'diet'));
        $this->assertSame('Borderline', $c(81, 'diet'));
        $this->assertSame('Good', $c(82, 'diet'));
        $this->assertSame('Good', $c(104, 'diet'), 'above the scale');
        $this->assertSame('Poor', $c(37, 'inflammation'));
        $this->assertSame('Good', $c(56, 'inflammation'));
        $this->assertSame('Very Poor', $c(16, 'carbohydrate'));
        $this->assertSame('Good', $c(30, 'carbohydrate'));
        $this->assertSame(50.0, (float) R::diet('carbohydrate')['max']);
    }

    public function test_activity_and_diabetes_scales(): void
    {
        $pai = R::physicalActivityIndex();
        $this->assertSame(['bad', 'warn', 'good', 'good'], array_column($pai['bands'], 'status'));
        $this->assertSame('Moderately Active', R::classify(R::PAI_POSITION['Moderately Active'], $pai)['classification']);

        $this->assertSame('Attention', R::classify(2, R::lifestyleActivity())['classification']);
        $this->assertSame('Borderline', R::classify(3, R::lifestyleActivity())['classification']);
        $this->assertSame('Optimal', R::classify(6, R::lifestyleActivity())['classification']);

        $d = fn (float $v) => R::classify($v, R::diabetesRisk());
        $this->assertSame(['classification' => 'Low Risk', 'status' => 'good'], $d(6));
        $this->assertSame(['classification' => 'Increased Risk', 'status' => 'warn'], $d(7));
        $this->assertSame(['classification' => 'Moderate Risk', 'status' => 'bad'], $d(16));
        $this->assertSame(['classification' => 'High Risk', 'status' => 'bad'], $d(25));
        $this->assertSame(['0', '7', '16', '25', '47'], array_column(R::diabetesRisk()['ticks'], 'label'));
    }

    public function test_segment_classification(): void
    {
        $this->assertSame('High', R::segmentClass(2));
        $this->assertSame('Average', R::segmentClass(1));
        $this->assertSame('Average', R::segmentClass(-1));
        $this->assertSame('Low', R::segmentClass(-2));
        $this->assertNull(R::segmentClass(null));
    }

    public function test_diabetes_uk_score_follows_the_reference(): void
    {
        $ghlq = ['ethnic_group' => 'White - British', 'mh_diabetes_family' => 'yes', 'mh_bp_you' => 'no'];

        $r = DiabetesRiskCalculator::calculate(55, 'Male', $ghlq, 95, 27);
        // age 50-59 = 5, male = 1, white = 0, family = 5, waist 90-99.9 = 4, BMI 25-29.9 = 3, BP no = 0
        $this->assertSame(18, $r['total']);
        $this->assertSame('Moderate Risk', $r['level']);
        $this->assertSame('1 in 33', $r['chance_now']);
        $this->assertSame('1 in 7', $r['chance_10y']);
        $this->assertSame([5, 1, 0, 5, 4, 3, 0], array_column($r['items'], 'points'));

        $other = DiabetesRiskCalculator::calculate(72, 'Female', ['ethnic_group' => 'Chinese', 'mh_diabetes_family' => 'no', 'mh_bp_you' => 'yes'], 112, 36);
        $this->assertSame(13 + 0 + 6 + 0 + 9 + 8 + 5, $other['total']);
        $this->assertSame('High Risk', $other['level']);

        $low = DiabetesRiskCalculator::calculate(30, 'Female', ['ethnic_group' => 'White - Irish', 'mh_diabetes_family' => 'no', 'mh_bp_you' => 'no'], 70, 22);
        $this->assertSame(0, $low['total']);
        $this->assertSame('Low Risk', $low['level']);
    }

    public function test_diabetes_uk_score_is_withheld_when_an_answer_is_missing(): void
    {
        $r = DiabetesRiskCalculator::calculate(45, 'Male', ['ethnic_group' => 'White - British', 'mh_diabetes_family' => 'dont_know', 'mh_bp_you' => 'no'], null, 24);

        $this->assertNull($r['total']);
        $this->assertFalse($r['complete']);
        $this->assertSame(['Close relatives with diabetes', 'Waist measurement'], $r['missing']);
    }

    public function test_physique_chart_matches_the_supplied_chart(): void
    {
        $chart = R::physiqueChart();

        $this->assertCount(6, $chart);
        foreach ($chart as $i => $row) {
            $this->assertCount(9, $row);
            $this->assertSame(range(($i + 1) * 10 + 1, ($i + 1) * 10 + 9), array_column($row, 'code'));
        }

        // Expected colour of every cell, row by row (r = red, y = yellow, g = green), read off the chart.
        $expected = [
            'rrrrrrrrr',   // 11-19 Obese
            'yyyyyyyyy',   // 21-29 Over fat
            'rrrgggggg',   // 31-39 Healthy
            'rrrgggggg',   // 41-49 Healthy
            'yyyyyyyyy',   // 51-59 Under fat
            'rrrrrrrrr',   // 61-69 Low fat
        ];
        $letter = ['bad' => 'r', 'warn' => 'y', 'good' => 'g'];
        foreach ($chart as $i => $row) {
            $this->assertSame($expected[$i], implode('', array_map(fn ($c) => $letter[$c['status']], $row)), 'row '.($i + 1));
        }

        $this->assertSame(['Obese', 'Over fat', 'Healthy', 'Healthy', 'Under fat', 'Low fat'], array_column(R::PHYSIQUE_ROWS, 0));
        $this->assertSame(['-', '0', '+'], array_column(R::PHYSIQUE_MUSCLE, 0));
    }

    public function test_physique_codes_decode_to_fat_row_and_muscle_band(): void
    {
        $this->assertSame(['fat' => 'Obese', 'muscle' => '-'], array_intersect_key(R::physiqueCell(11), ['fat' => 1, 'muscle' => 1]));
        $this->assertSame(['fat' => 'Healthy', 'muscle' => '0'], array_intersect_key(R::physiqueCell(45), ['fat' => 1, 'muscle' => 1]));
        $this->assertSame(['fat' => 'Low fat', 'muscle' => '+'], array_intersect_key(R::physiqueCell(69), ['fat' => 1, 'muscle' => 1]));
        $this->assertSame('Fat: Under fat · Muscle mass: +', R::physiqueCell(57)['label']);

        foreach ([null, 0, 5, 9, 10, 20, 30, 70, 71, 4.5, 'abc'] as $invalid) {
            $this->assertFalse(R::isPhysiqueCode($invalid), var_export($invalid, true));
            $this->assertNull(R::physiqueCell($invalid));
        }
        foreach ([11, 19, 31, 45, 59, 61, 69, '45'] as $valid) {
            $this->assertTrue(R::isPhysiqueCode($valid), (string) $valid);
        }
    }

    public function test_no_other_colour_is_left_in_the_reference_class(): void
    {
        $constants = (new ReflectionClass(R::class))->getConstants();

        $this->assertArrayNotHasKey('LOW', $constants);
        $this->assertSame(['good', 'warn', 'bad'], $constants['STATUSES']);
    }
}
