<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EssentialReportPayloadMapper;
use App\Services\QuestionnaireService;
use App\Support\EssentialReport\Choices;
use App\Support\EssentialReport\Rules;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\BuildsAssessments;
use Tests\TestCase;

class EssentialReportMappingTest extends TestCase
{
    use BuildsAssessments;
    use RefreshDatabase;

    private function user()
    {
        return User::factory()->create();
    }

    /** Normalise for comparing wording: the provider ignores case and repeated spaces. */
    private function norm(string $s): string
    {
        return strtolower(preg_replace('/\s+/', '', $s));
    }

    public function test_stored_choices_line_up_with_the_providers_lists(): void
    {
        $service = new QuestionnaireService;

        foreach (['diet' => Choices::DIET, 'gppaq' => Choices::GPPAQ] as $type => $api) {
            $questions = collect($service->questions(QuestionnaireDefinitions::get($type)));
            $byNumber = $type === 'diet'
                ? $questions->mapWithKeys(fn ($q) => [(int) substr($q['key'], 1) => $q])
                : $questions->mapWithKeys(fn ($q) => [Choices::GPPAQ_FIELDS[$q['key']] => $q]);

            foreach ($api as $number => $choices) {
                $options = array_column($byNumber[$number]['options'], 'label');
                $this->assertCount(count($choices), $options, "{$type} question {$number}: different number of choices");
                foreach ($choices as $i => $choice) {
                    $this->assertSame($this->norm($choice), $this->norm($options[$i]), "{$type} question {$number}, choice {$i}");
                }
            }
        }
    }

    public function test_every_stored_option_has_a_provider_equivalent(): void
    {
        $service = new QuestionnaireService;
        $ghlq = collect($service->questions(QuestionnaireDefinitions::get('ghlq')))->keyBy('key');

        $this->assertEqualsCanonicalizing(array_keys(Choices::SMOKE_STATUS), array_column($ghlq['smoke']['options'], 'value'));
        $this->assertEqualsCanonicalizing(array_keys(Choices::HEALTH_SCALE), array_column($ghlq['general_health']['options'], 'value'));
        $this->assertEqualsCanonicalizing(array_keys(Choices::SLEEP_FACTORS), array_column($ghlq['sleep_factors']['options'], 'value'));
        $this->assertEqualsCanonicalizing(array_keys(Choices::MENOPAUSE_ISSUES), array_column($ghlq['menopause_issues']['options'], 'value'));

        $stored = array_column($ghlq['ethnic_group']['options'], 'value');
        foreach ($stored as $group) {
            $this->assertContains(Choices::ETHNIC_GROUP_SPELLING[$group] ?? $group, Choices::ETHNIC_GROUPS);
        }

        $initial = collect($service->questions(QuestionnaireDefinitions::get('initial')))->keyBy('key');
        $this->assertEqualsCanonicalizing(array_keys(Choices::INITIAL_INTEREST), array_column($initial['interest']['options'], 'value'));
        $this->assertEqualsCanonicalizing(array_keys(Choices::INITIAL_SUFFER), array_column($initial['suffer']['options'], 'value'));

        $keys = array_keys(Choices::MEDICAL_HISTORY);
        foreach ($keys as $key) {
            $this->assertTrue($ghlq->has($key), "missing GHLQ question {$key}");
        }
    }

    public function test_complete_assessment_maps_to_a_payload_the_providers_rules_accept(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        ['payload' => $payload] = app(EssentialReportPayloadMapper::class)->map($profilee);

        $validator = Validator::make($payload, Rules::rules());
        $this->assertFalse($validator->fails(), json_encode($validator->errors()->toArray()));

        $this->assertSame('PRF-'.str_pad((string) $profilee->id, 5, '0', STR_PAD_LEFT), $payload['patient_reference']);
        $this->assertSame('2026-05-14', $payload['measurement_date']);
        $this->assertSame(['dob' => '1990-05-14', 'gender' => 'Male'], $payload['patient']);
    }

    public function test_only_raw_inputs_are_sent_never_calculated_values(): void
    {
        $profilee = $this->reportReadyProfilee($this->user());

        ['payload' => $payload] = app(EssentialReportPayloadMapper::class)->map($profilee);

        foreach (['waist_to_hip_ratio', 'mean_arterial_pressure', 'chol_hdl_ratio', 'ldl_hdl_ratio', 'bp_alert_triggered', 'hba1c_percent', 'weight_kg', 'age'] as $calculated) {
            $this->assertArrayNotHasKey($calculated, $payload['measurements'], "measurements.{$calculated}");
        }
        foreach (['age', 'bmi', 'fat_mass_kg', 'fat_free_mass_kg', 'ffmi', 'muscle_mass_percentage', 'skeletal_muscle_mass_kg', 'total_body_water_kg', 'total_body_water_percentage', 'intracellular_water_kg', 'ecw_icw_ratio', 'ecw_tbw_ratio', 'bmr_kcal', 'bmr_katch_kcal', 'gender', 'height_inch'] as $calculated) {
            $this->assertArrayNotHasKey($calculated, $payload['body_composition'], "body_composition.{$calculated}");
        }

        // HbA1c: mmol/mol is sent; the provider derives the percentage.
        $this->assertEquals(36, $payload['measurements']['hba1c_mmol']);
        $this->assertSame(4, count(array_intersect_key($payload['measurements'], array_flip(['cholesterol', 'hdl', 'ldl', 'heart_rate']))));
    }

    public function test_measurement_and_body_composition_values_are_mapped(): void
    {
        $profilee = $this->reportReadyProfilee($this->user());

        ['payload' => $payload] = app(EssentialReportPayloadMapper::class)->map($profilee);

        $this->assertSame(90.0, $payload['measurements']['waist_circumference']);
        $this->assertSame(125, $payload['measurements']['systolic_bp']);
        $this->assertSame('Jane Smith', $payload['measurements']['clinical_measures_taken_by']);
        $this->assertFalse($payload['measurements']['electrical_implant']);

        $bc = $payload['body_composition'];
        $this->assertSame(180.0, $bc['height_cm']);
        $this->assertSame(80.0, $bc['weight_kg']);
        $this->assertSame(1800, $bc['basal_metabolic_rate']);
        $this->assertSame(45, $bc['physique_rating']);
        $this->assertSame(['left_arm' => ['muscle_score' => 1.0, 'muscle_mass_kg' => 2.5, 'fat_score' => 0.0, 'fat_mass_kg' => 0.6]], $bc['segmental']);
    }

    public function test_device_bmr_falls_back_to_the_other_device_field(): void
    {
        $profilee = $this->reportReadyProfilee($this->user(), bodyComposition: ['basal_metabolic_rate' => '', 'tanita_bmr_kcal' => 1750]);

        ['payload' => $payload] = app(EssentialReportPayloadMapper::class)->map($profilee);

        $this->assertSame(1750, $payload['body_composition']['basal_metabolic_rate']);
    }

    public function test_questionnaire_answers_use_the_providers_exact_wording(): void
    {
        $user = $this->user();
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($user, $profilee, [
            'diet' => ['q12' => '1', 'q19' => ['1', '5'], 'q16' => 'Chocolate'],
            'gppaq' => ['work_activity' => '1', 'walking_hours' => '3', 'occupation' => 'Office manager'],
            'ghlq' => [
                'ethnic_group' => 'Mixed - White & Black Carribean', 'smoke' => 'stopped', 'alcohol' => 'no',
                'general_health' => 'fairly_poor', 'general_health_reason' => 'Tired', 'sleep_factors' => ['stress', 'shift_worker'],
                'mh_bp_you' => 'no', 'mh_diabetes_you' => 'yes', 'mh_diabetes_you_medication' => 'Metformin',
                'mh_bp_family' => 'yes', 'stress_work' => 'yes', 'menopause_issues' => 'na',
            ],
        ]);

        $q = app(EssentialReportPayloadMapper::class)->map($profilee)['payload']['questionnaires'];

        // Diet: choices are sent by text, not by stored position.
        $this->assertSame('up to 1litre', $q['diet']['answers']['12']);
        $this->assertSame(['olive oil', 'rapeseed oil'], $q['diet']['answers']['19']);
        $this->assertSame('Chocolate', $q['diet']['answers']['16']);
        $this->assertSame('5 or more', $q['diet']['answers']['1']);

        // GPPAQ
        $this->assertSame('I spend most of my time at work sitting (e.g. office, driving)', $q['gppaq']['answers']['2']);
        $this->assertSame('3 hours or more', $q['gppaq']['answers']['3']);
        $this->assertSame('Office manager', $q['gppaq']['answers']['1']);

        // GHLQ
        $g = $q['ghlq'];
        $this->assertSame('Mixed - White & Black Caribbean', $g['ethnic_group'], 'spelling corrected');
        $this->assertSame('No (Stopped Smoking)', $g['smoke_status']);
        $this->assertArrayNotHasKey('cigarettes_per_day', $g);
        $this->assertFalse($g['drink_alcohol']);
        $this->assertSame('Fairly Poor', $g['general_health']);
        $this->assertSame('Tired', $g['general_health_reason']);
        $this->assertSame('Stress', $g['sleep_factor'], 'first selected factor only');
        $this->assertTrue($g['stress_at_work']);
        $this->assertSame('N/A', $g['menopause_issues']);
        $this->assertSame(['status' => 'yes', 'medication' => 'Metformin', 'lifestyle' => 'text', 'psychological' => 'text'], $g['medical_history']['raised_sugar_you']);
        $this->assertSame(['status' => 'no'], $g['medical_history']['raised_bp_you']);
        $this->assertSame(['status' => 'yes'], $g['medical_history']['raised_bp_family'], 'family rows never carry follow-ups');
    }

    public function test_only_the_first_sleep_factor_is_sent_and_the_user_is_told(): void
    {
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($this->user(), $profilee, ['ghlq' => ['sleep_factors' => ['stress', 'shift_worker']]]);

        $result = app(EssentialReportPayloadMapper::class)->map($profilee);

        $this->assertStringContainsString('one sleep contributing factor', implode(' ', $result['notes']));
    }

    public function test_initial_questionnaire_other_choices_are_dropped_with_a_note(): void
    {
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($this->user(), $profilee, ['initial' => [
            'interest' => ['improve_health', 'other'], 'interest_other' => 'Something', 'suffer' => ['poor_sleep'],
        ]]);

        $result = app(EssentialReportPayloadMapper::class)->map($profilee);

        $this->assertSame(['To improve my health'], $result['payload']['questionnaires']['initial']['answers']['1']);
        $this->assertSame(['Poor sleep quality'], $result['payload']['questionnaires']['initial']['answers']['2']);
        $this->assertStringContainsString('"Other"', implode(' ', $result['notes']));
    }

    public function test_initial_questionnaire_is_omitted_when_it_cannot_be_sent_in_full(): void
    {
        $profilee = $this->newProfilee();
        // "Do you suffer from" is optional in the application but required by the provider when Initial is sent.
        $this->completeQuestionnaires($this->user(), $profilee, ['initial' => ['suffer' => []]]);

        $result = app(EssentialReportPayloadMapper::class)->map($profilee);

        $this->assertArrayNotHasKey('initial', $result['payload']['questionnaires']);
        $this->assertStringContainsString('Initial questionnaire was not sent', implode(' ', $result['notes']));
    }
}
