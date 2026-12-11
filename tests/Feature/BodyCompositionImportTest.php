<?php

namespace Tests\Feature;

use App\Models\BodyComposition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\BuildsAssessments;
use Tests\TestCase;

class BodyCompositionImportTest extends TestCase
{
    use BuildsAssessments;
    use RefreshDatabase;

    private const REFERENCE = 'documentation/reference-documents/Tanita MC-780.csv';

    private array $temp = [];

    protected function tearDown(): void
    {
        foreach ($this->temp as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function user(): User
    {
        return User::factory()->create();
    }

    /** Questionnaires and a Measurement are done, so Body Composition is open. */
    private function profileeReadyForBodyComposition(User $user, array $measurement = [])
    {
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($user, $profilee);
        $this->actingAs($user)->post(route('profilee.measurement.store', $profilee), $this->fullMeasurement($measurement))->assertSessionHasNoErrors();

        return $profilee;
    }

    private function referenceUpload(string $name = 'Tanita MC-780.csv'): UploadedFile
    {
        return new UploadedFile(base_path(self::REFERENCE), $name, 'text/csv', null, true);
    }

    private function csvUpload(array $header, array $row, string $name = 'export.csv'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'tn').'.csv';
        $this->temp[] = $path;
        file_put_contents($path, implode(',', $header)."\n".implode(',', $row)."\n");

        return new UploadedFile($path, $name, 'text/csv', null, true);
    }

    private function import(User $user, $profilee, ?UploadedFile $file)
    {
        return $this->actingAs($user)->postJson(route('profilee.body-composition.import', $profilee), $file ? ['file' => $file] : []);
    }

    // ------------------------------------------------------------------ success

    public function test_a_tanita_file_returns_values_for_the_form(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $this->import($user, $profilee, $this->referenceUpload())
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'file' => 'Tanita MC-780.csv',
                'values' => [
                    'measurement_date' => '2026-08-24',
                    'body_type' => 'Normal',
                    'body_fat_percentage' => 33.8,
                    'muscle_mass_kg' => 46.1,
                    'bone_mass_kg' => 2.5,
                    'extracellular_water_kg' => 15.7,
                    'visceral_fat_score' => 8,
                    'basal_metabolic_rate' => 1441,
                    'tanita_bmr_kj' => 6029,
                    'metabolic_age' => 49,
                    'trunk_fat_score' => -1,
                    'right_leg_muscle_mass_kg' => 7.3,
                ],
                'info' => ['machine' => 'MC-780', 'time' => '13:34:07'],
            ]);
    }

    public function test_importing_never_saves_anything(): void
    {
        Storage::fake('local');
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $this->import($user, $profilee, $this->referenceUpload())->assertOk();

        $this->assertSame(0, BodyComposition::count());
        $this->assertSame(0, $profilee->bodyCompositions()->count());
        $this->assertSame([], Storage::disk('local')->allFiles(), 'the upload must not be stored');
    }

    public function test_gender_age_height_and_weight_from_the_file_are_not_returned(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $values = $this->import($user, $profilee, $this->referenceUpload())->json('values');

        foreach (['gender', 'age', 'height_cm', 'height_inch', 'weight_kg'] as $field) {
            $this->assertArrayNotHasKey($field, $values);
        }
    }

    public function test_a_weight_that_differs_from_measurement_is_pointed_out(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user, ['weight_kg' => 90]);

        $notes = collect($this->import($user, $profilee, $this->referenceUpload())->json('notes'))->pluck('text')->implode(' ');

        $this->assertStringContainsString('weight in the file (73.4 kg) differs from the weight in Measurement (90 kg)', $notes);
        $this->assertStringContainsString('Gender, age, height and weight in the file were ignored', $notes);
    }

    public function test_device_reported_values_are_returned_for_comparison(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $device = $this->import($user, $profilee, $this->referenceUpload())->json('device');

        $this->assertEquals(26.9, $device['bmi']['value']);
        $this->assertEquals(34.3, $device['total_body_water_kg']['value']);
    }

    public function test_an_excel_file_is_accepted(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $lines = file(base_path(self::REFERENCE), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([str_getcsv($lines[0]), str_getcsv($lines[1])], null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'tn').'.xlsx';
        $this->temp[] = $path;
        (new Xlsx($spreadsheet))->save($path);

        $this->import($user, $profilee, new UploadedFile($path, 'export.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true))
            ->assertOk()
            ->assertJsonPath('values.body_fat_percentage', 33.8);
    }

    // ------------------------------------------------------------------ rejected

    public function test_missing_columns_return_the_specified_message(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $lines = file(base_path(self::REFERENCE), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $header = str_getcsv($lines[0]);
        $row = str_getcsv($lines[1]);
        foreach (['FATPER', 'MSLAMT', 'WTRAMT'] as $drop) {
            $i = array_search($drop, $header);
            unset($header[$i], $row[$i]);
        }

        $this->import($user, $profilee, $this->csvUpload($header, $row))
            ->assertStatus(422)
            ->assertExactJson([
                'ok' => false,
                'title' => 'Unable to import file.',
                'message' => 'The uploaded file does not match the expected Tanita MC-780 format.',
                'missing' => ['FATPER', 'MSLAMT', 'WTRAMT'],
            ]);

        $this->assertSame(0, BodyComposition::count());
    }

    public function test_an_unrelated_csv_is_rejected(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $this->import($user, $profilee, $this->csvUpload(['name', 'score'], ['a', '1']))
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonCount(38, 'missing');
    }

    public function test_unsupported_file_types_and_oversized_files_are_rejected(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $this->import($user, $profilee, UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'))
            ->assertStatus(422)->assertJsonValidationErrors('file');

        $this->import($user, $profilee, UploadedFile::fake()->create('big.csv', 6000, 'text/csv'))
            ->assertStatus(422)->assertJsonValidationErrors('file');

        $this->import($user, $profilee, null)
            ->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_a_renamed_non_spreadsheet_is_rejected_cleanly(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);
        $path = tempnam(sys_get_temp_dir(), 'tn').'.xlsx';
        $this->temp[] = $path;
        file_put_contents($path, "plain text pretending to be a workbook\n");

        $response = $this->import($user, $profilee, new UploadedFile($path, 'fake.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true));

        $this->assertContains($response->status(), [422], 'rejected with a validation message, not a server error');
    }

    // ------------------------------------------------------------------ access

    public function test_the_import_follows_the_same_workflow_gate_as_body_composition(): void
    {
        $user = $this->user();
        $profilee = $this->newProfilee();
        $this->completeQuestionnaires($user, $profilee);   // no Measurement yet

        $this->import($user, $profilee, $this->referenceUpload())->assertForbidden();
    }

    public function test_guests_cannot_import(): void
    {
        $profilee = $this->newProfilee();

        $this->postJson(route('profilee.body-composition.import', $profilee), ['file' => $this->referenceUpload()])->assertUnauthorized();
    }

    // ------------------------------------------------------------------ the page and saving

    public function test_the_tab_has_a_non_submitting_import_button_modal_and_script(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $html = $this->actingAs($user)->get(route('profilee.show', [$profilee, 'tab' => 'body-composition']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<button type="button"[^>]*id="bcImportButton"[^>]*data-target="#bcImportModal"/', $html);
        $this->assertStringContainsString('Import File', $html);
        $this->assertStringContainsString('id="bcImportModal"', $html);
        $this->assertStringContainsString(route('profilee.body-composition.import', $profilee), $html);
        $this->assertStringContainsString('accept=".csv,.xlsx,.xls"', $html);
        $this->assertStringContainsString('js/assessment/body-composition-import.js', $html);
        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), 'unbalanced <div> tags');
    }

    public function test_an_imported_set_can_be_saved_including_a_negative_segment_score(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        // Exactly what the importer returns, submitted as the form would.
        $values = $this->import($user, $profilee, $this->referenceUpload())->json('values');

        $this->actingAs($user)
            ->post(route('profilee.body-composition.store', $profilee), $values + ['height_cm' => 180, 'weight_kg' => 80, 'gender' => 'Male'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $bc = BodyComposition::firstOrFail();
        $this->assertSame('2026-08-24', $bc->measurement_date->toDateString());
        $this->assertEquals(33.8, $bc->body_fat_percentage);
        $this->assertEquals(-1, $bc->segmental->trunk_fat_score);
        // Derived values are the application's own calculations, not the device's.
        $this->assertEquals(round(80 * 33.8 / 100, 1), $bc->fat_mass_kg);
    }

    public function test_segment_scores_outside_minus_four_to_four_are_still_rejected(): void
    {
        $user = $this->user();
        $profilee = $this->profileeReadyForBodyComposition($user);

        $this->actingAs($user)
            ->post(route('profilee.body-composition.store', $profilee), $this->fullBodyComposition(['trunk_fat_score' => -5]))
            ->assertSessionHasErrorsIn('bodyComposition', 'trunk_fat_score');
    }
}
