<?php

namespace App\Models;

use Database\Factories\ProfileeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Single source of truth for a profilee's personal information
 * (name, email, date of birth, gender, postcode, mobile).
 */
class Profilee extends Model
{
    /** @use HasFactory<ProfileeFactory> */
    use HasFactory, SoftDeletes;

    /** Questionnaires that must be completed before Body Composition. */
    public const QUESTIONNAIRES = ['initial', 'ghlq', 'diet', 'gppaq'];

    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'dob',
        'gender',
        'postcode',
        'mobile',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->firstname} {$this->lastname}";
    }

    public function questionnaireResponses(): HasMany
    {
        return $this->hasMany(QuestionnaireResponse::class);
    }

    public function bodyCompositions(): HasMany
    {
        return $this->hasMany(BodyComposition::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProfileeReport::class);
    }

    public function essentialReports(): HasMany
    {
        return $this->hasMany(EssentialReport::class);
    }

    public function hasEssentialReport(): bool
    {
        return $this->essentialReports()->where('status', EssentialReport::STATUS_SUCCESS)->exists();
    }

    public function latestBodyComposition(): ?BodyComposition
    {
        return $this->bodyCompositions()->with('segmental')
            ->orderByDesc('measurement_date')->orderByDesc('id')->first();
    }

    public function latestMeasurement(): ?Measurement
    {
        return $this->measurements()
            ->orderByDesc('measurement_date')->orderByDesc('id')->first();
    }

    /**
     * Completion flag per questionnaire type.
     *
     * @return array<string, bool>
     */
    public function questionnaireStatus(): array
    {
        $done = $this->questionnaireResponses()
            ->whereNotNull('completed_at')->pluck('type')->all();

        return collect(self::QUESTIONNAIRES)
            ->mapWithKeys(fn (string $type) => [$type => in_array($type, $done, true)])
            ->all();
    }

    public function questionnairesComplete(): bool
    {
        return ! in_array(false, $this->questionnaireStatus(), true);
    }

    public function hasBodyComposition(): bool
    {
        return $this->bodyCompositions()->exists();
    }

    public function hasMeasurements(): bool
    {
        return $this->measurements()->exists();
    }

    /**
     * Gender as used by the body composition formulas (Male / Female), or null.
     */
    public function assessmentGender(): ?string
    {
        return in_array($this->gender, ['Male', 'Female'], true) ? $this->gender : null;
    }
}
