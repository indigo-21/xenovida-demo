<?php

namespace Tests\Feature;

use App\Models\BodyComposition;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Models\User;
use App\Services\QuestionnaireService;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function profilee(array $attrs = []): Profilee
    {
        return Profilee::factory()->create($attrs + ['dob' => '1990-05-14', 'gender' => 'Male']);
    }

    /** Valid answers for a questionnaire, generated from its definition. */
    private function validAnswers(string $type): array
    {
        $service = new QuestionnaireService;
        $answers = [];

        foreach ($service->questions($service->definition($type)) as $q) {
            if (! $service->isVisible($q, $answers)) {
                continue;
            }
            $value = match ($q['type']) {
                'radio', 'select' => $q['options'][0]['value'],
                'checkbox' => [$q['options'][0]['value']],
                'number' => (string) ($q['min'] ?? 1),
                'rank' => collect($q['options'])->take(3)->values()->mapWithKeys(fn ($o, $i) => [$o['value'] => (string) ($i + 1)])->all(),
                default => 'text',
            };
            data_set($answers, $q['key'], $value);
        }

        return $answers;
    }

    private function completeQuestionnaires(User $user, Profilee $profilee): void
    {
        foreach (array_keys(QuestionnaireDefinitions::TYPES) as $type) {
            $this->actingAs($user)
                ->post(route('profilee.questionnaire.store', [$profilee, $type]), ['answers' => $this->validAnswers($type)])
                ->assertSessionHasNoErrors();
        }
    }

    private function measurementPayload(array $overrides = []): array
    {
        return $overrides + [
            'measurement_date' => '2026-05-14', 'height_cm' => 180, 'weight_kg' => 80,
        ];
    }

    private function saveMeasurement(User $user, Profilee $profilee, array $overrides = []): void
    {
        $this->actingAs($user)
            ->post(route('profilee.measurement.store', $profilee), $this->measurementPayload($overrides))
            ->assertSessionHasNoErrors();
    }

    private function bodyCompositionPayload(array $overrides = []): array
    {
        return $overrides + [
            'measurement_date' => '2026-05-14',
            'gender' => 'Female', // must be ignored: the Profilee record owns gender
            'height_cm' => 180, 'weight_kg' => 80, 'body_type' => 'Normal',
            'body_fat_percentage' => 20, 'extracellular_water_kg' => 15, 'metabolic_age' => 30,
            'left_arm_muscle_mass_kg' => 2.5, 'left_arm_fat_mass_kg' => 0.6, 'physique_rating' => 45,
        ];
    }

    /** Questionnaires + Measurement done, ready for Body Composition. */
    private function readyForBodyComposition(User $user, Profilee $profilee): void
    {
        $this->completeQuestionnaires($user, $profilee);
        $this->saveMeasurement($user, $profilee);
    }

    public function test_guests_cannot_reach_the_profilee_module(): void
    {
        $this->get(route('profilee.index'))->assertRedirect(route('login'));
        $this->get(route('profilee.show', $this->profilee()))->assertRedirect(route('login'));
    }

    public function test_creating_a_profilee_moves_to_the_questionnaires_step(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('profilee.store'), [
            'firstname' => 'Jane', 'lastname' => 'Smith', 'email' => 'jane@example.com',
            'dob' => '1990-05-14', 'gender' => 'Female', 'postcode' => 'AB1', 'mobile' => '0712345678',
        ]);

        $profilee = Profilee::firstWhere('email', 'jane@example.com');
        $this->assertNotNull($profilee);
        $this->assertSame($user->id, $profilee->created_by);
        $response->assertRedirect(route('profilee.show', ['profilee' => $profilee, 'tab' => 'questionnaires']));
    }

    public function test_profilee_validation_and_unique_email(): void
    {
        $user = User::factory()->create();
        $existing = $this->profilee();

        $this->actingAs($user)->post(route('profilee.store'), ['firstname' => 'A'])
            ->assertSessionHasErrors(['firstname', 'lastname', 'email', 'dob', 'gender', 'postcode', 'mobile']);

        $this->actingAs($user)->post(route('profilee.store'), [
            'firstname' => 'Jo', 'lastname' => 'Doe', 'email' => $existing->email,
            'dob' => '1990-01-01', 'gender' => 'Male', 'postcode' => 'X1', 'mobile' => '07',
        ])->assertSessionHasErrors('email');
    }

    public function test_steps_are_locked_until_the_previous_step_is_done(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        // Measurement needs the questionnaires.
        $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'measurement']))
            ->assertOk()
            ->assertDontSee('id="measurementForm"', false)
            ->assertSee('Complete all four questionnaires first');
        $this->actingAs($user)->post(route('profilee.measurement.store', $profilee), $this->measurementPayload())->assertForbidden();

        // Body Composition needs a Measurement.
        $this->completeQuestionnaires($user, $profilee);
        $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'body-composition']))
            ->assertOk()
            ->assertDontSee('id="bcForm"', false)
            ->assertSee('Complete Measurement first');
        $this->actingAs($user)->post(route('profilee.body-composition.store', $profilee), $this->bodyCompositionPayload())->assertForbidden();
    }

    public function test_questionnaire_validation_reports_missing_answers(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        $this->actingAs($user)
            ->post(route('profilee.questionnaire.store', [$profilee, 'ghlq']), ['answers' => []])
            ->assertSessionHasErrors(['answers.ethnic_group', 'answers.smoke', 'answers.goals']);

        $this->assertFalse($profilee->fresh()->questionnairesComplete());
    }

    public function test_optional_questions_can_be_left_blank(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $service = new QuestionnaireService;

        // Questions flagged required => false in the definitions.
        $optional = [
            'initial' => ['suffer', 'suffer_other'],
            'ghlq' => ['sleep_factors'],
            'gppaq' => ['occupation', 'barriers'],
            'diet' => ['q16', 'q27'],
        ];

        foreach ($optional as $type => $keys) {
            $answers = $this->validAnswers($type);
            foreach ($keys as $key) {
                unset($answers[$key]);
            }
            // A medical-history "yes" must not force its follow-up text areas.
            if ($type === 'ghlq') {
                $answers['mh_bp_you'] = 'yes';
                unset($answers['mh_bp_you_medication'], $answers['mh_bp_you_lifestyle_change'], $answers['mh_bp_you_psychological_interventions']);
            }

            $this->actingAs($user)
                ->post(route('profilee.questionnaire.store', [$profilee, $type]), ['answers' => $answers])
                ->assertSessionHasNoErrors();
        }

        $required = collect($service->questions($service->definition('ghlq')))->pluck('required', 'key');
        $this->assertFalse($required['mh_bp_you_medication']);
        $this->assertTrue($required['smoke']);
    }

    public function test_poor_health_requires_a_reason_and_ranking_needs_exactly_three(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        $answers = $this->validAnswers('ghlq');
        $answers['general_health'] = 'poor';
        $answers['goals'] = ['find_out' => '1', 'energy' => '2'];

        $this->actingAs($user)
            ->post(route('profilee.questionnaire.store', [$profilee, 'ghlq']), ['answers' => $answers])
            ->assertSessionHasErrors(['answers.general_health_reason', 'answers.goals']);
    }

    public function test_ghlq_gender_is_prefilled_from_the_profilee_record(): void
    {
        $profilee = $this->profilee(['gender' => 'Female']);
        $service = new QuestionnaireService;

        $this->assertSame(['gender_at_birth' => 'Female'], $service->defaults($service->definition('ghlq'), $profilee));
    }

    public function test_hidden_conditional_answers_are_not_stored(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        $answers = $this->validAnswers('ghlq');
        $answers['smoke'] = 'never';
        $answers['cigarettes_per_day'] = '20'; // hidden: smoke is not "yes"

        $this->actingAs($user)
            ->post(route('profilee.questionnaire.store', [$profilee, 'ghlq']), ['answers' => $answers])
            ->assertSessionHasNoErrors();

        $this->assertArrayNotHasKey('cigarettes_per_day', $profilee->questionnaireResponses()->firstWhere('type', 'ghlq')->answers);
    }

    public function test_completing_questionnaires_scores_them_and_unlocks_measurement(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        $this->completeQuestionnaires($user, $profilee);

        $profilee = $profilee->fresh();
        $this->assertTrue($profilee->questionnairesComplete());

        $diet = $profilee->questionnaireResponses()->firstWhere('type', 'diet');
        $this->assertGreaterThan(0, $diet->scores['total']);
        $this->assertNotNull($profilee->questionnaireResponses()->firstWhere('type', 'gppaq')->scores['pai']);

        $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'measurement']))
            ->assertOk()
            ->assertSee('id="measurementForm"', false);
    }

    public function test_last_questionnaire_leads_to_the_measurement_step(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        $this->completeQuestionnaires($user, $profilee);

        $this->actingAs($user)
            ->post(route('profilee.questionnaire.store', [$profilee, 'gppaq']), ['answers' => $this->validAnswers('gppaq')])
            ->assertRedirect(route('profilee.show', ['profilee' => $profilee, 'tab' => 'measurement']));
    }

    public function test_measurement_requires_height_and_weight_and_uses_its_own_error_bag(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->completeQuestionnaires($user, $profilee);

        $this->actingAs($user)
            ->post(route('profilee.measurement.store', $profilee), ['measurement_date' => '2026-05-14'])
            ->assertSessionHasErrorsIn('measurement', ['weight_kg', 'height_cm']);

        $this->assertSame(0, Measurement::count());
    }

    public function test_measurement_calculates_values_and_leads_to_body_composition(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->completeQuestionnaires($user, $profilee);

        $payload = $this->measurementPayload([
            'height_cm' => '', 'height_ft_in' => "5'9", 'waist_circumference' => 80, 'hip_circumference' => 100,
            'systolic_bp' => 150, 'diastolic_bp' => 90, 'heart_rate' => 70,
            'hba1c_mmol' => 48, 'hba1c_percent' => 6.54, 'cholesterol' => 5, 'hdl' => 1.25, 'ldl' => 3,
        ]);

        $this->actingAs($user)->post(route('profilee.measurement.store', $profilee), $payload)
            ->assertRedirect(route('profilee.show', ['profilee' => $profilee, 'tab' => 'body-composition']));

        $mt = $profilee->fresh()->latestMeasurement();
        $this->assertEquals(80.0, $mt->weight_kg);
        $this->assertEquals(0.8, $mt->waist_to_hip_ratio);
        $this->assertEquals(110.0, $mt->mean_arterial_pressure);
        $this->assertEquals(175.3, $mt->height_cm, 'cm is filled from ft/in when left empty');
        $this->assertSame("5'9\"", $mt->height_ft_in);
        $this->assertEquals(4.0, $mt->chol_hdl_ratio);
        $this->assertEquals(2.4, $mt->ldl_hdl_ratio);
        $this->assertEquals(6.54, $mt->hba1c_percent);
        $this->assertTrue($mt->bp_alert_triggered);
    }

    public function test_invalid_feet_and_inches_are_rejected(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->completeQuestionnaires($user, $profilee);

        $this->actingAs($user)
            ->post(route('profilee.measurement.store', $profilee), $this->measurementPayload(['height_ft_in' => "5'12"]))
            ->assertSessionHasErrorsIn('measurement', 'height_ft_in');
    }

    public function test_body_composition_form_is_prefilled_from_the_latest_measurement(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->completeQuestionnaires($user, $profilee);
        $this->saveMeasurement($user, $profilee, ['measurement_date' => '2026-01-01', 'height_cm' => 170, 'weight_kg' => 70]);
        $this->saveMeasurement($user, $profilee, ['measurement_date' => '2026-04-01', 'height_cm' => 171.5, 'weight_kg' => 72.5]);

        $html = $this->actingAs($user)
            ->get(route('profilee.show', [$profilee, 'tab' => 'body-composition']))
            ->assertOk()
            ->assertSee('id="bcForm"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/name="height_cm"[^>]*value="171.5"|value="171.5"[^>]*name="height_cm"/', $html, 'latest height');
        $this->assertMatchesRegularExpression('/name="weight_kg"[^>]*value="72.5"|value="72.5"[^>]*name="weight_kg"/', $html, 'latest weight');
        $this->assertMatchesRegularExpression('/name="height_inch"[^>]*value="67.5"|value="67.5"[^>]*name="height_inch"/', $html, 'inches derived from cm');
    }

    public function test_body_composition_derives_age_gender_and_metrics_server_side(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->readyForBodyComposition($user, $profilee);

        $this->actingAs($user)
            ->post(route('profilee.body-composition.store', $profilee), $this->bodyCompositionPayload())
            ->assertRedirect(route('profilee.show', ['profilee' => $profilee, 'tab' => 'results']));

        $bc = BodyComposition::firstOrFail();
        $this->assertSame('Male', $bc->gender, 'gender comes from the Profilee record');
        $this->assertSame(36, $bc->age, 'age comes from the DOB on the measurement date');
        $this->assertEquals(24.7, $bc->bmi);
        $this->assertEquals(70.9, $bc->height_inch);
        $this->assertEquals(16.0, $bc->fat_mass_kg);
        $this->assertEquals(64.0, $bc->fat_free_mass_kg);
        $this->assertEquals(45.2, $bc->total_body_water_kg); // Watson, male, age 36: 2.447 - 3.426 + 19.332 + 26.896
        $this->assertEquals(36 - 30, $bc->metabolic_age_difference);
        $this->assertSame('6 yrs younger', $bc->metabolic_age_label);
        $this->assertEquals(2.5, $bc->segmental->left_arm_muscle_mass_kg);
        $this->assertSame(45, $bc->segmental->physique_rating);
    }

    public function test_body_composition_validation_uses_its_own_error_bag(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->readyForBodyComposition($user, $profilee);

        $this->actingAs($user)
            ->post(route('profilee.body-composition.store', $profilee), $this->bodyCompositionPayload(['weight_kg' => 5, 'height_cm' => '']))
            ->assertSessionHasErrorsIn('bodyComposition', ['weight_kg', 'height_cm']);

        $this->assertSame(0, BodyComposition::count());
    }

    public function test_results_tab_summarises_the_whole_journey(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->completeQuestionnaires($user, $profilee);
        $this->saveMeasurement($user, $profilee, ['systolic_bp' => 120, 'diastolic_bp' => 80, 'waist_circumference' => 80, 'hip_circumference' => 100]);

        // Results stay locked until Body Composition is saved.
        $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'results']))
            ->assertDontSee('Print / Save as PDF');

        $this->actingAs($user)->post(route('profilee.body-composition.store', $profilee), $this->bodyCompositionPayload());

        $html = $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'results']))
            ->assertOk()
            ->assertSee('Results &amp; Reports', false)
            ->assertSee('Diet scores')
            ->assertSee('Physical Activity Index')
            ->assertSee('Segmental analysis')
            ->assertSee('Waist-to-hip ratio')
            ->getContent();

        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), 'unbalanced <div> tags on the page');

        // Measurement (step 3) is reported before Body Composition (step 4).
        $this->assertLessThan(strpos($html, 'Body composition ·'), strpos($html, 'Measurement ·'));
    }

    public function test_rendered_pages_use_measurement_wording_and_workflow_order(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();
        $this->readyForBodyComposition($user, $profilee);

        $html = $this->actingAs($user)->get(route('profilee.show', $profilee))->assertOk()->getContent();

        $this->assertStringNotContainsStringIgnoringCase('anthropometric', $html);
        $positions = collect(['tab-info-link', 'tab-questionnaires-link', 'tab-measurement-link', 'tab-body-composition-link'])
            ->map(fn ($id) => strpos($html, $id));
        $this->assertFalse($positions->contains(false));
        $this->assertSame($positions->sort()->values()->all(), $positions->values()->all(), 'tabs appear in workflow order');
    }

    public function test_measurement_and_body_composition_records_belong_to_their_profilee(): void
    {
        $user = User::factory()->create();
        $owner = $this->profilee();
        $other = $this->profilee(['email' => 'other@example.com']);
        $this->readyForBodyComposition($user, $owner);
        $this->actingAs($user)->post(route('profilee.body-composition.store', $owner), $this->bodyCompositionPayload());

        $this->actingAs($user)
            ->delete(route('profilee.body-composition.destroy', [$other, BodyComposition::firstOrFail()]))
            ->assertNotFound();
        $this->actingAs($user)
            ->delete(route('profilee.measurement.destroy', [$other, Measurement::firstOrFail()]))
            ->assertNotFound();
    }

    public function test_deleting_a_profilee_soft_deletes_and_redirects(): void
    {
        $user = User::factory()->create();
        $profilee = $this->profilee();

        $this->actingAs($user)->delete(route('profilee.destroy', $profilee))
            ->assertRedirect(route('profilee.index'));

        $this->assertSoftDeleted($profilee);
        $this->assertSame($user->id, Profilee::withTrashed()->find($profilee->id)->deleted_by);
    }

    public function test_navigation_and_list_use_profilee_wording(): void
    {
        $user = User::factory()->create();
        $this->profilee();

        $this->actingAs($user)->get(route('profilee.index'))
            ->assertOk()
            ->assertSee('Profilees')
            ->assertDontSee('Patients');
    }
}
