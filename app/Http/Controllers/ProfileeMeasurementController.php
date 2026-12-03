<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileeMeasurementRequest;
use App\Models\Measurement;
use App\Models\Profilee;
use App\Services\ProfileeMeasurementService;

class ProfileeMeasurementController extends Controller
{
    public function store(ProfileeMeasurementRequest $request, Profilee $profilee, ProfileeMeasurementService $service)
    {
        $this->guardWorkflow($profilee);

        $service->save($profilee, $request->validated());

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'body-composition'])
            ->with('success', 'Measurement saved. Height and weight carry over to Body Composition.');
    }

    public function update(ProfileeMeasurementRequest $request, Profilee $profilee, Measurement $measurement, ProfileeMeasurementService $service)
    {
        $this->guardWorkflow($profilee);

        $service->save($profilee, $request->validated(), $measurement);

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'measurement', 'measurement' => $measurement->id])
            ->with('success', 'Measurement updated.');
    }

    public function destroy(Profilee $profilee, Measurement $measurement, ProfileeMeasurementService $service)
    {
        $service->delete($measurement);

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'measurement'])
            ->with('success', 'Measurement record deleted.');
    }

    /** All four questionnaires must be completed before Measurement. */
    private function guardWorkflow(Profilee $profilee): void
    {
        abort_unless($profilee->questionnairesComplete(), 403, 'Complete all questionnaires before Measurement.');
    }
}
