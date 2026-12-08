<?php

namespace App\Http\Controllers\Staff;

use App\Models\User;
use App\Nafasi\Coordinate;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\StatusUpdate;
use App\Nafasi\StatusPhones;
use App\Nafasi\NeedCatalogue;
use App\Nafasi\Outcomes;
use App\Nafasi\ProviderRules;
use App\Nafasi\SearchCounter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController
{
    /** Changing any of these means the details must be checked again. */
    private const REVERIFY = ['type', 'county', 'latitude', 'longitude', 'phone', 'capabilities'];

    public function providers(Outcomes $outcomes)
    {
        $providers = Provider::with('latestStatus')->orderBy('county')->orderBy('name')->get();

        return view('staff.providers', [
            'providers' => $providers,
            'outcomes' => $outcomes->recent(),
            // Active listings the public cannot see yet: new ones, or ones that changed a critical detail.
            'waiting' => $providers->filter(fn ($p) => $p->is_active && ! $p->verified_on),
        ]);
    }

    public function create()
    {
        return $this->form(new Provider(['is_active' => true]));
    }

    public function edit(Provider $provider)
    {
        return $this->form($provider);
    }

    public function store(Request $request)
    {
        $provider = $this->save($request, new Provider);

        return redirect()->route('admin.providers.edit', $provider)->with('done', 'Saved. It stays hidden until you verify it.');
    }

    public function update(Request $request, Provider $provider)
    {
        $this->save($request, $provider);
        $message = $provider->verified_on ? 'Saved.' : 'Saved. Not shown to the public until verified.';

        return redirect()->route('admin.providers.edit', $provider)->with('done', $message);
    }

    public function verify(Provider $provider)
    {
        $provider->update(['verified_on' => now(config('nafasi.timezone'))->toDateString()]);

        return back()->with('done', 'Marked as verified today.');
    }

    public function unverify(Provider $provider)
    {
        $provider->update(['verified_on' => null]);

        return back()->with('done', 'Verification removed. Now hidden from the public.');
    }

    public function status(Request $request, Provider $provider)
    {
        $data = $request->validate(['status' => ['required', Rule::in(StatusUpdate::STATUSES)]]);
        $provider->reportStatus($data['status']);

        return back()->with('done', 'Status recorded.');
    }

    public function addUser(Request $request, Provider $provider)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users', 'role' => ['nullable', Rule::in(['provider', 'facility_admin', 'dispatcher'])]]);
        $role = $data['role'] ?? 'provider';
        unset($data['role']);
        $password = Str::password(16, symbols: false);

        (new User)->forceFill($data + ['password' => $password, 'role' => $role, 'provider_id' => $provider->id])->save();

        return back()->with('done', "Sign-in created for {$data['email']}.")->with('password', $password);
    }

    public function officers()
    {
        return view('staff.officers', ['officers' => User::where('role', 'officer')->orderBy('name')->get(), 'agencies' => config('nafasi.missing.agencies')]);
    }

    /** Creating the sign-in is the verification: only do it after checking the person's ID and agency. */
    public function addOfficer(Request $request)
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users', 'agency' => ['required', Rule::in(array_keys(config('nafasi.missing.agencies')))]]);
        $password = Str::password(16, symbols: false);

        (new User)->forceFill($data + ['password' => $password, 'role' => 'officer'])->save();

        return back()->with('done', "Officer sign-in created for {$data['email']}.")->with('password', $password);
    }

    public function resetUser(User $user)
    {
        abort_if($user->isAdmin(), 403);
        $password = Str::password(16, symbols: false);
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

        return back()->with('done', "New password for {$user->email}.")->with('password', $password);
    }

    public function removeUser(User $user)
    {
        abort_if($user->isAdmin(), 403);
        $user->delete();

        return back()->with('done', 'Sign-in removed.');
    }

    public function areas()
    {
        return view('staff.areas', ['areas' => Area::orderBy('county')->orderBy('name')->get()]);
    }

    public function storeArea(Request $request)
    {
        $data = $request->validate([
            'county' => 'required|string|max:60', 'name' => 'required|string|max:80',
            'latitude' => ['bail', 'required', Coordinate::latitude()], 'longitude' => ['bail', 'required', Coordinate::longitude()],
        ]);

        Area::updateOrCreate(['county' => $data['county'], 'name' => $data['name']], $data);

        return back()->with('done', 'Area saved.');
    }

    public function gaps(SearchCounter $counter, NeedCatalogue $catalogue)
    {
        return view('staff.gaps', ['gaps' => $counter->gaps(), 'needs' => $catalogue->all(), 'areas' => Area::all()->keyBy('id')]);
    }

    private function form(Provider $provider)
    {
        return view('staff.provider', [
            'provider' => $provider,
            'areas' => Area::orderBy('county')->orderBy('name')->get(),
            'others' => Provider::whereKeyNot($provider->id ?? 0)->orderBy('name')->get(),
            'covered' => $provider->exists ? $provider->coverageAreas->pluck('id')->all() : [],
            'senders' => $provider->exists ? $provider->statusSenders->pluck('phone')->implode(', ') : '',
            'users' => $provider->exists ? User::where('provider_id', $provider->id)->orderBy('email')->get() : collect(),
        ]);
    }

    private function save(Request $request, Provider $provider): Provider
    {
        $rules = ProviderRules::rules();
        unset($rules['verified_on']); // only the verify button sets it
        $rules['code'][] = Rule::unique('nf_providers', 'code')->ignore($provider->id);
        $rules += [
            'payment' => 'nullable|string|max:100',
            'covers' => 'nullable|array',
            'covers.*' => 'integer|exists:nf_areas,id',
            'overflow_provider_id' => ['nullable', 'integer', 'exists:nf_providers,id', Rule::notIn(array_filter([$provider->id]))],
        ];

        $data = $request->validate($rules);

        $phones = StatusPhones::parse($request->input('status_phones'), $provider->id);

        $open24 = $request->boolean('open_24h');

        $provider->fill([
            'code' => $data['code'], 'name' => $data['name'], 'type' => $data['type'], 'county' => $data['county'],
            'latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude'],
            'phone' => $data['phone'], 'landmark' => $data['landmark'] ?? null,
            'capabilities' => array_values($data['capabilities']),
            'does_not_handle' => array_values($data['does_not_handle'] ?? []),
            'payment' => array_values(array_filter(array_map('trim', preg_split('/[|,]/', $data['payment'] ?? '')))),
            'open_24h' => $open24,
            'opens_at' => $open24 ? null : ($data['opens_at'] ?? null),
            'closes_at' => $open24 ? null : ($data['closes_at'] ?? null),
            'is_active' => $request->boolean('is_active'),
            'overflow_provider_id' => $data['overflow_provider_id'] ?? null,
        ]);

        if ($provider->exists && $provider->isDirty(self::REVERIFY)) {
            $provider->verified_on = null;
        }

        DB::transaction(function () use ($provider, $data, $phones) {
            $provider->save();
            $provider->coverageAreas()->sync($data['covers'] ?? []);
            $provider->statusSenders()->delete();
            foreach ($phones as $phone) {
                $provider->statusSenders()->create(['phone' => $phone]);
            }
        });

        return $provider;
    }
}
