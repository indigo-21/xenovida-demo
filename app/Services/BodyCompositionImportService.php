<?php

namespace App\Services;

use App\Exceptions\TanitaImportException;
use App\Models\Measurement;
use App\Support\Tanita\Mc780;

/**
 * Reads a Tanita MC-780 file and prepares values for the Body Composition form.
 *
 * Nothing is saved: the result only fills the form in the browser, and the clinician saves through the
 * normal Save action. The upload is read from its temporary path and never stored.
 */
class BodyCompositionImportService
{
    public function __construct(
        private readonly TanitaFileParser $parser,
        private readonly TanitaFieldMapper $mapper,
    ) {}

    /**
     * @return array{values: array<string, mixed>, device: array<string, mixed>, notes: list<array{level: string, text: string}>, info: array<string, mixed>, count: int}
     *
     * @throws TanitaImportException
     */
    public function import(string $path, string $extension, ?Measurement $measurement = null): array
    {
        $parsed = $this->parser->parse($path, $extension);
        $mapped = $this->mapper->map($parsed['row']);

        $notes = $mapped['notes'];

        if ($parsed['row_count'] > 1) {
            array_unshift($notes, ['level' => 'info', 'text' => "The file has {$parsed['row_count']} measurements. The most recent one (row {$parsed['row_number']}) was used."]);
        }

        $machine = $mapped['info']['machine'];
        if ($machine !== null && strcasecmp($machine, Mc780::MACHINE) !== 0) {
            $notes[] = ['level' => 'warning', 'text' => "The file reports the device \"{$machine}\", not ".Mc780::MACHINE.'. Check the values carefully.'];
        }

        $notes[] = ['level' => 'info', 'text' => 'Gender, age, height and weight in the file were ignored. They come from the Profilee record and Measurement.'];
        array_push($notes, ...$this->mismatchNotes($mapped['excluded'], $measurement));

        return [
            'values' => $mapped['values'],
            'device' => $mapped['device'],
            'notes' => $notes,
            'info' => $mapped['info'] + ['row' => $parsed['row_number'], 'rows' => $parsed['row_count']],
            'count' => count($mapped['values']),
        ];
    }

    /**
     * The device derives fat mass, BMI and so on from the weight it measured. When that differs from the
     * Measurement weight the form calculates from, the two sets of derived values will not agree.
     *
     * @param  array{weight_kg: float|null, height_cm: float|null}  $excluded
     * @return list<array{level: string, text: string}>
     */
    private function mismatchNotes(array $excluded, ?Measurement $measurement): array
    {
        if (! $measurement) {
            return [];
        }

        $notes = [];

        if ($excluded['weight_kg'] !== null && $measurement->weight_kg !== null && abs($excluded['weight_kg'] - (float) $measurement->weight_kg) > 0.5) {
            $notes[] = ['level' => 'warning', 'text' => 'The weight in the file ('.$this->fmt($excluded['weight_kg']).' kg) differs from the weight in Measurement ('.$this->fmt((float) $measurement->weight_kg).' kg). The form calculates from the Measurement weight, so its derived values will differ from the device\'s.'];
        }
        if ($excluded['height_cm'] !== null && $measurement->height_cm !== null && abs($excluded['height_cm'] - (float) $measurement->height_cm) > 1) {
            $notes[] = ['level' => 'warning', 'text' => 'The height in the file ('.$this->fmt($excluded['height_cm']).' cm) differs from the height in Measurement ('.$this->fmt((float) $measurement->height_cm).' cm).'];
        }

        return $notes;
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
    }
}
