<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Measurement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'profilee_id', 'measurement_date', 'electrical_implant', 'exercised_this_morning',
        'height_cm', 'height_ft_in', 'weight_kg', 'waist_circumference', 'hip_circumference', 'waist_to_hip_ratio',
        'type_of_exercise', 'body_analyser_comments',
        'systolic_bp', 'diastolic_bp', 'heart_rate', 'mean_arterial_pressure',
        'blood_pressure_comments', 'bp_alert_triggered', 'patient_advised',
        'hba1c_mmol', 'hba1c_percent', 'cholesterol', 'hdl', 'chol_hdl_ratio',
        'triglycerides', 'ldl', 'ldl_hdl_ratio', 'cardiac_risk_assessment', 'clinical_measures_taken_by',
        'created_by', 'updated_by', 'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'measurement_date' => 'date',
            'electrical_implant' => 'boolean',
            'exercised_this_morning' => 'boolean',
            'bp_alert_triggered' => 'boolean',
            'patient_advised' => 'boolean',
        ];
    }

    public function profilee(): BelongsTo
    {
        return $this->belongsTo(Profilee::class);
    }
}
