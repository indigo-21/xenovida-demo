<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionnaireResponse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'profilee_id',
        'type',
        'answers',
        'scores',
        'completed_at',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'scores' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function profilee(): BelongsTo
    {
        return $this->belongsTo(Profilee::class);
    }
}
