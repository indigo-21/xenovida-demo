<?php

namespace App\Http\Controllers;

use App\Models\Profilee;
use App\Services\QuestionnaireService;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use Illuminate\Http\Request;

class ProfileeQuestionnaireController extends Controller
{
    public function store(Request $request, Profilee $profilee, string $type, QuestionnaireService $service)
    {
        abort_unless(array_key_exists($type, QuestionnaireDefinitions::TYPES), 404);

        $service->save($profilee, $type, $request);

        $status = $profilee->questionnaireStatus();
        $label = QuestionnaireDefinitions::TYPES[$type];

        // Move on to the next outstanding questionnaire, then to Body Composition.
        $next = collect($status)->filter(fn ($done) => ! $done)->keys()->first();

        if ($next) {
            return redirect()
                ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'questionnaires', 'q' => $next])
                ->with('success', "{$label} saved.");
        }

        return redirect()
            ->route('profilee.show', ['profilee' => $profilee, 'tab' => 'body-composition'])
            ->with('success', "{$label} saved. All questionnaires are complete. Continue with Body Composition.");
    }
}
