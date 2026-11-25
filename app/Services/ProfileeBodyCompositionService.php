<?php

namespace App\Services;

use App\Models\BodyComposition;
use App\Models\BodyCompositionSegmental;
use App\Models\Profilee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileeBodyCompositionService
{
    /**
     * Persist a body composition measurement. Age comes from the Profilee DOB and every derived
     * metric is recomputed server-side, so submitted values for those fields are ignored.
     *
     * @param  array<string, mixed>  $data  validated input
     */
    public function save(Profilee $profilee, array $data, ?BodyComposition $existing = null): BodyComposition
    {
        $date = Carbon::parse($data['measurement_date']);
        $age = BodyCompositionCalculator::age($profilee->dob, $date);
        $derived = BodyCompositionCalculator::calculate($data, $age);

        $inputs = collect($data)->only(BodyComposition::INPUT_FIELDS)
            ->map(fn ($v) => $v === '' ? null : $v)->all();

        // Device kJ is derived when kcal is supplied and kJ is not.
        $attributes = array_merge($inputs, $derived, [
            'profilee_id' => $profilee->id,
            'measurement_date' => $date->toDateString(),
        ]);

        return DB::transaction(function () use ($attributes, $data, $existing) {
            $audit = $existing ? ['updated_by' => Auth::id()] : ['created_by' => Auth::id()];

            if ($existing) {
                $existing->update($attributes + $audit);
                $record = $existing;
            } else {
                $record = BodyComposition::create($attributes + $audit);
            }

            $segmental = collect($data)
                ->only(array_merge(['physique_rating'], BodyCompositionSegmental::segmentColumns(entryOnly: true)))
                ->map(fn ($v) => $v === '' ? null : $v)->all();

            $record->segmental()->updateOrCreate(['body_composition_id' => $record->id], $segmental);

            return $record->load('segmental');
        });
    }

    public function delete(BodyComposition $record): void
    {
        $record->deleted_by = Auth::id();
        $record->save();
        $record->delete();
    }
}
