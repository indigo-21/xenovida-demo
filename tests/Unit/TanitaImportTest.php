<?php

namespace Tests\Unit;

use App\Exceptions\TanitaImportException;
use App\Services\TanitaFieldMapper;
use App\Services\TanitaFileParser;
use App\Support\Tanita\Mc780;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TanitaImportTest extends TestCase
{
    private array $temp = [];

    private const REFERENCE = 'documentation/reference-documents/Tanita MC-780.csv';

    protected function tearDown(): void
    {
        foreach ($this->temp as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    // ------------------------------------------------------------------ helpers

    /** @return array{0: list<string>, 1: list<mixed>} header and the single data row of the reference export */
    private function reference(): array
    {
        $lines = file(base_path(self::REFERENCE), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return [str_getcsv($lines[0]), str_getcsv($lines[1])];
    }

    private function tempFile(string $extension): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tanita').'.'.$extension;
        $this->temp[] = $path;

        return $path;
    }

    /** @param list<list<mixed>> $rows */
    private function writeCsv(array $rows, string $prefix = ''): string
    {
        $path = $this->tempFile('csv');
        $out = $prefix;
        foreach ($rows as $row) {
            $out .= implode(',', array_map(fn ($c) => str_contains((string) $c, ',') ? '"'.$c.'"' : $c, $row))."\n";
        }
        file_put_contents($path, $out);

        return $path;
    }

    private function writeExcel(array $rows, string $type): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
        $path = $this->tempFile($type);
        ($type === 'xlsx' ? new Xlsx($spreadsheet) : new Xls($spreadsheet))->save($path);

        return $path;
    }

    /** Column name => index in the reference header. */
    private function without(array $header, array $row, array $drop): array
    {
        $keep = array_diff_key($header, array_flip(array_keys(array_intersect($header, $drop))));

        return [array_values($keep), array_values(array_intersect_key($row, $keep))];
    }

    private function mapReference(array $overrides = [], ?Carbon $today = null): array
    {
        [$header, $row] = $this->reference();
        // The parser upper-cases headers; do the same so the mapper sees what it sees in production.
        $assoc = array_change_key_case(array_combine($header, $row), CASE_UPPER);

        return (new TanitaFieldMapper)->map($overrides + $assoc, $today ?? Carbon::parse('2026-12-01'));
    }

    // ------------------------------------------------------------------ the reference file

    public function test_the_reference_file_is_read_as_one_measurement(): void
    {
        $parsed = (new TanitaFileParser)->parse(base_path(self::REFERENCE), 'csv');

        $this->assertSame(1, $parsed['row_count']);
        $this->assertSame('MC-780', $parsed['row']['MACHINE']);
        $this->assertSame('24/08/2026', $parsed['row']['MDATE']);
        $this->assertEquals(33.8, $parsed['row']['FATPER']);
        $this->assertContains('RLGFATSCORE', $parsed['columns']);
    }

    public function test_every_column_in_the_specification_exists_in_the_reference_file(): void
    {
        [$header] = $this->reference();

        $this->assertSame([], array_values(array_diff(Mc780::requiredColumns(), $header)));
        $this->assertCount(38, Mc780::requiredColumns());
    }

    public function test_reference_values_map_to_the_body_composition_form_fields(): void
    {
        $result = $this->mapReference();
        $v = $result['values'];

        $this->assertSame('2026-08-24', $v['measurement_date']);
        $this->assertSame('Normal', $v['body_type']);                 // BODY 0 = Standard
        $this->assertSame(33.8, $v['body_fat_percentage']);
        $this->assertSame(46.1, $v['muscle_mass_kg']);
        $this->assertSame(2.5, $v['bone_mass_kg']);
        $this->assertSame(15.7, $v['extracellular_water_kg']);
        $this->assertSame(8, $v['visceral_fat_score']);
        $this->assertSame(1441, $v['basal_metabolic_rate']);          // BMRAMT
        $this->assertSame(6029, $v['tanita_bmr_kj']);                 // BMRAMTJ
        $this->assertSame(49, $v['metabolic_age']);
        $this->assertSame('13:34:07', $result['info']['time']);
        $this->assertSame('PTR-TH-000001-01', $result['info']['device_id']);
    }

    public function test_segmental_analysis_is_mapped_for_all_five_segments(): void
    {
        $v = $this->mapReference()['values'];

        $expected = [
            'right_leg' => ['fat_score' => 0.0, 'fat_mass_kg' => 5.3, 'muscle_score' => 0.0, 'muscle_mass_kg' => 7.3],
            'left_leg' => ['fat_score' => 1.0, 'fat_mass_kg' => 5.2, 'muscle_score' => 1.0, 'muscle_mass_kg' => 7.3],
            'right_arm' => ['fat_score' => 1.0, 'fat_mass_kg' => 1.3, 'muscle_score' => 1.0, 'muscle_mass_kg' => 2.3],
            'left_arm' => ['fat_score' => 1.0, 'fat_mass_kg' => 1.4, 'muscle_score' => 1.0, 'muscle_mass_kg' => 2.4],
            'trunk' => ['fat_score' => -1.0, 'fat_mass_kg' => 11.6, 'muscle_score' => 1.0, 'muscle_mass_kg' => 26.8],
        ];

        foreach ($expected as $segment => $fields) {
            foreach ($fields as $suffix => $value) {
                $this->assertSame($value, $v["{$segment}_{$suffix}"], "{$segment}_{$suffix}");
            }
        }
    }

    public function test_gender_age_height_and_weight_are_never_imported(): void
    {
        $result = $this->mapReference();

        foreach (['gender', 'age', 'height_cm', 'height_inch', 'weight_kg'] as $field) {
            $this->assertArrayNotHasKey($field, $result['values']);
        }
        // They are kept only so a mismatch with Measurement can be pointed out.
        $this->assertSame(73.4, $result['excluded']['weight_kg']);
        $this->assertSame(165.1, $result['excluded']['height_cm']);
    }

    public function test_values_the_device_calculates_are_reported_but_not_written_to_the_form(): void
    {
        $result = $this->mapReference();

        foreach (['fat_mass_kg', 'fat_free_mass_kg', 'total_body_water_kg', 'total_body_water_percentage', 'intracellular_water_kg', 'bmi'] as $field) {
            $this->assertArrayNotHasKey($field, $result['values'], $field);
            $this->assertArrayHasKey($field, $result['device'], $field);
        }
        $this->assertSame(24.8, $result['device']['fat_mass_kg']['value']);
        $this->assertSame(26.9, $result['device']['bmi']['value']);
    }

    public function test_a_bmr_score_is_not_imported_as_kilocalories(): void
    {
        $result = $this->mapReference();   // BMRSCORE is 9 in the reference export

        $this->assertArrayNotHasKey('tanita_bmr_kcal', $result['values']);
        $this->assertStringContainsString('device score', implode(' ', array_column($result['notes'], 'text')));

        $plausible = $this->mapReference(['BMRSCORE' => 1500]);
        $this->assertSame(1500, $plausible['values']['tanita_bmr_kcal']);
    }

    public function test_athletic_body_type_and_invalid_body_type(): void
    {
        $this->assertSame('Athletic', $this->mapReference(['BODY' => 1])['values']['body_type']);

        $bad = $this->mapReference(['BODY' => 5]);
        $this->assertArrayNotHasKey('body_type', $bad['values']);
        $this->assertStringContainsString('BODY', implode(' ', array_column($bad['notes'], 'text')));
    }

    // ------------------------------------------------------------------ dates

    public function test_dates_in_the_supported_formats(): void
    {
        $this->assertSame('2026-08-24', TanitaFieldMapper::parseDate('24/08/2026'));
        $this->assertSame('2026-08-04', TanitaFieldMapper::parseDate('4/8/2026'));
        $this->assertSame('2026-08-24', TanitaFieldMapper::parseDate('2026-08-24'));
        $this->assertSame('2026-08-24', TanitaFieldMapper::parseDate((float) ExcelDate::PHPToExcel(new \DateTime('2026-08-24'))));
        $this->assertNull(TanitaFieldMapper::parseDate('31/02/2026'));
        $this->assertNull(TanitaFieldMapper::parseDate('not a date'));
        $this->assertNull(TanitaFieldMapper::parseDate(''));

        $this->assertSame('13:34:07', TanitaFieldMapper::parseTime('13:34:07'));
        $this->assertSame('09:05:00', TanitaFieldMapper::parseTime('9:05'));
        $this->assertSame('12:00:00', TanitaFieldMapper::parseTime(0.5));
        $this->assertNull(TanitaFieldMapper::parseTime('25:00'));
    }

    public function test_a_future_measurement_date_is_not_imported(): void
    {
        $result = $this->mapReference(today: Carbon::parse('2026-06-01'));

        $this->assertArrayNotHasKey('measurement_date', $result['values']);
        $this->assertStringContainsString('in the future', implode(' ', array_column($result['notes'], 'text')));
    }

    // ------------------------------------------------------------------ validation of values

    public function test_out_of_range_values_are_imported_with_a_warning(): void
    {
        $result = $this->mapReference(['FATPER' => 90, 'MBDFATSCORE' => -9, 'MAGE' => 5]);

        $this->assertSame(90.0, $result['values']['body_fat_percentage']);
        $this->assertSame(-9.0, $result['values']['trunk_fat_score']);
        $text = implode(' ', array_column($result['notes'], 'text'));
        $this->assertStringContainsString('Body fat (90) is outside the accepted range 3 to 75', $text);
        $this->assertStringContainsString('MBDFATSCORE (-9) is outside the accepted range -4 to 4', $text);
        $this->assertStringContainsString('Metabolic age (5)', $text);
    }

    public function test_non_numeric_and_empty_cells_are_left_alone_with_a_note(): void
    {
        $result = $this->mapReference(['FATPER' => 'abc', 'BONE' => '', 'VFR' => null]);

        foreach (['body_fat_percentage', 'bone_mass_kg', 'visceral_fat_score'] as $field) {
            $this->assertArrayNotHasKey($field, $result['values']);
        }
        $this->assertGreaterThanOrEqual(3, count($result['notes']));
    }

    public function test_decimal_comma_values_are_understood(): void
    {
        $this->assertSame(46.1, $this->mapReference(['MSLAMT' => '46,1'])['values']['muscle_mass_kg']);
    }

    // ------------------------------------------------------------------ file formats

    public function test_csv_xlsx_and_xls_give_the_same_values(): void
    {
        [$header, $row] = $this->reference();
        $mapper = new TanitaFieldMapper;
        $parser = new TanitaFileParser;
        $today = Carbon::parse('2026-12-01');

        $csv = $mapper->map($parser->parse($this->writeCsv([$header, $row]), 'csv')['row'], $today)['values'];

        foreach (['xlsx', 'xls'] as $type) {
            $excel = $mapper->map($parser->parse($this->writeExcel([$header, $row], $type), $type)['row'], $today)['values'];
            $this->assertEquals($csv, $excel, $type);
        }
    }

    public function test_an_excel_date_serial_and_time_fraction_are_read(): void
    {
        [$header, $row] = $this->reference();
        $row[array_search('MDATE', $header)] = (float) ExcelDate::PHPToExcel(new \DateTime('2026-08-24'));
        $row[array_search('MTIME', $header)] = 0.5;

        $parsed = (new TanitaFileParser)->parse($this->writeExcel([$header, $row], 'xlsx'), 'xlsx');
        $result = (new TanitaFieldMapper)->map($parsed['row'], Carbon::parse('2026-12-01'));

        $this->assertSame('2026-08-24', $result['values']['measurement_date']);
        $this->assertSame('12:00:00', $result['info']['time']);
    }

    public function test_a_byte_order_mark_and_lower_case_headers_are_tolerated(): void
    {
        [$header, $row] = $this->reference();
        $header = array_map('strtolower', $header);

        $parsed = (new TanitaFileParser)->parse($this->writeCsv([$header, $row], "\xEF\xBB\xBF"), 'csv');

        $this->assertSame('24/08/2026', $parsed['row']['MDATE']);
    }

    public function test_the_most_recent_measurement_is_used_when_the_file_has_several(): void
    {
        [$header, $row] = $this->reference();
        $older = $row;
        $newer = $row;
        $older[array_search('MDATE', $header)] = '01/03/2026';
        $older[array_search('FATPER', $header)] = 40;
        $newer[array_search('MDATE', $header)] = '15/09/2026';
        $newer[array_search('FATPER', $header)] = 30;

        // The newest row is deliberately not the last one.
        $parsed = (new TanitaFileParser)->parse($this->writeCsv([$header, $newer, $older]), 'csv');

        $this->assertSame(2, $parsed['row_count']);
        $this->assertEquals(30, $parsed['row']['FATPER']);
    }

    // ------------------------------------------------------------------ rejected files

    public function test_missing_columns_are_listed_in_the_order_of_the_specification(): void
    {
        [$header, $row] = $this->reference();
        [$h, $r] = $this->without($header, $row, ['WTRAMT', 'FATPER', 'MSLAMT']);

        try {
            (new TanitaFileParser)->parse($this->writeCsv([$h, $r]), 'csv');
            $this->fail('Expected a TanitaImportException');
        } catch (TanitaImportException $e) {
            $this->assertSame('The uploaded file does not match the expected Tanita MC-780 format.', $e->getMessage());
            $this->assertSame(['FATPER', 'MSLAMT', 'WTRAMT'], $e->missing);
        }
    }

    public function test_a_file_from_another_source_reports_every_column_missing(): void
    {
        $path = $this->writeCsv([['name', 'score'], ['a', 1]]);

        try {
            (new TanitaFileParser)->parse($path, 'csv');
            $this->fail('Expected a TanitaImportException');
        } catch (TanitaImportException $e) {
            $this->assertSame(Mc780::requiredColumns(), $e->missing);
        }
    }

    public function test_a_header_with_no_data_rows_is_rejected(): void
    {
        [$header] = $this->reference();

        $this->expectException(TanitaImportException::class);
        $this->expectExceptionMessage('no measurement rows');
        (new TanitaFileParser)->parse($this->writeCsv([$header]), 'csv');
    }

    public function test_a_corrupt_or_renamed_spreadsheet_is_rejected(): void
    {
        $path = $this->tempFile('xlsx');
        file_put_contents($path, random_bytes(2048));

        $this->expectException(TanitaImportException::class);
        (new TanitaFileParser)->parse($path, 'xlsx');
    }

    public function test_an_unsupported_extension_is_rejected(): void
    {
        $this->expectException(TanitaImportException::class);
        $this->expectExceptionMessage('Unsupported file type');
        (new TanitaFileParser)->parse($this->writeCsv([['a']]), 'pdf');
    }
}
