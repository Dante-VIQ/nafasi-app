<?php

namespace App\Http\Controllers\Staff;

use App\Nafasi\Missing;
use App\Nafasi\Models\MissingCase;
use App\Nafasi\Models\Sighting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Officers only, and each officer sees only the alerts they issued. */
class MissingController
{
    public function index(Request $request)
    {
        $cases = MissingCase::where('user_id', $request->user()->id)->withCount('sightings')->latest('created_at')->get();

        return view('staff.missing.index', ['cases' => $cases]);
    }

    public function create()
    {
        return view('staff.missing.form');
    }

    public function store(Request $request, Missing $missing)
    {
        $data = $request->validate([
            'authority' => 'accepted',
            'child_name' => 'required|string|max:100',
            'age' => 'nullable|integer|between:0,17',
            'description' => 'nullable|string|max:600',
            'last_seen_place' => 'required|string|max:150',
            'last_seen_at' => 'nullable|date|before_or_equal:now',
            'contact_phone' => ['required', 'regex:/^[0-9+() -]{7,20}$/'],
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:'.config('nafasi.missing.photo_kb'),
            'person_authorised' => 'nullable|boolean',
            'person_description' => 'nullable|string|max:400',
            'person_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:'.config('nafasi.missing.photo_kb'),
        ]);

        // A picture or description of a person police want to speak to is published only when the officer says it is authorised.
        if (! $request->boolean('person_authorised') && ($request->hasFile('person_photo') || filled($request->input('person_description')))) {
            return back()->withInput()->withErrors(['person_authorised' => 'Tick the box to confirm publishing this person\'s details is authorised, or remove them.']);
        }

        $case = $missing->issue($request->user(), $data + ['person_authorised' => $request->boolean('person_authorised')], $request->file('photo'), $request->file('person_photo'));

        return redirect()->route('missing.show', $case)->with('done', 'Alert is live.');
    }

    public function show(Request $request, MissingCase $case)
    {
        $this->own($request, $case);

        return view('staff.missing.show', ['case' => $case->load('sightings')]);
    }

    public function extend(Request $request, MissingCase $case, Missing $missing)
    {
        $this->own($request, $case);

        return back()->with('done', $missing->extend($case) ? 'Extended by 7 days.' : 'This alert cannot be extended further.');
    }

    public function close(Request $request, MissingCase $case, Missing $missing)
    {
        $this->own($request, $case);
        $data = $request->validate(['outcome' => ['required', Rule::in(['found', 'closed'])]]);

        if ($case->isActive()) {
            $missing->close($case, $data['outcome']);
        }

        return redirect()->route('missing.index')->with('done', 'Alert closed. Photos, names and sightings have been deleted.');
    }

    public function deleteSighting(Request $request, MissingCase $case, Sighting $sighting)
    {
        $this->own($request, $case);
        abort_unless($sighting->case_id === $case->id, 404);
        $sighting->delete();

        return back()->with('done', 'Report deleted.');
    }

    private function own(Request $request, MissingCase $case): void
    {
        abort_unless($case->user_id === $request->user()->id, 404);
    }
}
