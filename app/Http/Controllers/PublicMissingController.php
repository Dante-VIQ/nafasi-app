<?php

namespace App\Http\Controllers;

use App\Nafasi\Missing;
use App\Nafasi\Models\MissingCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/** What anyone can see: active alerts issued by an officer, and a way to report a sighting without giving a name. */
class PublicMissingController
{
    public function index()
    {
        abort_unless(Missing::enabled(), 404);

        return view('public.missing-index', ['cases' => MissingCase::where('status', 'active')->latest('created_at')->get()]);
    }

    public function show(string $ref)
    {
        return view('public.missing-show', ['case' => $this->active($ref), 'sent' => request()->query('sent') === '1']);
    }

    public function photo(string $ref, string $which)
    {
        $case = $this->active($ref);
        $path = $which === 'child' ? $case->photo_path : ($case->person_authorised ? $case->person_photo_path : null);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response(Storage::disk('local')->get($path), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=300', 'X-Robots-Tag' => 'noindex']);
    }

    public function sighting(Request $request, string $ref)
    {
        $case = $this->active($ref);
        // No session on public pages, so a bad form is shown again directly instead of redirecting back.
        $validator = Validator::make($request->all(), ['place' => 'required|string|max:150', 'seen_when' => 'nullable|string|max:60', 'note' => 'nullable|string|max:300']);

        if ($validator->fails()) {
            return response()->view('public.missing-show', ['case' => $case, 'sent' => false, 'invalid' => true], 422);
        }

        $data = $validator->validated();

        // The limits live in the cache under a hash and expire in an hour. Nothing about the sender reaches the database.
        $keys = ['missing-ip:'.sha1((string) $request->ip()) => 10, 'missing-case:'.$case->id => 200];

        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return response()->view('public.missing-show', ['case' => $case, 'sent' => false, 'limited' => true], 429);
            }
        }

        foreach (array_keys($keys) as $key) {
            RateLimiter::hit($key, 3600);
        }

        app(Missing::class)->sighting($case, $data);

        return redirect(page('missing.public.show', ['ref' => $case->ref, 'sent' => 1]));
    }

    private function active(string $ref): MissingCase
    {
        abort_unless(Missing::enabled(), 404);

        return MissingCase::where('ref', strtoupper($ref))->where('status', 'active')->where('expires_at', '>', now())->firstOrFail();
    }
}
