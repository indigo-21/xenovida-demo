<?php

namespace App\Services;

use App\Models\Anthropometric;
use App\Models\Profilee;
use Illuminate\Support\Facades\Auth;

class ProfileeAnthropometricService
{
    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function save(Profilee $profilee, array $data, ?Anthropometric $existing = null): Anthropometric
    {
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);

        // cm and ft/in stay in sync: ft/in fills cm when cm was left empty.
        if (empty($data['height_cm']) && ! empty($data['height_ft_in'])) {
            $data['height_cm'] = AnthropometricCalculator::ftInToCm($data['height_ft_in']);
        }

        $derived = AnthropometricCalculator::calculate($data, $profilee->assessmentGender());

        $attributes = array_merge($data, $derived, ['profilee_id' => $profilee->id]);

        // HbA1c % is stored exactly as submitted (the form fills it from mmol/mol).
        $attributes['hba1c_percent'] = $data['hba1c_percent'] ?? null;

        if ($existing) {
            $existing->update($attributes + ['updated_by' => Auth::id()]);

            return $existing;
        }

        return Anthropometric::create($attributes + ['created_by' => Auth::id()]);
    }

    public function delete(Anthropometric $record): void
    {
        $record->deleted_by = Auth::id();
        $record->save();
        $record->delete();
    }
}
