<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileeReportSummary extends Model
{
    protected $fillable = ['profilee_report_id', 'sort_order', 'summary_text'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ProfileeReport::class, 'profilee_report_id');
    }
}
