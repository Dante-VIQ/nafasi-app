<?php

namespace App\Http\Controllers;

use App\Nafasi\Dispatch;
use App\Nafasi\Models\Unit;
use RuntimeException;

/**
 * The crew's own page, reached by a private link. No account, no cookie.
 * It shows where to go and one big button for the next step, so a driver can say "I am free".
 */
class CrewController
{
    private const BUTTON = [
        Unit::ASSIGNED => ['en_route', 'I am on my way'],
        Unit::EN_ROUTE => ['on_scene', 'I have arrived'],
        Unit::ON_SCENE => ['transporting', 'Taking the patient to hospital'],
        Unit::TRANSPORTING => ['at_hospital', 'Arrived at the hospital'],
    ];

    public function __construct(private Dispatch $dispatch) {}

    public function show(string $token, ?string $problem = null)
    {
        $unit = $this->unit($token);
        $incident = $unit->incident?->load('area', 'destination');
        $button = self::BUTTON[$unit->status] ?? null;

        // Fire engines and police vehicles do not transport: after the scene they are simply done.
        if ($unit->status === Unit::ON_SCENE && $unit->kind !== 'ambulance') {
            $button = null;
        }

        return response()->view('public.crew', ['unit' => $unit, 'incident' => $incident, 'button' => $button, 'problem' => $problem]);
    }

    public function step(string $token)
    {
        $unit = $this->unit($token);
        $button = self::BUTTON[$unit->status] ?? null;

        try {
            $button && $this->dispatch->advance($unit, $button[0], null);
        } catch (RuntimeException $e) {
            return $this->show($token, $e->getMessage());
        }

        return redirect()->route('crew.show', $token);
    }

    public function free(string $token)
    {
        $unit = $this->unit($token);

        if ($unit->status !== Unit::OUT) {
            $this->dispatch->release($unit, null);
        }

        return redirect()->route('crew.show', $token);
    }

    private function unit(string $token): Unit
    {
        abort_unless(config('nafasi.crew.enabled'), 404);

        return Unit::with('provider')->where('crew_token', $token)->where('is_active', true)->firstOrFail();
    }
}
