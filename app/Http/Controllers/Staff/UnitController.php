<?php

namespace App\Http\Controllers\Staff;

use App\Nafasi\Models\Provider;
use App\Nafasi\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController
{
    public function create()
    {
        return $this->form(new Unit(['is_active' => true]));
    }

    public function edit(Unit $unit)
    {
        return $this->form($unit);
    }

    public function store(Request $request)
    {
        $unit = new Unit;
        $this->save($request, $unit);

        return redirect()->route('dispatch.units')->with('done', 'Unit added.');
    }

    public function update(Request $request, Unit $unit)
    {
        $this->save($request, $unit);

        return redirect()->route('dispatch.units')->with('done', 'Saved.');
    }

    public function destroy(Unit $unit)
    {
        abort_if($unit->current_incident_id, 422, 'Release the unit from its incident first.');
        $unit->delete();

        return redirect()->route('dispatch.units')->with('done', 'Unit removed.');
    }

    private function form(Unit $unit)
    {
        return view('staff.dispatch.unit-form', ['unit' => $unit, 'providers' => Provider::orderBy('name')->get()]);
    }

    private function save(Request $request, Unit $unit): void
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('nf_units', 'code')->ignore($unit->id)],
            'name' => 'required|string|max:80',
            'kind' => ['required', Rule::in(Unit::KINDS)],
            'provider_id' => 'nullable|integer|exists:nf_providers,id',
            'phone' => ['required', 'regex:/^\+?[0-9 ]{3,20}$/'],
        ]);

        $unit->fill($data + ['is_active' => $request->boolean('is_active')])->save();
    }
}
