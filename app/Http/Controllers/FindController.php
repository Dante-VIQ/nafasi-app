<?php

namespace App\Http\Controllers;

use App\Nafasi\Coordinate;
use App\Nafasi\Location;
use App\Nafasi\Matcher;
use App\Nafasi\Models\Area;
use App\Nafasi\NeedCatalogue;
use App\Nafasi\SearchCounter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * The public side. The one rule: a phone number must reach the screen even
 * when the database or anything else is broken.
 */
class FindController
{
    public function __construct(private NeedCatalogue $catalogue) {}

    public function home()
    {
        return view('public.home');
    }

    public function poster()
    {
        $url = rtrim((string) config('app.url'), '/');
        $code = (string) config('nafasi.ussd.code');

        return view('public.poster', [
            'url' => $url,
            'display' => preg_replace('#^https?://#', '', $url),
            'ussd' => preg_match('/^\*\d+(\*\d+)*#$/', $code) ? $code : null,
        ]);
    }

    public function offline()
    {
        return view('public.offline', ['needs' => $this->catalogue->all()]);
    }

    public function service(string $service)
    {
        $needs = array_filter($this->catalogue->all(), fn ($n) => $n['service'] === $service);

        return view('public.service', compact('service', 'needs'));
    }

    public function where(string $need)
    {
        $details = $this->need($need);

        try {
            $areas = Area::orderBy('county')->orderBy('name')->get()->groupBy('county');
        } catch (Throwable $e) {
            report($e);
            $areas = collect();
        }

        return view('public.where', ['key' => $need, 'need' => $details, 'areas' => $areas, 'lines' => $this->catalogue->lines($need)]);
    }

    public function inArea(Request $request, Matcher $matcher, string $need, string $area)
    {
        return $this->results($request, $matcher, $need, fn () => Location::inArea(Area::findOrFail($area)), ['area_id' => $area]);
    }

    public function near(Request $request, Matcher $matcher, string $need)
    {
        $point = validator($request->only('latitude', 'longitude'), [
            'latitude' => ['bail', 'required', Coordinate::latitude()],
            'longitude' => ['bail', 'required', Coordinate::longitude()],
        ]);

        if ($point->fails()) {
            return redirect(page('need', ['need' => $need]));
        }

        return $this->results($request, $matcher, $need, fn () => Location::at((float) $request->input('latitude'), (float) $request->input('longitude')),
            ['latitude' => round((float) $request->input('latitude'), 4), 'longitude' => round((float) $request->input('longitude'), 4)]);
    }

    private function results(Request $request, Matcher $matcher, string $key, callable $locate, array $origin = [])
    {
        $need = $this->need($key);

        try {
            $location = $locate();
            $result = $matcher->find($key, $location);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            abort(404);
        } catch (Throwable $e) {
            report($e);

            return response()->view('public.results', [
                'key' => $key, 'need' => $need, 'failed' => true, 'matches' => [], 'widened' => false,
                'lines' => $this->catalogue->lines($key, null, true),
            ], 503);
        }

        // Counting must never delay or block an answer. The limit only stops inflated tallies.
        rescue(fn () => RateLimiter::attempt('count:'.sha1((string) $request->ip()), 30,
            fn () => app(SearchCounter::class)->record($key, $location, $result['matches'] !== [])));

        return view('public.results', ['key' => $key, 'need' => $need, 'failed' => false, 'origin' => $origin + ['need' => $key]] + $result);
    }

    private function need(string $key): array
    {
        abort_unless(array_key_exists($key, $this->catalogue->all()), 404);

        return $this->catalogue->get($key);
    }
}
