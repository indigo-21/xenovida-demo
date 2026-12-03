<?php

namespace Tests\Feature;

use App\Models\EssentialReport;
use App\Models\Profilee;
use App\Models\User;
use App\Services\EssentialReportReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsAssessments;
use Tests\TestCase;

class EssentialReportTest extends TestCase
{
    use BuildsAssessments;
    use RefreshDatabase;

    private const API = 'http://api.test/api/v1/essential-report';

    private const LINK = 'http://api.test/api/v1/essential-report/files/abc123?expires=1764664800&signature=secret-signature';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'essential-report.url' => 'http://api.test/',
            'essential-report.key' => 'test-api-key',
            'essential-report.disk' => 'local',
        ]);
        Storage::fake('local');
    }

    private function user(): User
    {
        return User::factory()->create(['firstname' => 'Admin', 'lastname' => 'User']);
    }

    private function fakeProvider(array $overrides = []): void
    {
        Http::fake($overrides + [
            self::API => Http::response([
                'patient_reference_number' => 'PRF-00001',
                'measurement_date' => '2026-05-14',
                'report_url' => self::LINK,
                'report_expires_at' => '2026-05-15T10:00:00+00:00',
                'warnings' => [],
            ], 200),
            'api.test/api/v1/essential-report/files/*' => Http::response("%PDF-1.4\nfake", 200, ['Content-Type' => 'application/pdf']),
        ]);
    }

    private function generate(User $user, Profilee $profilee)
    {
        return $this->actingAs($user)->post(route('profilee.essential-report.store', $profilee));
    }

    // ------------------------------------------------------------------ success

    public function test_report_is_generated_stored_and_downloadable(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider();

        $this->generate($user, $profilee)
            ->assertRedirect(route('profilee.show', ['profilee' => $profilee, 'tab' => 'results']))
            ->assertSessionHas('success');

        $report = EssentialReport::firstOrFail();
        $this->assertSame('success', $report->status);
        $this->assertSame('Essential+', $report->report_type);
        $this->assertSame($user->id, $report->generated_by);
        $this->assertSame($profilee->id, $report->profilee_id);
        $this->assertSame('PRF-'.str_pad((string) $profilee->id, 5, '0', STR_PAD_LEFT), $report->patient_reference);
        $this->assertSame('2026-05-14', $report->measurement_date->toDateString());
        $this->assertSame(200, $report->http_status);
        $this->assertNotNull($report->generated_at);
        $this->assertNotNull($report->request_payload);
        $this->assertNull($report->error_message);

        // The PDF is copied locally; the signed link's signature is not kept.
        Storage::disk('local')->assertExists($report->pdf_path);
        $this->assertStringNotContainsString('secret-signature', json_encode($report->response_payload));

        $this->actingAs($user)
            ->get(route('profilee.essential-report.download', [$profilee, $report]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_request_is_authenticated_and_carries_only_the_documented_payload(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider();

        $this->generate($user, $profilee);

        Http::assertSent(function (Request $request) use ($profilee) {
            if ($request->url() !== self::API) {
                return false;
            }
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer test-api-key')
                && $request->hasHeader('Accept', 'application/json')
                && $data['patient_reference'] === 'PRF-'.str_pad((string) $profilee->id, 5, '0', STR_PAD_LEFT)
                && $data['patient'] === ['dob' => '1990-05-14', 'gender' => 'Male']
                && isset($data['measurements']['waist_circumference'], $data['body_composition']['bone_mass_kg'])
                && isset($data['questionnaires']['ghlq'], $data['questionnaires']['gppaq']['answers'], $data['questionnaires']['diet']['answers'], $data['questionnaires']['initial']['answers'])
                && ! array_key_exists('bmi', $data['body_composition'])
                && ! array_key_exists('waist_to_hip_ratio', $data['measurements']);
        });

        // The signed link is fetched without the API key.
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/files/') && ! $request->hasHeader('Authorization'));
    }

    public function test_the_api_key_is_never_stored_or_shown(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider();
        $this->generate($user, $profilee);
        $report = EssentialReport::firstOrFail();

        $this->assertStringNotContainsString('test-api-key', json_encode($report->getAttributes()));
        $this->actingAs($user)->get(route('profilee.essential-report.show', [$profilee, $report]))
            ->assertOk()
            ->assertDontSee('test-api-key');
    }

    public function test_provider_warnings_and_mapping_notes_are_kept(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, questionnaireOverrides: ['ghlq' => ['sleep_factors' => ['stress', 'shift_worker']]]);
        $this->fakeProvider([self::API => Http::response([
            'patient_reference_number' => 'PRF-00001', 'measurement_date' => '2026-05-14', 'report_url' => self::LINK,
            'report_expires_at' => '2026-05-15T10:00:00+00:00', 'warnings' => ['Heart Age is not available: age outside 25 to 84.'],
        ], 200)]);

        $this->generate($user, $profilee);

        $report = EssentialReport::firstOrFail();
        $this->assertSame(['Heart Age is not available: age outside 25 to 84.'], $report->warnings);
        $this->assertStringContainsString('sleep contributing factor', implode(' ', $report->mapping_notes));

        $this->actingAs($user)->get(route('profilee.essential-report.show', [$profilee, $report]))
            ->assertOk()
            ->assertSee('Heart Age is not available')
            ->assertSee('sleep contributing factor');
    }

    public function test_pdf_that_cannot_be_saved_does_not_turn_a_generated_report_into_a_failure(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider(['api.test/api/v1/essential-report/files/*' => Http::response('', 403)]);

        $this->generate($user, $profilee);

        $report = EssentialReport::firstOrFail();
        $this->assertSame('success', $report->status);
        $this->assertNull($report->pdf_path);
        $this->assertFalse($report->hasDocument());
        $this->assertStringContainsString('could not be saved locally', implode(' ', $report->mapping_notes));
    }

    public function test_a_report_link_on_a_different_host_is_not_downloaded(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response([
            'patient_reference_number' => 'PRF-00001', 'measurement_date' => '2026-05-14',
            'report_url' => 'http://evil.example/files/x?signature=1', 'report_expires_at' => '2026-05-15T10:00:00+00:00', 'warnings' => [],
        ], 200)]);

        $this->generate($user, $profilee);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'evil.example'));
        $this->assertNull(EssentialReport::firstOrFail()->pdf_path);
    }

    // ------------------------------------------------------------------ blocked

    public function test_incomplete_sections_block_generation_and_nothing_is_sent(): void
    {
        $user = $this->user();
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($user, $profilee, skip: ['diet']);
        $this->fakeProvider();

        $response = $this->generate($user, $profilee);

        $response->assertSessionHas('report_blocked', function ($missing) {
            return array_keys($missing) === ['Diet Questionnaire', 'Measurement', 'Body Composition'];
        });
        Http::assertNothingSent();
        $this->assertSame(0, EssentialReport::count());
    }

    public function test_blocked_message_follows_the_specified_format(): void
    {
        $message = EssentialReportReadiness::message(['Diet Questionnaire' => [], 'Body Composition' => []]);

        $this->assertSame("Unable to generate Essential+ Report.\n\nThe following sections must be completed first:\n• Diet Questionnaire\n• Body Composition", $message);
    }

    public function test_the_results_tab_lists_the_missing_sections(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, measurement: ['waist_circumference' => '', 'hip_circumference' => '']);

        $html = $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'results']))->assertOk()->getContent();

        $this->assertStringContainsString('Not ready to generate', $html);
        $this->assertStringContainsString('Waist circumference is required', $html);
        $this->assertStringContainsString('Hip circumference is required', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*id="essentialReportButton"[^>]*disabled/', $html);
    }

    public function test_provider_required_fields_that_the_forms_treat_as_optional_are_reported(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, measurement: ['hba1c_mmol' => '', 'ldl' => ''], bodyComposition: ['bone_mass_kg' => '', 'basal_metabolic_rate' => '']);
        $this->fakeProvider();

        $this->generate($user, $profilee)->assertSessionHas('report_blocked', function ($missing) {
            return in_array('LDL cholesterol is required', $missing['Measurement'])
                && in_array('HbA1c is required (mmol/mol or %)', $missing['Measurement'])
                && in_array('Bone mass is required', $missing['Body Composition'])
                && in_array('Device BMR (basal metabolic rate) is required', $missing['Body Composition']);
        });
        Http::assertNothingSent();
    }

    public function test_a_gender_the_provider_does_not_accept_blocks_generation(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $profilee->update(['gender' => 'Other']);
        $this->fakeProvider();

        $this->generate($user, $profilee)->assertSessionHas('report_blocked', fn ($m) => isset($m['Profilee Information']));
        Http::assertNothingSent();
    }

    public function test_dont_know_is_rejected_for_the_two_rows_that_drive_diabetes_risk(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user, questionnaireOverrides: ['ghlq' => ['mh_bp_you' => 'dont_know']]);
        $this->fakeProvider();

        $this->generate($user, $profilee)->assertSessionHas('report_blocked', function ($m) {
            $lines = implode(' ', $m['General Health & Lifestyle Questionnaire (GHLQ)'] ?? []);

            return str_contains($lines, 'raised bp you');
        });
        Http::assertNothingSent();
    }

    public function test_a_missing_api_configuration_is_reported_without_creating_a_record(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        config(['essential-report.key' => '']);
        $this->fakeProvider();

        $this->generate($user, $profilee)->assertSessionHas('error', fn ($m) => str_contains($m, 'XV_API_KEY'));

        Http::assertNothingSent();
        $this->assertSame(0, EssentialReport::count());
    }

    public function test_a_second_request_is_refused_while_one_is_pending(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider();
        EssentialReport::create(['profilee_id' => $profilee->id, 'patient_reference' => 'PRF-X', 'status' => 'pending']);

        $this->generate($user, $profilee)->assertSessionHas('error', fn ($m) => str_contains($m, 'already being generated'));

        Http::assertNothingSent();
        $this->assertSame(1, EssentialReport::count());
    }

    // ------------------------------------------------------------------ provider failures

    public function test_validation_errors_from_the_provider_are_stored_and_viewable(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response([
            'success' => false, 'message' => 'The given data was invalid.',
            'errors' => [
                'measurements.systolic_bp' => ['The measurements.systolic bp field must be between 50 and 300.'],
                'measurement_date' => ['A newer assessment (2026-12-01) already exists for this patient.'],
            ],
        ], 422)]);

        $this->generate($user, $profilee)->assertSessionHas('report_failed');

        $report = EssentialReport::firstOrFail();
        $this->assertSame('failed', $report->status);
        $this->assertSame(422, $report->http_status);
        $this->assertSame('The given data was invalid.', $report->error_message);
        $this->assertArrayHasKey('measurements.systolic_bp', $report->errors);
        $this->assertNull($report->pdf_path);

        $this->actingAs($user)->get(route('profilee.essential-report.show', [$profilee, $report]))
            ->assertOk()
            ->assertSee('Error details')
            ->assertSee('measurements.systolic_bp')
            ->assertSee('must be between 50 and 300')
            ->assertSee('Troubleshooting')
            ->assertSee('Request payload');
    }

    #[DataProvider('failureProvider')]
    public function test_each_provider_failure_is_recorded_with_a_clear_message(int $status, array $headers, string $messagePart): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response(['message' => 'Provider said no.'], $status, $headers)]);

        $this->generate($user, $profilee)->assertSessionHas('report_failed');

        $report = EssentialReport::firstOrFail();
        $this->assertSame('failed', $report->status);
        $this->assertSame($status, $report->http_status);
        $this->assertStringContainsString($messagePart, $report->error_message);
    }

    public static function failureProvider(): array
    {
        return [
            'invalid key' => [401, [], 'API key is missing, invalid or expired'],
            'missing scope' => [403, [], 'essential_report'],
            'rate limit' => [429, ['Retry-After' => '30'], '30 seconds'],
            'server error' => [500, [], 'Provider said no.'],
            'unexpected' => [418, [], 'Provider said no.'],
        ];
    }

    public function test_a_network_timeout_is_recorded_as_a_failure(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        Http::fake([self::API => fn () => throw new ConnectionException('cURL error 28: Operation timed out')]);

        $this->generate($user, $profilee)->assertSessionHas('report_failed');

        $report = EssentialReport::firstOrFail();
        $this->assertSame('failed', $report->status);
        $this->assertNull($report->http_status);
        $this->assertStringContainsString('connection failed or timed out', $report->error_message);

        $this->actingAs($user)->get(route('profilee.essential-report.show', [$profilee, $report]))
            ->assertSee('XV_API_URL');
    }

    public function test_a_success_response_without_a_report_link_is_treated_as_invalid(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response(['patient_reference_number' => 'PRF-00001'], 200)]);

        $this->generate($user, $profilee);

        $report = EssentialReport::firstOrFail();
        $this->assertSame('failed', $report->status);
        $this->assertStringContainsString('without a report link', $report->error_message);
    }

    public function test_a_non_json_success_response_is_treated_as_invalid(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response('<html>proxy error</html>', 200)]);

        $this->generate($user, $profilee);

        $this->assertSame('failed', EssentialReport::firstOrFail()->status);
    }

    public function test_failures_are_logged(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response(['message' => 'boom'], 500)]);
        Log::spy();

        $this->generate($user, $profilee);

        Log::shouldHaveReceived('error')->withArgs(fn ($message) => str_contains($message, 'Essential+ Report API error'))->once();
    }

    // ------------------------------------------------------------------ listing and pages

    public function test_results_tab_lists_every_attempt_with_document_status_and_actions(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        // First request succeeds, the second one fails (later Http::fake() calls would not override the first stub).
        $this->fakeProvider([self::API => Http::sequence()
            ->push(['patient_reference_number' => 'PRF-00001', 'measurement_date' => '2026-05-14', 'report_url' => self::LINK, 'report_expires_at' => '2026-05-15T10:00:00+00:00', 'warnings' => []], 200)
            ->push(['message' => 'Provider said no.'], 500)]);
        $this->generate($user, $profilee);
        $this->generate($user, $profilee);

        $success = EssentialReport::where('status', 'success')->firstOrFail();
        $failed = EssentialReport::where('status', 'failed')->firstOrFail();

        $html = $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'results']))->assertOk()->getContent();

        foreach (['Generated Date', 'Report Type', 'Document', 'Status', 'Generated By', 'Action'] as $column) {
            $this->assertMatchesRegularExpression("#<th[^>]*>{$column}</th>#", $html, $column);
        }
        $this->assertStringContainsString('Generate Essential+ Report', $html);
        $this->assertStringContainsString(route('profilee.essential-report.download', [$profilee, $success]), $html);
        $this->assertStringContainsString(route('profilee.essential-report.show', [$profilee, $success]), $html);
        $this->assertStringContainsString(route('profilee.essential-report.show', [$profilee, $failed]), $html);
        $this->assertStringContainsString('View Error', $html);
        $this->assertStringContainsString('Admin User', $html);
        $this->assertStringContainsString('badge-success', $html);
        $this->assertStringContainsString('badge-danger', $html);
        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), 'unbalanced <div> tags');
    }

    public function test_the_workflow_shows_the_report_step(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);

        $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'results']))
            ->assertSee('6. Essential+ Report', false);
    }

    public function test_report_detail_page_for_a_success(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider();
        $this->generate($user, $profilee);
        $report = EssentialReport::firstOrFail();

        $this->actingAs($user)->get(route('profilee.essential-report.show', [$profilee, $report]))
            ->assertOk()
            ->assertSee('Result summary')
            ->assertSee('Download PDF')
            ->assertSee('Request payload')
            ->assertSee('Response payload')
            ->assertSee($report->patient_reference);
    }

    public function test_downloading_a_report_without_a_document_is_a_404(): void
    {
        $user = $this->user();
        $profilee = $this->reportReadyProfilee($user);
        $this->fakeProvider([self::API => Http::response(['message' => 'no'], 500)]);
        $this->generate($user, $profilee);

        $this->actingAs($user)->get(route('profilee.essential-report.download', [$profilee, EssentialReport::firstOrFail()]))
            ->assertNotFound();
    }

    // ------------------------------------------------------------------ access

    public function test_guests_cannot_generate_view_or_download(): void
    {
        $profilee = $this->newProfilee();
        $report = EssentialReport::create(['profilee_id' => $profilee->id, 'patient_reference' => 'PRF-1', 'status' => 'success']);

        $this->post(route('profilee.essential-report.store', $profilee))->assertRedirect(route('login'));
        $this->get(route('profilee.essential-report.show', [$profilee, $report]))->assertRedirect(route('login'));
        $this->get(route('profilee.essential-report.download', [$profilee, $report]))->assertRedirect(route('login'));
    }

    public function test_a_report_cannot_be_opened_through_another_profilee(): void
    {
        $user = $this->user();
        $owner = $this->newProfilee();
        $other = $this->newProfilee(['email' => 'other@example.com']);
        $report = EssentialReport::create(['profilee_id' => $owner->id, 'patient_reference' => 'PRF-1', 'status' => 'success', 'pdf_path' => 'x.pdf']);

        $this->actingAs($user)->get(route('profilee.essential-report.show', [$other, $report]))->assertNotFound();
        $this->actingAs($user)->get(route('profilee.essential-report.download', [$other, $report]))->assertNotFound();
    }

    public function test_configuration_lives_in_its_own_file_and_reads_the_shared_credentials(): void
    {
        $this->assertSame('api/v1/essential-report', config('essential-report.endpoint'));
        $this->assertArrayHasKey('url', config('essential-report'));
        $this->assertArrayHasKey('key', config('essential-report'));
        $this->assertStringContainsString("env('XV_API_KEY')", file_get_contents(config_path('essential-report.php')));
    }
}
