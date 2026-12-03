<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileeBodyCompositionRequest;
use App\Models\BodyComposition;
use App\Models\Profilee;
use App\Services\ProfileeBodyCompositionService;

class ProfileeBodyCompositionController extends Controller
{
    public function store(ProfileeBodyCompositionRequest $request, Profilee $profilee, ProfileeBodyCompositionService $service)
    {
        $this->guardWorkflow($profilee);

        $service->save($profilee, $request->validated());

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'results'])
            ->with('success', 'Body composition saved. Results & Reports are ready.');
    }

    public function update(ProfileeBodyCompositionRequest $request, Profilee $profilee, BodyComposition $bodyComposition, ProfileeBodyCompositionService $service)
    {
        $this->guardWorkflow($profilee);

        $service->save($profilee, $request->validated(), $bodyComposition);

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'body-composition', 'bc' => $bodyComposition->id])
            ->with('success', 'Body composition updated.');
    }

    public function destroy(Profilee $profilee, BodyComposition $bodyComposition, ProfileeBodyCompositionService $service)
    {
        $service->delete($bodyComposition);

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'body-composition'])
            ->with('success', 'Body composition record deleted.');
    }

    /** Questionnaires and at least one Measurement (height, weight) must exist first. */
    private function guardWorkflow(Profilee $profilee): void
    {
        abort_unless(
            $profilee->questionnairesComplete() && $profilee->hasMeasurements(),
            403,
            'Complete the questionnaires and Measurement before Body Composition.'
        );
    }
}
