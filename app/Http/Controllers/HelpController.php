<?php

namespace App\Http\Controllers;

use App\Nafasi\Alerts;
use App\Nafasi\Coordinate;
use App\Nafasi\Location;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Incident;
use App\Nafasi\NeedCatalogue;
use App\Nafasi\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/** "Send help to me". The numbers to call are always shown too: this is added on top of them, never instead. */
class HelpController
{
    public function __construct(private NeedCatalogue $catalogue) {}

    /** Step 1: tell the person exactly what will happen, and ask for the one thing needed: a number to call back. */
    public function start(Request $request)
    {
        abort_unless(Alerts::enabled(), 404);

        return $this->form($request->only('need', 'area_id', 'latitude', 'longitude'));
    }

    public function store(Request $request, Alerts $alerts)
    {
        abort_unless(Alerts::enabled(), 404);

        $data = $request->validate([
            'need' => ['required', Rule::in(config('nafasi.dispatch.needs'))],
            'phone' => 'required|string|max:30',
            'area_id' => 'nullable|integer',
            'latitude' => ['nullable', 'bail', 'required_with:longitude', Coordinate::latitude()],
            'longitude' => ['nullable', 'bail', 'required_with:latitude', Coordinate::longitude()],
            'landmark' => 'nullable|string|max:150',
        ]);

        $origin = $request->only('need', 'area_id', 'latitude', 'longitude');
        $phone = PhoneNumber::normalize($data['phone']);

        if (! $phone) {
            return $this->form($origin, ['phone' => __('ui.bad_phone')], 422);
        }

        $location = ! empty($data['area_id']) ? Location::inArea(Area::findOrFail($data['area_id']))
            : (($data['latitude'] ?? '') !== '' ? Location::at((float) $data['latitude'], (float) $data['longitude']) : null);

        if (! $location) {
            return redirect(page('need', ['need' => $data['need']]));
        }

        // Limits: one person cannot flood stations, and all callers together cannot burn the SMS budget.
        $keys = ['help-ip:'.sha1((string) $request->ip()) => [3, 3600], 'help-phone:'.sha1($phone) => [3, 3600], 'help-all' => [config('nafasi.alerts.max_requests_per_hour'), 3600]];

        foreach ($keys as $key => [$max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return response()->view('public.help-limited', ['lines' => $this->catalogue->lines($data['need'], null, true)], 429);
            }
        }

        foreach ($keys as $key => [, $decay]) {
            RateLimiter::hit($key, $decay);
        }

        $incident = $alerts->request($data['need'], $location, $phone, $data['landmark'] ?? null, ! empty($data['area_id']) ? (int) $data['area_id'] : null);

        return redirect(page('help.show', ['ref' => $incident->ref, 'token' => $incident->public_token]));
    }

    /** What the caller sees afterwards: who has been told, who is coming. No account, no cookie: the address is the key. */
    public function show(string $ref, string $token)
    {
        abort_unless(Alerts::enabled(), 404);

        $incident = Incident::with('alerts.provider')->where('ref', strtoupper($ref))->where('public_token', $token)->where('source', 'public')->firstOrFail();
        $stations = $incident->alerts->groupBy('provider_id')->map(function ($rows) {
            $answers = $rows->pluck('response')->filter();

            return ['provider' => $rows->first()->provider, 'state' => $answers->contains('yes') ? 'yes' : ($answers->contains('no') && $answers->count() === $rows->count() ? 'no' : 'waiting'), 'sent' => $rows->contains('sent', true)];
        })->values();

        return view('public.help-status', [
            'incident' => $incident, 'stations' => $stations, 'need' => $this->catalogue->get($incident->need),
            'lines' => $this->catalogue->lines($incident->need, $incident->area?->county, true),
        ]);
    }

    private function form(array $origin, array $errors = [], int $status = 200)
    {
        abort_unless(array_key_exists($origin['need'] ?? '', $this->catalogue->all()) && in_array($origin['need'], config('nafasi.dispatch.needs'), true), 404);

        return response()->view('public.help', ['origin' => $origin, 'need' => $this->catalogue->get($origin['need']), 'lines' => $this->catalogue->lines($origin['need']), 'problems' => $errors], $status);
    }
}
