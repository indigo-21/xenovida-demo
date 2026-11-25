<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileeAnthropometricRequest;
use App\Models\Anthropometric;
use App\Models\Profilee;
use App\Services\ProfileeAnthropometricService;

class ProfileeAnthropometricController extends Controller
{
    public function store(ProfileeAnthropometricRequest $request, Profilee $profilee, ProfileeAnthropometricService $service)
    {
        $this->guardWorkflow($profilee);

        $service->save($profilee, $request->validated());

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'results'])
            ->with('success', 'Anthropometrics saved. Results & Reports are ready.');
    }

    public function update(ProfileeAnthropometricRequest $request, Profilee $profilee, Anthropometric $anthropometric, ProfileeAnthropometricService $service)
    {
        $this->guardWorkflow($profilee);

        $service->save($profilee, $request->validated(), $anthropometric);

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'anthropometrics', 'anthro' => $anthropometric->id])
            ->with('success', 'Anthropometrics updated.');
    }

    public function destroy(Profilee $profilee, Anthropometric $anthropometric, ProfileeAnthropometricService $service)
    {
        $service->delete($anthropometric);

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'anthropometrics'])
            ->with('success', 'Anthropometric record deleted.');
    }

    /** Questionnaires and at least one Body Composition must exist first. */
    private function guardWorkflow(Profilee $profilee): void
    {
        abort_unless(
            $profilee->questionnairesComplete() && $profilee->hasBodyComposition(),
            403,
            'Complete the questionnaires and Body Composition before Anthropometrics.'
        );
    }
}
