<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A clinician-authored Essential+ Report. It stays a draft (freely editable, nothing sent to the provider)
 * until it is generated; a generated report is locked and keeps a frozen copy of the figures it showed.
 */
class ProfileeReport extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_GENERATED = 'generated';

    public const STATUS_FAILED = 'failed';

    public const TYPE = 'Essential+';

    protected $fillable = [
        'profilee_id', 'report_type', 'status', 'version', 'parent_id', 'measurement_id', 'body_composition_id',
        'metadata', 'document_path', 'generated_at', 'generated_by', 'locked_at', 'created_by', 'updated_by', 'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'generated_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function profilee(): BelongsTo
    {
        return $this->belongsTo(Profilee::class);
    }

    public function measurement(): BelongsTo
    {
        return $this->belongsTo(Measurement::class);
    }

    public function bodyComposition(): BelongsTo
    {
        return $this->belongsTo(BodyComposition::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ProfileeReportSection::class);
    }

    public function summaries(): HasMany
    {
        return $this->hasMany(ProfileeReportSummary::class)->orderBy('sort_order');
    }

    public function essentialReports(): HasMany
    {
        return $this->hasMany(EssentialReport::class)->latest('id');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isGenerated(): bool
    {
        return $this->status === self::STATUS_GENERATED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /** Drafts and failed attempts can be edited; a generated report is locked. */
    public function isEditable(): bool
    {
        return ! $this->isGenerated() && $this->locked_at === null;
    }

    public function hasDocument(): bool
    {
        return $this->isGenerated() && filled($this->document_path);
    }

    /** "Essential_Report_001.pdf", with a version suffix from the second version on. */
    public function documentName(): string
    {
        return 'Essential_Report_'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT).($this->version > 1 ? "_v{$this->version}" : '').'.pdf';
    }

    /** Date shown in the list: when it was generated, otherwise when the draft was created. */
    public function listDate()
    {
        return $this->generated_at ?? $this->created_at;
    }

    /** Clinician-entered section content keyed by section name. */
    public function sectionContent(): array
    {
        return $this->sections->keyBy('section')->all();
    }

    /** @return array{min: float|null, max: float|null} */
    public function customRange(string $metric): array
    {
        $range = $this->metadata['ranges'][$metric] ?? [];

        return [
            'min' => isset($range['min']) && $range['min'] !== '' ? (float) $range['min'] : null,
            'max' => isset($range['max']) && $range['max'] !== '' ? (float) $range['max'] : null,
        ];
    }

    /** Frozen copy of the figures shown when the report was generated. */
    public function snapshot(): ?array
    {
        return $this->metadata['snapshot'] ?? null;
    }
}
