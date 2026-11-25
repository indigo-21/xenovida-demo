<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BodyComposition extends Model
{
    use SoftDeletes;

    /** Fields the user types in (everything else is derived by BodyCompositionCalculator). */
    public const INPUT_FIELDS = [
        'measurement_date', 'gender', 'height_cm', 'weight_kg', 'body_type',
        'body_fat_percentage', 'lean_body_mass_kg', 'muscle_mass_kg', 'visceral_fat_score',
        'bone_mass_kg', 'extracellular_water_kg', 'phase_angle', 'tanita_bmr_kcal',
        'tanita_bmr_kj', 'basal_metabolic_rate', 'metabolic_age',
    ];

    protected $fillable = [
        'profilee_id', 'measurement_date', 'age', 'gender', 'height_cm', 'height_inch', 'weight_kg', 'body_type',
        'body_fat_percentage', 'fat_mass_kg', 'bmi', 'fat_free_mass_kg', 'lean_body_mass_kg', 'muscle_mass_kg',
        'muscle_mass_percentage', 'ffmi', 'skeletal_muscle_mass_kg', 'visceral_fat_score', 'bone_mass_kg',
        'total_body_water_kg', 'total_body_water_percentage', 'extracellular_water_kg', 'intracellular_water_kg',
        'ecw_icw_ratio', 'ecw_tbw_ratio', 'phase_angle',
        'bmr_kcal', 'bmr_katch_kcal', 'tanita_bmr_kcal', 'tanita_bmr_kj', 'basal_metabolic_rate', 'metabolic_age',
        'created_by', 'updated_by', 'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'measurement_date' => 'date',
        ];
    }

    public function profilee(): BelongsTo
    {
        return $this->belongsTo(Profilee::class);
    }

    public function segmental(): HasOne
    {
        return $this->hasOne(BodyCompositionSegmental::class);
    }

    /**
     * Age minus metabolic age. Not stored; derived at read time.
     */
    public function getMetabolicAgeDifferenceAttribute(): ?int
    {
        if ($this->metabolic_age === null) {
            return null;
        }

        return (int) $this->age - (int) $this->metabolic_age;
    }

    /**
     * "N yrs younger" / "N yrs older" / "same as actual".
     */
    public function getMetabolicAgeLabelAttribute(): ?string
    {
        $diff = $this->metabolic_age_difference;

        return match (true) {
            $diff === null => null,
            $diff > 0 => "{$diff} yrs younger",
            $diff < 0 => abs($diff).' yrs older',
            default => 'same as actual',
        };
    }
}
