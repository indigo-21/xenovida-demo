<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit record of one Essential+ Report request: what was sent, what came back, and the PDF.
 * Never stores the API key or request headers.
 */
class EssentialReport extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const TYPE = 'Essential+';

    protected $fillable = [
        'profilee_id', 'profilee_report_id', 'report_reference', 'report_type', 'patient_reference', 'measurement_date',
        'request_payload', 'response_payload', 'warnings', 'errors', 'mapping_notes', 'http_status',
        'pdf_path', 'status', 'error_message', 'generated_at', 'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'measurement_date' => 'date',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'warnings' => 'array',
            'errors' => 'array',
            'mapping_notes' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function profilee(): BelongsTo
    {
        return $this->belongsTo(Profilee::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function isSuccess(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function hasDocument(): bool
    {
        return $this->isSuccess() && filled($this->pdf_path);
    }

    public function downloadName(): string
    {
        $slug = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $this->patient_reference);

        return "essential-report-{$slug}-".($this->measurement_date?->toDateString() ?? $this->id).'.pdf';
    }
}
