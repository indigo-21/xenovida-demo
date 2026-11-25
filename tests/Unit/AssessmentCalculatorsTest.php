<?php

namespace Tests\Unit;

use App\Services\AnthropometricCalculator;
use App\Services\BodyCompositionCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AssessmentCalculatorsTest extends TestCase
{
    public function test_age_is_whole_years_on_the_measurement_date_and_zero_without_dob(): void
    {
        $dob = Carbon::parse('1990-05-14');

        $this->assertSame(35, BodyCompositionCalculator::age($dob, Carbon::parse('2026-05-13')));
        $this->assertSame(36, BodyCompositionCalculator::age($dob, Carbon::parse('2026-05-14')));
        $this->assertSame(0, BodyCompositionCalculator::age(null, Carbon::parse('2026-05-14')));
    }

    public function test_male_body_composition_formulas(): void
    {
        $r = BodyCompositionCalculator::calculate([
            'gender' => 'Male', 'weight_kg' => 80, 'height_cm' => 180,
            'body_fat_percentage' => 20, 'muscle_mass_kg' => 36, 'extracellular_water_kg' => 15,
            'tanita_bmr_kcal' => 1500,
        ], age: 40);

        $this->assertSame(24.7, $r['bmi']);
        $this->assertSame(16.0, $r['fat_mass_kg']);
        $this->assertSame(64.0, $r['fat_free_mass_kg']);
        $this->assertSame(19.8, $r['ffmi']);
        $this->assertSame(1752, $r['bmr_katch_kcal']);
        $this->assertSame(45.0, $r['muscle_mass_percentage']);
        $this->assertSame(44.9, $r['total_body_water_kg']);          // Watson, male
        $this->assertSame(56.1, $r['total_body_water_percentage']);
        $this->assertSame(29.9, $r['intracellular_water_kg']);        // TBW - ECW
        $this->assertSame(40.1, $r['skeletal_muscle_mass_kg']);       // 1.34 x ICW
        $this->assertSame(0.5, $r['ecw_icw_ratio']);
        $this->assertSame(0.334, $r['ecw_tbw_ratio']);
        $this->assertSame(1730, $r['bmr_kcal']);                      // Mifflin-St Jeor, male
        $this->assertSame(6276, $r['tanita_bmr_kj']);
        $this->assertSame(70.9, $r['height_inch']);
    }

    public function test_female_formulas_and_missing_body_fat_clears_dependent_values(): void
    {
        $r = BodyCompositionCalculator::calculate([
            'gender' => 'Female', 'weight_kg' => 60, 'height_cm' => 165,
        ], age: 30);

        $this->assertSame(30.3, $r['total_body_water_kg']);           // Watson, female
        $this->assertSame(1320, $r['bmr_kcal']);                      // 10w + 6.25h - 5a - 161
        $this->assertNull($r['fat_free_mass_kg']);
        $this->assertNull($r['ffmi']);
        $this->assertNull($r['bmr_katch_kcal']);
        $this->assertNull($r['intracellular_water_kg']);
        $this->assertNull($r['skeletal_muscle_mass_kg']);
    }

    public function test_height_conversion_round_trips(): void
    {
        $this->assertSame(70.9, BodyCompositionCalculator::cmToInch(180.0));
        $this->assertSame(180.1, BodyCompositionCalculator::inchToCm(70.9));
    }

    public function test_anthropometric_derived_values(): void
    {
        $this->assertSame(0.8, AnthropometricCalculator::waistToHip(80, 100));
        $this->assertNull(AnthropometricCalculator::waistToHip(80, 0));
        $this->assertSame(93.33, AnthropometricCalculator::meanArterialPressure(120, 80));
        $this->assertNull(AnthropometricCalculator::meanArterialPressure(120, null));
        $this->assertSame(6.54, AnthropometricCalculator::hba1cPercent(48));
        $this->assertSame(4.0, AnthropometricCalculator::ratio(5, 1.25));
        $this->assertNull(AnthropometricCalculator::ratio(5, 0));

        $r = AnthropometricCalculator::calculate(['cholesterol' => 5, 'hdl' => 1.25, 'ldl' => 3, 'chol_hdl_ratio' => 9]);
        $this->assertSame(4.0, $r['chol_hdl_ratio']);                  // computed beats a manual value
        $this->assertSame(2.4, $r['ldl_hdl_ratio']);

        $kept = AnthropometricCalculator::calculate(['cholesterol' => 5, 'chol_hdl_ratio' => 3.2]);
        $this->assertSame(3.2, $kept['chol_hdl_ratio']);               // manual kept when HDL missing
    }

    public function test_feet_and_inches_conversion(): void
    {
        $this->assertSame("5'9\"", AnthropometricCalculator::cmToFtIn(175.26));
        $this->assertSame("6'0\"", AnthropometricCalculator::cmToFtIn(182.5), '12 inches rolls over to the next foot');

        foreach (["5'9", "5'9\"", '5ft 9in'] as $input) {
            $this->assertSame(175.3, AnthropometricCalculator::ftInToCm($input), $input);
        }
        $this->assertNull(AnthropometricCalculator::ftInToCm("9'0"), 'feet above 8');
        $this->assertNull(AnthropometricCalculator::ftInToCm("5'12"), 'inches must be below 12');
        $this->assertNull(AnthropometricCalculator::ftInToCm('tall'));
    }

    public function test_blood_pressure_alert(): void
    {
        $this->assertFalse(AnthropometricCalculator::bpAlert(120, 80, 93.33, 70, 'Male'));
        $this->assertTrue(AnthropometricCalculator::bpAlert(150, 80, 103.33, 70, 'Male'));
        $this->assertTrue(AnthropometricCalculator::bpAlert(120, 80, 93.33, 52, 'Female'), 'below the female lower limit');
        $this->assertFalse(AnthropometricCalculator::bpAlert(null, null, null, null, null));
    }
}
