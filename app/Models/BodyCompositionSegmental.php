<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyCompositionSegmental extends Model
{
    public const SEGMENTS = [
        'left_arm' => 'Left Arm',
        'right_arm' => 'Right Arm',
        'trunk' => 'Trunk',
        'left_leg' => 'Left Leg',
        'right_leg' => 'Right Leg',
    ];

    /** Per-segment fields shown in the entry form. */
    public const ENTRY_SUFFIXES = [
        'muscle_score' => 'Muscle Score',
        'muscle_mass_kg' => 'Muscle Mass (kg)',
        'fat_score' => 'Fat Score',
        'fat_mass_kg' => 'Fat Mass (kg)',
    ];

    /** Per-segment fields stored for Tanita imports but hidden from the entry form. */
    public const IMPORT_SUFFIXES = ['fat_percent', 'fat_amount', 'free_fat_score'];

    protected $guarded = ['id'];

    /** @return list<string> every segmental column that may be mass-assigned */
    public static function segmentColumns(bool $entryOnly = false): array
    {
        $suffixes = array_keys(self::ENTRY_SUFFIXES);
        if (! $entryOnly) {
            $suffixes = array_merge($suffixes, self::IMPORT_SUFFIXES);
        }

        $columns = [];
        foreach (array_keys(self::SEGMENTS) as $segment) {
            foreach ($suffixes as $suffix) {
                $columns[] = "{$segment}_{$suffix}";
            }
        }

        return $columns;
    }

    public function bodyComposition(): BelongsTo
    {
        return $this->belongsTo(BodyComposition::class);
    }

    /**
     * Fat mass for display. Reads fat_amount (device value) first, then the entered fat mass.
     */
    public function displayFatMass(string $segment): mixed
    {
        return $this->{"{$segment}_fat_amount"} ?? $this->{"{$segment}_fat_mass_kg"};
    }
}
