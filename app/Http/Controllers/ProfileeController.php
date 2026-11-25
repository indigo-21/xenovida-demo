<?php

namespace App\Http\Controllers;

use App\Models\Profilee;
use App\Services\ProfileeAssessmentService;
use App\Services\ProfileeServices;
use Illuminate\Http\Request;

class ProfileeController extends Controller
{
    public function __construct(ProfileeServices $profileeServices) {}

    public function getTableData()
    {
        return [
            'profilees' => Profilee::all(),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('pages.profilee.index', $this->getTableData());
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pages.profilee.form');
    }

    /**
     * Store a newly created resource in storage. The next step of the journey is the questionnaires.
     */
    public function store(Request $request, ProfileeServices $profileeServices)
    {
        $result = $profileeServices->upsert($request);

        return redirect()
            ->route('profilee.show', ['profilee' => $result['profilee'], 'tab' => 'questionnaires'])
            ->with('success', 'New Profilee created successfully. Continue with the questionnaires.');
    }

    /**
     * Display the profilee with its assessment workflow tabs.
     */
    public function show(Request $request, Profilee $profilee, ProfileeAssessmentService $assessment)
    {
        return view('pages.profilee.show', $assessment->viewData($profilee, $request));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Profilee $profilee)
    {
        return view('pages.profilee.form', ['profilee' => $profilee]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Profilee $profilee, ProfileeServices $profileeServices)
    {
        $fullname = $request->firstname.' '.$request->lastname;

        $profileeServices->upsert($request, $profilee->id);

        return redirect()
            ->route('profilee.show', $profilee)
            ->with('success', "$fullname updated successfully");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Profilee $profilee)
    {
        $fullname = $profilee->firstname.' '.$profilee->lastname;

        $profilee->deleted_by = auth()->id();
        $profilee->save();
        $profilee->delete();

        if (request()->expectsJson()) {
            return response()->json(['error' => false, 'message' => "$fullname deleted successfully"]);
        }

        return redirect()
            ->route('profilee.index')
            ->with('success', "$fullname deleted successfully");
    }
}
