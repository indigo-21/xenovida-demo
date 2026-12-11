<?php

namespace App\Services;

use App\Support\Tanita\Mc780;
use Carbon\Carbon;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Turns one parsed Tanita row into Body Composition form values. Pure: nothing is saved here, and Gender, Age,
 * Height and Weight are never mapped (they come from Profilee Information and Measurement).
 */
class TanitaFieldMapper
{
    /**
     * @param  array<string, mixed>  $row  header-keyed raw cells
     * @return array{values: array<string, string|int|float>, device: array<string, array{label: string, value: float, decimals: int}>, notes: list<array{level: string, text: string}>, info: array<string, mixed>, excluded: array<string, float|null>}
     */
    public function map(array $row, ?Carbon $today = null): array
    {
        $today ??= Carbon::today();
        $values = [];
        $notes = [];

        // Measurement date (the time has no form field; it is only reported).
        $date = self::parseDate($row['MDATE'] ?? null);
        $time = self::parseTime($row['MTIME'] ?? null);
        if ($date === null) {
            $notes[] = $this->note('warning', 'MDATE was empty or not a recognised date (expected dd/mm/yyyy), so the measurement date was left unchanged.');
        } elseif (Carbon::parse($date)->greaterThan($today)) {
            $notes[] = $this->note('warning', 'The measurement date in the file ('.Carbon::parse($date)->format('d/m/Y').') is in the future, so the measurement date was left unchanged.');
            $date = null;
        } else {
            $values['measurement_date'] = $date;
        }

        // Single-value inputs.
        foreach (Mc780::FIELDS as $column => [$field, $type]) {
            $raw = $row[$column] ?? null;
            if ($this->isEmpty($raw)) {
                $notes[] = $this->note('info', "{$column} is empty, so ".$this->label($field).' was left as it is.');

                continue;
            }

            $value = match ($type) {
                'body' => $this->bodyType($raw, $notes),
                'int' => $this->number($raw) === null ? null : (int) round($this->number($raw)),
                default => $this->number($raw),
            };

            if ($value === null) {
                $notes[] = $this->note('warning', "{$column} (\"{$this->display($raw)}\") is not a number, so ".$this->label($field).' was left as it is.');

                continue;
            }

            // A BMRSCORE of 1-9 is the device's score, not kilocalories.
            if ($field === 'tanita_bmr_kcal' && $value < Mc780::MIN_PLAUSIBLE_KCAL) {
                $notes[] = $this->note('info', "BMRSCORE is {$value}, which is a device score and not kilocalories, so Device BMR (kcal) was not imported.");

                continue;
            }

            $values[$field] = $value;
            $this->checkRange($field, $value, $notes);
        }

        // Segmental analysis.
        foreach (Mc780::segmentColumns() as $column => $field) {
            $raw = $row[$column] ?? null;
            if ($this->isEmpty($raw)) {
                continue;
            }
            $number = $this->number($raw);
            if ($number === null) {
                $notes[] = $this->note('warning', "{$column} (\"{$this->display($raw)}\") is not a number, so it was left empty.");

                continue;
            }
            $values[$field] = $number;
            $this->checkSegmentRange($column, $field, $number, $notes);
        }

        // Values the device calculates itself: reported for comparison only.
        $device = [];
        foreach (Mc780::DEVICE_DERIVED as $column => [$field, $label, $decimals]) {
            $number = $this->number($row[$column] ?? null);
            if ($number !== null) {
                $device[$field] = ['label' => $label, 'value' => $number, 'decimals' => $decimals];
            }
        }

        $excluded = [
            'weight_kg' => $this->number($row['WEIGHT KG'] ?? null),
            'height_cm' => $this->number($row['HEIGHT'] ?? null),
        ];

        return [
            'values' => $values,
            'device' => $device,
            'notes' => $notes,
            'excluded' => $excluded,
            'info' => [
                'machine' => $this->text($row['MACHINE'] ?? null),
                'date' => $date ?? self::parseDate($row['MDATE'] ?? null),
                'time' => $time,
                'device_id' => $this->text($row['ID'] ?? null),
            ],
        ];
    }

    // ---------------------------------------------------------------- parsing helpers

    /** dd/mm/yyyy (device format), ISO yyyy-mm-dd, an Excel date serial or a date object -> Y-m-d. */
    public static function parseDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $text = trim((string) $value);

        if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})#', $text, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $text, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }

        return null;
    }

    /** hh:mm[:ss], an Excel time fraction or a date object -> HH:MM:SS. */
    public static function parseTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        if (is_numeric($value) && (float) $value >= 0 && (float) $value < 1) {
            $seconds = (int) round(((float) $value) * 86400);

            return gmdate('H:i:s', $seconds);
        }
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', trim((string) $value), $m) && (int) $m[1] < 24 && (int) $m[2] < 60) {
            return sprintf('%02d:%02d:%02d', $m[1], $m[2], $m[3] ?? 0);
        }

        return null;
    }

    private function number(mixed $value): ?float
    {
        if ($value === null || is_bool($value)) {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        // European decimal comma ("46,1") when there is no dot.
        if (! str_contains($text, '.') && preg_match('/^-?\d+,\d+$/', $text)) {
            $text = str_replace(',', '.', $text);
        }

        return is_numeric($text) ? (float) $text : null;
    }

    /** 0 = Standard (Normal), 1 = Athletic. */
    private function bodyType(mixed $raw, array &$notes): ?string
    {
        $number = $this->number($raw);
        if ($number === 0.0) {
            return 'Normal';
        }
        if ($number === 1.0) {
            return 'Athletic';
        }
        $notes[] = $this->note('warning', "BODY (\"{$this->display($raw)}\") is not 0 (Standard) or 1 (Athletic), so Body type was left as it is.");

        return null;
    }

    private function checkRange(string $field, int|float|string $value, array &$notes): void
    {
        if (! isset(Mc780::RANGES[$field]) || ! is_numeric($value)) {
            return;
        }
        [$min, $max, $label] = Mc780::RANGES[$field];
        if ($value < $min || $value > $max) {
            $notes[] = $this->note('warning', "{$label} ({$value}) is outside the accepted range {$min} to {$max}. It was imported so you can correct it before saving.");
        }
    }

    private function checkSegmentRange(string $column, string $field, float $value, array &$notes): void
    {
        $suffix = collect(array_values(Mc780::SEGMENT_SUFFIXES))->first(fn ($s) => str_ends_with($field, $s));
        [$min, $max] = Mc780::SEGMENT_RANGES[$suffix] ?? [null, null];
        if ($min !== null && ($value < $min || $value > $max)) {
            $notes[] = $this->note('warning', "{$column} ({$value}) is outside the accepted range {$min} to {$max}. It was imported so you can correct it before saving.");
        }
    }

    private function label(string $field): string
    {
        return Mc780::RANGES[$field][2] ?? ucfirst(str_replace('_', ' ', $field));
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    private function display(mixed $value): string
    {
        return mb_substr(is_scalar($value) ? (string) $value : '', 0, 40);
    }

    private function text(mixed $value): ?string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';

        return $text === '' ? null : mb_substr($text, 0, 100);
    }

    /** @return array{level: string, text: string} */
    private function note(string $level, string $text): array
    {
        return ['level' => $level, 'text' => $text];
    }
}
