<?php

namespace App\Http\Controllers\Staff;

use App\Nafasi\Models\StatusUpdate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StatusController
{
    public function home(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.providers');
        }

        if ($user->canDispatch()) {
            return redirect()->route('dispatch.board');
        }

        if ($user->isOfficer()) {
            return redirect()->route('missing.index');
        }

        return view('staff.status', ['provider' => $user->provider?->load('latestStatus')]);
    }

    public function report(Request $request)
    {
        $data = $request->validate(['status' => ['required', Rule::in(StatusUpdate::STATUSES)]]);

        // The provider always comes from the signed-in account, never from the request.
        $provider = $request->user()->provider;
        abort_unless($provider, 403);

        $provider->reportStatus($data['status']);

        return redirect()->route('staff.home')->with('done', 'Status sent.');
    }
}
