<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileeReportSection extends Model
{
    protected $fillable = ['profilee_report_id', 'section', 'clinician_notes', 'recommendations', 'additional_commentary'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ProfileeReport::class, 'profilee_report_id');
    }

    public function isEmpty(): bool
    {
        return blank($this->clinician_notes) && blank($this->recommendations) && blank($this->additional_commentary);
    }
}
