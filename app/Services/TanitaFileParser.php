<?php

namespace App\Services;

use App\Exceptions\TanitaImportException;
use App\Support\Tanita\Mc780;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\IReader;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Throwable;

/**
 * Reads a Tanita MC-780 export (.csv, .xlsx, .xls) into one header-keyed row.
 * Pure file reading: no mapping, no database, and the upload is never stored.
 */
class TanitaFileParser
{
    /** Guard against huge uploads that would exhaust memory. */
    private const MAX_ROWS = 5000;

    /**
     * @return array{row: array<string, mixed>, row_number: int, row_count: int, columns: list<string>}
     *
     * @throws TanitaImportException
     */
    public function parse(string $path, string $extension): array
    {
        $rows = $this->readRows($path, strtolower($extension));

        [$headerIndex, $columns] = $this->findHeader($rows);

        $required = Mc780::requiredColumns();
        $missing = array_values(array_diff($required, $columns));
        if ($missing) {
            throw new TanitaImportException('The uploaded file does not match the expected Tanita '.Mc780::MACHINE.' format.', $missing);
        }

        $index = [];
        foreach ($columns as $i => $name) {
            $index[$name] ??= $i; // first column of a duplicated name wins
        }

        $data = [];
        foreach (array_slice($rows, $headerIndex + 1, null, true) as $position => $cells) {
            if ($this->isBlank($cells)) {
                continue;
            }
            $row = [];
            foreach ($index as $name => $i) {
                $row[$name] = $cells[$i] ?? null;
            }
            $data[] = ['number' => $position + 1, 'row' => $row];
        }

        if (! $data) {
            throw new TanitaImportException('The file has the expected columns but no measurement rows.');
        }

        $chosen = $this->latest($data);

        return ['row' => $chosen['row'], 'row_number' => $chosen['number'], 'row_count' => count($data), 'columns' => array_keys($index)];
    }

    /** @return list<list<mixed>> */
    private function readRows(string $path, string $extension): array
    {
        $reader = $this->reader($extension);

        try {
            if (! $reader->canRead($path)) {
                throw new TanitaImportException(".{$extension} file could not be read. Make sure it is a genuine ".strtoupper($extension).' file and not a renamed one.');
            }

            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);

            if ($sheet->getHighestDataRow() > self::MAX_ROWS) {
                throw new TanitaImportException('The file has more than '.self::MAX_ROWS.' rows. Export only the measurement you want to import.');
            }

            $rows = $sheet->toArray(null, true, false, false);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        } catch (TanitaImportException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new TanitaImportException('The file could not be read: it is corrupted or not a valid spreadsheet.');
        }

        return array_values($rows);
    }

    private function reader(string $extension): IReader
    {
        return match ($extension) {
            'csv', 'txt' => (new Csv)->setInputEncoding(Csv::GUESS_ENCODING),
            'xlsx' => new Xlsx,
            'xls' => new Xls,
            default => throw new TanitaImportException("Unsupported file type .{$extension}. Upload a .csv, .xlsx or .xls file."),
        };
    }

    /**
     * The header is the first row that contains at least one known MC-780 column name.
     *
     * @param  list<list<mixed>>  $rows
     * @return array{0: int, 1: list<string>}
     */
    private function findHeader(array $rows): array
    {
        $known = array_flip(Mc780::requiredColumns());

        foreach ($rows as $i => $cells) {
            $names = array_map(fn ($c) => $this->normaliseHeader($c), $cells);
            if (array_intersect_key($known, array_flip($names))) {
                return [$i, $names];
            }
        }

        // No recognisable header at all: report every expected column as missing.
        throw new TanitaImportException('The uploaded file does not match the expected Tanita '.Mc780::MACHINE.' format.', Mc780::requiredColumns());
    }

    private function normaliseHeader(mixed $cell): string
    {
        $text = is_string($cell) ? $cell : (is_scalar($cell) ? (string) $cell : '');

        return strtoupper(trim(preg_replace('/^\xEF\xBB\xBF/', '', $text)));
    }

    /** @param list<mixed> $cells */
    private function isBlank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * When the file holds several measurements, use the most recent one (by date and time), else the last row.
     *
     * @param  list<array{number: int, row: array<string, mixed>}>  $data
     * @return array{number: int, row: array<string, mixed>}
     */
    private function latest(array $data): array
    {
        $best = null;
        $bestKey = null;

        foreach ($data as $entry) {
            $date = TanitaFieldMapper::parseDate($entry['row']['MDATE'] ?? null);
            if (! $date) {
                continue;
            }
            $time = TanitaFieldMapper::parseTime($entry['row']['MTIME'] ?? null) ?? '00:00:00';
            $key = Carbon::parse($date.' '.$time)->timestamp;
            if ($bestKey === null || $key >= $bestKey) {
                $best = $entry;
                $bestKey = $key;
            }
        }

        return $best ?? end($data);
    }
}
