<?php

namespace Tests\Feature;

use App\Models\ProfileeReport;
use App\Models\User;
use App\Services\EssentialReportPayloadMapper;
use App\Services\ProfileeReportDataService;
use App\Services\QuestionnaireService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsAssessments;
use Tests\TestCase;

/**
 * documentation/markdowns/2026-12/11-1: slider labels, three colours, one YOUR DATA field, full slider coverage.
 */
class ReportSliderRefinementTest extends TestCase
{
    use BuildsAssessments;
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function builderHtml(User $user, $profilee): string
    {
        return $this->actingAs($user)->get(route('profilee.report.create', $profilee))->assertOk()->getContent();
    }

    /** @return array<string, mixed> every metric row keyed by label (first wins for repeated labels) */
    private function metrics(array $data): array
    {
        $rows = array_merge(
            $data['body']['metrics'], $data['distribution']['metrics'], $data['water']['metrics'],
            $data['blood_pressure']['metrics'], $data['lipids']['metrics'], $data['diet']['metrics'],
            [$data['diabetes']['score'], $data['diabetes']['hba1c'], $data['activity']['pai'], $data['activity']['lifestyle']],
        );

        return collect($rows)->mapWithKeys(fn ($m) => [($m['key'] ?? $m['label']) => $m])->all();
    }

    public function test_every_metric_in_the_reference_has_a_slider(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $m = $this->metrics(app(ProfileeReportDataService::class)->build($profilee, $profilee->latestMeasurement(), $profilee->latestBodyComposition()));

        foreach ([
            'Body mass index (BMI)', 'fat_mass_kg', 'muscle_mass_kg', 'fat_percentage', 'muscle_percentage',
            'Fat-free mass index (FFMI)', 'Waist', 'Waist-to-hip ratio', 'Visceral fat score', 'tbw_percentage', 'Phase angle',
            'Systolic blood pressure', 'Diastolic blood pressure', 'Mean arterial pressure', 'Heart rate',
            'Total cholesterol', 'HDL', 'LDL', 'Cholesterol : HDL ratio', 'LDL : HDL ratio',
            'Diabetes UK Risk Score', 'HbA1c', 'Diet score', 'Inflammatory diet score', 'Carbohydrate diet score',
            'Physical Activity Index', 'Lifestyle Activity Score',
        ] as $key) {
            $this->assertArrayHasKey($key, $m, $key);
            $this->assertNotNull($m[$key]['range'], "{$key} has a scale");
            $this->assertNotNull($m[$key]['position'], "{$key} has a marker position");
            $this->assertContains($m[$key]['status'], ['good', 'warn', 'bad'], "{$key} status");
            $this->assertNotNull($m[$key]['classification'], "{$key} classification");
        }

        // The reference defines no scale for these: value only.
        foreach (['Bone mass', 'Height', 'Total weight', 'Skeletal muscle mass', 'Fat-free mass', 'Hips', 'Extracellular water (ECW)', 'Intracellular water (ICW)', 'ECW : ICW ratio', 'ECW : TBW ratio'] as $label) {
            $this->assertNull($m[$label]['range'] ?? null, "{$label} has no scale");
        }
    }

    public function test_sliders_show_threshold_labels_and_classification_labels(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        $html = $this->builderHtml($user, $profilee);

        // BMI thresholds under the bar, and its four classifications.
        $this->assertMatchesRegularExpression('#rb-tick rb-tick-first"[^>]*>15</span>.*?>18.5</span>.*?>25</span>.*?>27</span>.*?rb-tick rb-tick-last"[^>]*>35\+</span>#s', $html);
        foreach (['Underweight', 'Normal Weight', 'Overweight', 'Obese'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertMatchesRegularExpression('#rb-legend-item rb-legend-on">\s*<span class="rb-swatch rb-good"></span>Normal Weight#', $html, 'the current band is highlighted');
        $this->assertStringContainsString('Status:', $html);
        $this->assertMatchesRegularExpression('#class="rb-marker rb-good"[^>]*>\s*<span class="rb-marker-value">24.7</span>#', $html, 'value shown on the marker');
        $this->assertStringContainsString('role="img"', $html);
    }

    public function test_only_green_yellow_and_red_are_used(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, ['systolic_bp' => 165, 'diastolic_bp' => 95, 'hdl' => 1.1]);

        $html = $this->builderHtml($user, $profilee);

        preg_match_all('/class="rb-(?:band|marker|swatch|badge) rb-([a-z]+)"/', $html, $m);
        $this->assertNotEmpty($m[1]);
        $this->assertSame([], array_values(array_diff(array_unique($m[1]), ['good', 'warn', 'bad', 'unknown'])));
        foreach (['good', 'warn', 'bad'] as $status) {
            $this->assertContains($status, $m[1], "{$status} appears");
        }

        $css = file_get_contents(public_path('theme/css/app.css'));
        $this->assertStringContainsString('.rb-good { --rb: #28A745;', $css);
        $this->assertStringContainsString('.rb-warn { --rb: #FFC107;', $css);
        $this->assertStringContainsString('.rb-bad { --rb: #DC3545;', $css);
        foreach (['.rb-low', '.rb-na', '#6c8ebf', '#f2b66d'] as $removed) {
            $this->assertStringNotContainsString($removed, $css, "{$removed} removed");
        }
    }

    public function test_each_section_has_a_single_your_data_textarea(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        $html = $this->builderHtml($user, $profilee);

        $this->assertStringNotContainsString('[recommendations]"', str_replace('sections[recommendations][clinician_notes]', '', $html), 'no separate recommendations field');
        $this->assertStringNotContainsString('Interpretation &amp; clinical observations', $html);
        preg_match_all('/name="sections\[([a-z_]+)\]\[([a-z_]+)\]"/', $html, $m, PREG_SET_ORDER);
        $fields = collect($m)->map(fn ($x) => $x[1].'.'.$x[2])->all();

        $this->assertCount(14, $fields, '13 sections plus the Diet "Things you wish to change"');
        $this->assertSame(count($fields), count(array_unique($fields)));
        $this->assertContains('diet.additional_commentary', $fields);
        foreach ($fields as $field) {
            $this->assertTrue(str_ends_with($field, '.clinician_notes') || $field === 'diet.additional_commentary', $field);
        }
        $this->assertSame(13, substr_count($html, 'YOUR DATA'));
    }

    public function test_only_the_single_narrative_is_saved(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        $this->actingAs($user)->post(route('profilee.report.store', $profilee), [
            'action' => 'save',
            'sections' => [
                'water' => ['clinician_notes' => 'One narrative.', 'recommendations' => 'Ignored', 'additional_commentary' => 'Ignored'],
                'diet' => ['clinician_notes' => 'Diet note', 'additional_commentary' => 'Less sugar'],
            ],
        ])->assertSessionHasNoErrors();

        $sections = ProfileeReport::firstOrFail()->sections->keyBy('section');
        $this->assertSame('One narrative.', $sections['water']->clinician_notes);
        $this->assertNull($sections['water']->recommendations);
        $this->assertNull($sections['water']->additional_commentary);
        $this->assertSame('Less sugar', $sections['diet']->additional_commentary);
    }

    public function test_older_split_notes_are_merged_into_the_narrative(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $report = ProfileeReport::create(['profilee_id' => $profilee->id, 'status' => 'draft']);
        $rows = [
            ['section' => 'water', 'clinician_notes' => 'Observation.', 'recommendations' => 'Drink more.', 'additional_commentary' => null],
            ['section' => 'recommendations', 'clinician_notes' => null, 'recommendations' => 'Review in 12 weeks.', 'additional_commentary' => null],
            ['section' => 'diet', 'clinician_notes' => 'Diet.', 'recommendations' => null, 'additional_commentary' => 'Less sugar'],
        ];
        foreach ($rows as $row) {
            DB::table('profilee_report_sections')->insert($row + ['profilee_report_id' => $report->id, 'created_at' => now(), 'updated_at' => now()]);
        }

        (require database_path('migrations/2026_12_12_000000_consolidate_report_section_notes.php'))->up();

        $s = DB::table('profilee_report_sections')->get()->keyBy('section');
        $this->assertSame("Observation.\n\nDrink more.", $s['water']->clinician_notes);
        $this->assertNull($s['water']->recommendations);
        $this->assertSame('Review in 12 weeks.', $s['recommendations']->clinician_notes);
        $this->assertSame('Less sugar', $s['diet']->additional_commentary, 'Things you wish to change is kept');
    }

    public function test_fat_and_muscle_mass_have_sliders_and_bone_mass_explains_why_not(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        $html = $this->builderHtml($user, $profilee);

        $this->assertStringContainsString('Underfat', $html);
        $this->assertStringContainsString('Too Low', $html);       // muscle mass 36 kg for 80 kg
        $this->assertStringContainsString('Reference range for this weight: 6.4kg - 16kg', $html);
        $this->assertStringContainsString('The slider reference defines no range for bone mass.', $html);
    }

    public function test_diet_sliders_use_points_and_the_tab_keeps_its_averages(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $answers = $profilee->questionnaireResponses()->firstWhere('type', 'diet')->answers;

        $data = app(ProfileeReportDataService::class)->build($profilee, $profilee->latestMeasurement(), $profilee->latestBodyComposition());
        $points = app(QuestionnaireService::class)->dietPoints($answers);

        $this->assertSame((float) $points['diet'], $data['diet']['metrics'][0]['value']);
        $this->assertSame('points', $data['diet']['metrics'][0]['unit']);
        $this->assertSame(25, $points['answered']);
        $this->assertNotNull($data['diet']['averages']['diet'], 'the stored averages are unchanged');
    }

    public function test_diet_points_add_every_ticked_choice(): void
    {
        $service = app(QuestionnaireService::class);

        // Q1 "0" = 4/4/0; Q19 olive oil (3/0/2) + butter (3/0/2) + coconut oil (4/0/2).
        $points = $service->dietPoints(['q1' => '3', 'q19' => ['1', '2', '4']]);

        $this->assertSame(['diet' => 14, 'carbohydrate' => 4, 'inflammation' => 6, 'answered' => 2], $points);
    }

    public function test_lifestyle_activity_score(): void
    {
        $service = app(QuestionnaireService::class);

        $this->assertSame(1 + 2 + 3 + 0, $service->lifestyleActivityScore(['walking_hours' => '1', 'walking_pace' => '2', 'housework_hours' => '3', 'gardening_hours' => '0']));
        $this->assertNull($service->lifestyleActivityScore(['walking_hours' => '1', 'walking_pace' => '2', 'housework_hours' => '3']));
    }

    public function test_diabetes_section_shows_the_score_chances_and_points(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, questionnaireOverrides: ['ghlq' => [
            'ethnic_group' => 'White - British', 'mh_diabetes_family' => 'no', 'mh_bp_you' => 'no',
        ]]);

        $html = $this->builderHtml($user, $profilee);

        // Male 36, white, no family history, waist 90 (4), BMI 24.7 (0), no BP: 1 + 4 = 5, Low Risk.
        $this->assertMatchesRegularExpression('#Total</td><td class="text-right">5 / 47</td>#', $html);
        $this->assertStringContainsString('Low Risk', $html);
        $this->assertStringContainsString('1 in 200', $html);
        $this->assertStringContainsString('1 in 20', $html);
    }

    public function test_segmental_tables_show_the_classification(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, bodyComposition: ['left_arm_muscle_score' => 3, 'left_arm_fat_score' => -2]);

        $html = $this->builderHtml($user, $profilee);

        $this->assertSame(2, substr_count($html, '<div class="rb-segment-rowlabel">Classification</div>'));
        $this->assertStringContainsString('<span class="rb-cell">High</span>', $html);
        $this->assertStringContainsString('<span class="rb-cell">Low</span>', $html);
    }

    public function test_physique_chart_is_drawn_with_the_code_outlined(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, bodyComposition: ['physique_rating' => 37]);

        $html = $this->builderHtml($user, $profilee);

        $this->assertSame(54, preg_match_all('#<td class="rb-physique-cell #', $html), 'all 54 codes');
        $this->assertMatchesRegularExpression('#rb-physique-cell rb-good rb-physique-on"\s+aria-current="true"[^>]*>37</td>#', $html);
        $this->assertSame(1, substr_count($html, 'rb-physique-on'));
        $this->assertStringContainsString('Fat: Healthy · Muscle mass: +', $html);
        $this->assertMatchesRegularExpression('#rowspan="2" class="rb-physique-fat rb-good">Healthy</th>#', $html, 'the two Healthy rows share one label');
        foreach (['FAT %', 'MUSCLE MASS', 'Obese', 'Over fat', 'Under fat', 'Low fat'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertMatchesRegularExpression('#colspan="3" class="rb-physique-muscle rb-warn ">-</td>#', $html);
    }

    public function test_body_composition_accepts_only_chart_codes(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        foreach ([5, 10, 30, 70, 9] as $invalid) {
            $this->actingAs($user)
                ->post(route('profilee.body-composition.store', $profilee), $this->fullBodyComposition(['physique_rating' => $invalid]))
                ->assertSessionHasErrorsIn('bodyComposition', 'physique_rating');
        }
        $this->actingAs($user)
            ->post(route('profilee.body-composition.store', $profilee), $this->fullBodyComposition(['physique_rating' => 63, 'measurement_date' => '2026-05-20']))
            ->assertSessionHasNoErrors();
        $this->assertSame(63, $profilee->fresh()->latestBodyComposition()->segmental->physique_rating);

        $form = $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'body-composition']))->getContent();
        $this->assertMatchesRegularExpression('#name="physique_rating"[^>]*min="11"|min="11"[^>]*name="physique_rating"#', $form);
    }

    public function test_a_rating_saved_on_the_old_scale_is_flagged_and_not_sent_to_the_provider(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $profilee->latestBodyComposition()->segmental->update(['physique_rating' => 3]);

        $html = $this->builderHtml($user, $profilee);
        $this->assertStringContainsString('uses the old 1 to 9 scale', $html);
        $this->assertStringNotContainsString('rb-physique-on', $html);

        $tab = $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'body-composition']))->getContent();
        $this->assertStringContainsString('on the old 1 to 9 scale', $tab);

        $payload = app(EssentialReportPayloadMapper::class)->map($profilee->fresh())['payload'];
        $this->assertArrayNotHasKey('physique_rating', $payload['body_composition']);
    }

    public function test_the_view_page_renders_the_same_sliders(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->actingAs($user)->post(route('profilee.report.store', $profilee), ['action' => 'save', 'sections' => ['water' => ['clinician_notes' => 'Hydration is good.']]]);

        $html = $this->actingAs($user)->get(route('profilee.report.show', [$profilee, ProfileeReport::firstOrFail()]))->assertOk()->getContent();

        $this->assertStringContainsString('rb-ticks', $html);
        $this->assertStringContainsString('Hydration is good.', $html);
        $this->assertSame(1, substr_count($html, 'YOUR DATA'), 'only sections with a narrative show it');
        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), 'unbalanced <div> tags');
    }
}
