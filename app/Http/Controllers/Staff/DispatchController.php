<?php

namespace App\Http\Controllers\Staff;

use App\Nafasi\Coordinate;
use App\Nafasi\Dispatch;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Incident;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class DispatchController
{
    public function __construct(private Dispatch $dispatch) {}

    public function board()
    {
        $priority = array_flip(Incident::PRIORITIES);
        $incidents = Incident::with('units', 'area', 'alerts')->whereIn('status', ['open', 'dispatched'])->get()
            ->sortBy(fn ($i) => [$priority[$i->priority], $i->created_at])->values();

        return view('staff.dispatch.board', [
            'incidents' => $incidents,
            'units' => Unit::with('provider')->orderBy('kind')->orderBy('name')->get(),
            'needs' => app(\App\Nafasi\NeedCatalogue::class)->all(),
        ]);
    }

    public function create()
    {
        return view('staff.dispatch.create', ['needs' => $this->dispatch->needs(), 'areas' => Area::orderBy('county')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'need' => ['required', Rule::in(config('nafasi.dispatch.needs'))],
            'priority' => ['required', Rule::in(Incident::PRIORITIES)],
            'area_id' => 'nullable|integer|exists:nf_areas,id',
            'latitude' => ['nullable', 'bail', 'required_with:longitude', Coordinate::latitude()],
            'longitude' => ['nullable', 'bail', 'required_with:latitude', Coordinate::longitude()],
            'landmark' => 'nullable|string|max:150',
        ]);

        if (empty($data['area_id']) && ($data['latitude'] ?? '') === '') {
            return back()->withInput()->withErrors(['area_id' => 'Choose the area, or give the coordinates.']);
        }

        $incident = $this->dispatch->open([
            'need' => $data['need'], 'priority' => $data['priority'], 'area_id' => $data['area_id'] ?? null,
            'latitude' => ($data['latitude'] ?? '') === '' ? null : (float) $data['latitude'],
            'longitude' => ($data['longitude'] ?? '') === '' ? null : (float) $data['longitude'],
            'landmark' => $data['landmark'] ?? null,
        ], $request->user()->id);

        return redirect()->route('dispatch.show', $incident);
    }

    public function show(Incident $incident)
    {
        $incident->load('area', 'destination', 'events.unit', 'events.provider', 'units.provider', 'alerts.provider');

        return view('staff.dispatch.show', [
            'incident' => $incident,
            'needs' => app(\App\Nafasi\NeedCatalogue::class)->all(),
            'candidates' => $incident->isActive() ? $this->dispatch->candidates($incident) : [],
            'destinations' => $incident->isActive() ? $this->dispatch->destinations($incident) : [],
            'next' => Dispatch::NEXT,
        ]);
    }

    public function assign(Request $request, Incident $incident, Unit $unit)
    {
        return $this->attempt(fn () => $this->dispatch->assign($incident, $unit, $request->user()->id), "{$unit->name} assigned. Call the crew now.");
    }

    public function advance(Request $request, Unit $unit)
    {
        $to = $request->validate(['to' => ['required', Rule::in(Unit::STATUSES)]])['to'];

        return $this->attempt(fn () => $this->dispatch->advance($unit, $to, $request->user()->id), 'Updated.');
    }

    public function release(Request $request, Unit $unit)
    {
        return $this->attempt(fn () => $this->dispatch->release($unit, $request->user()->id), "{$unit->name} is free.");
    }

    public function outOfService(Request $request, Unit $unit)
    {
        $out = $request->boolean('out');

        return $this->attempt(fn () => $this->dispatch->setOutOfService($unit, $out), $out ? "{$unit->name} is out of service." : "{$unit->name} is back in service.");
    }

    public function destination(Request $request, Incident $incident)
    {
        $id = $request->validate(['provider_id' => 'nullable|integer|exists:nf_providers,id'])['provider_id'] ?? null;

        return $this->attempt(fn () => $this->dispatch->setDestination($incident, $id, $request->user()->id), 'Destination set. Call them so they expect the patient.');
    }

    public function finish(Request $request, Incident $incident)
    {
        $cancel = $request->boolean('cancel');

        return $this->attempt(fn () => $this->dispatch->finish($incident, $cancel, $request->user()->id), $cancel ? 'Cancelled.' : 'Closed.');
    }

    public function units()
    {
        return view('staff.dispatch.units', ['units' => Unit::with('provider', 'incident')->orderBy('kind')->orderBy('name')->get()]);
    }

    public function times()
    {
        return view('staff.dispatch.times', ['t' => $this->dispatch->timings()]);
    }

    private function attempt(callable $action, string $done)
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            return back()->withErrors(['dispatch' => $e->getMessage()]);
        }

        return back()->with('done', $done);
    }
}
