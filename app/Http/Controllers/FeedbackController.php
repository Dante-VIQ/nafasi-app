<?php

namespace App\Http\Controllers;

use App\Nafasi\Models\Provider;
use App\Nafasi\Outcomes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class FeedbackController
{
    public function store(Request $request, Outcomes $outcomes)
    {
        $data = $request->validate(['provider' => 'required|integer', 'outcome' => 'required|in:'.implode(',', Outcomes::ALL)]);

        // The same thank-you whatever happens, so the form reveals nothing and cannot be probed.
        rescue(function () use ($request, $data, $outcomes) {
            if (Provider::whereKey($data['provider'])->exists()
                && RateLimiter::attempt('feedback:'.sha1((string) $request->ip()), 20, fn () => true, 3600)) {
                $outcomes->record((int) $data['provider'], $data['outcome']);
            }
        });

        return view('public.thanks');
    }
}
