<?php

namespace App\Http\Controllers\Staff;

use App\Models\User;
use App\Nafasi\Models\Provider;
use App\Nafasi\ProviderRules;
use App\Nafasi\StatusPhones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What a facility's own administrator may do: keep their details current and manage their own staff.
 * The facility always comes from the signed-in account, never from the request.
 * Name, code, county, type, public visibility, areas and verification stay with Nafasi's administrator.
 */
class FacilityController
{
    private const MAX_STAFF = 10;

    private const OWN_FIELDS = ['latitude', 'longitude', 'phone', 'landmark', 'capabilities', 'capabilities.*', 'does_not_handle', 'does_not_handle.*', 'open_24h', 'opens_at', 'closes_at'];

    /** Changing any of these means Nafasi must check the details again before the public sees them. */
    private const REVERIFY = ['latitude', 'longitude', 'phone', 'capabilities'];

    public function edit(Request $request)
    {
        $provider = $request->user()->provider;

        return view('staff.facility', [
            'provider' => $provider,
            'users' => User::where('provider_id', $provider->id)->orderBy('role')->orderBy('email')->get(),
            'senders' => $provider->statusSenders()->pluck('phone')->implode(', '),
        ]);
    }

    public function update(Request $request)
    {
        $provider = $request->user()->provider;
        $rules = array_intersect_key(ProviderRules::rules(), array_flip(self::OWN_FIELDS)) + ['payment' => 'nullable|string|max:100'];
        $data = $request->validate($rules);
        $phones = StatusPhones::parse($request->input('status_phones'), $provider->id);
        $open24 = $request->boolean('open_24h');

        $provider->fill([
            'latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude'],
            'phone' => $data['phone'], 'landmark' => $data['landmark'] ?? null,
            'capabilities' => array_values($data['capabilities']),
            'does_not_handle' => array_values($data['does_not_handle'] ?? []),
            'payment' => array_values(array_filter(array_map('trim', preg_split('/[|,]/', $data['payment'] ?? '')))),
            'open_24h' => $open24,
            'opens_at' => $open24 ? null : ($data['opens_at'] ?? null),
            'closes_at' => $open24 ? null : ($data['closes_at'] ?? null),
        ]);

        $needsCheck = $provider->verified_on && $provider->isDirty(self::REVERIFY);

        if ($needsCheck) {
            $provider->verified_on = null;
        }

        DB::transaction(function () use ($provider, $phones) {
            $provider->save();
            $provider->statusSenders()->delete();
            foreach ($phones as $phone) {
                $provider->statusSenders()->create(['phone' => $phone]);
            }
        });

        return redirect()->route('facility.edit')->with('done', $needsCheck
            ? 'Saved. You changed the phone, location or abilities, so Nafasi will check them before the public sees your listing again.'
            : 'Saved.');
    }

    public function addUser(Request $request)
    {
        $provider = $request->user()->provider;
        abort_if(User::where('provider_id', $provider->id)->count() >= self::MAX_STAFF, 422, 'Staff limit reached.');

        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users']);
        $password = Str::password(16, symbols: false);

        // Always an ordinary staff sign-in; nothing in the request can choose the role or the facility.
        (new User)->forceFill($data + ['password' => $password, 'role' => 'provider', 'provider_id' => $provider->id])->save();

        return back()->with('done', "Sign-in created for {$data['email']}.")->with('password', $password);
    }

    public function resetUser(Request $request, User $user)
    {
        $this->ownStaff($request, $user);
        $password = Str::password(16, symbols: false);
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        return back()->with('done', "New password for {$user->email}.")->with('password', $password);
    }

    public function removeUser(Request $request, User $user)
    {
        $this->ownStaff($request, $user);
        $user->delete();

        return back()->with('done', 'Sign-in removed.');
    }

    private function ownStaff(Request $request, User $user): void
    {
        abort_unless($user->provider_id === $request->user()->provider_id && $user->role === 'provider', 403);
    }
}
