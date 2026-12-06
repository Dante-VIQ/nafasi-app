<?php

namespace App\Nafasi;

use App\Nafasi\Models\Area;
use Throwable;

/**
 * The phone-keypad version. Stateless: everything needed is in the dialled text
 * (for example "1*2*3"), so nothing about the caller is stored, and the caller's
 * phone number is never even read.
 */
class Ussd
{
    private const LIMIT = 180;

    private const PAGE = 5;

    private const SERVICES = ['1' => 'health', '2' => 'fire', '3' => 'security'];

    public function __construct(private NeedCatalogue $catalogue, private Matcher $matcher) {}

    /** @return string starting with "CON " (more to come) or "END " (finished) */
    public function respond(string $text): string
    {
        $inputs = $text === '' ? [] : explode('*', substr($text, 0, 100));
        $language = 'en';

        // "0" at the top of the menu switches language, at any point in the dial string.
        while (($inputs[0] ?? null) === '0') {
            $language = $language === 'en' ? 'sw' : 'en';
            array_shift($inputs);
        }
        app()->setLocale($language);

        try {
            return $this->step($inputs);
        } catch (Throwable $e) {
            report($e);

            return $this->end(__('ussd.failed'));
        }
    }

    private function step(array $inputs): string
    {
        if ($inputs === []) {
            return $this->con(__('ussd.menu')."\n1 ".__('ui.health')."\n2 ".__('ui.fire')."\n3 ".__('ui.security')."\n0 ".__('ussd.other_language'));
        }

        $service = self::SERVICES[array_shift($inputs)] ?? null;
        if (! $service) {
            return $this->wrong();
        }

        $needs = array_keys(array_filter($this->catalogue->all(), fn ($n) => $n['service'] === $service));

        if ($inputs === []) {
            $rows = [];
            foreach ($needs as $i => $key) {
                $rows[] = ($i + 1).' '.$this->label($key);
            }

            return $this->con(implode("\n", $rows));
        }

        $need = $needs[((int) array_shift($inputs)) - 1] ?? null;
        if (! $need) {
            return $this->wrong();
        }

        $areas = Area::orderBy('county')->orderBy('name')->get();

        if ($areas->isEmpty()) {
            return $this->end($this->lines($need));
        }

        // "9" pages forward; any other number picks an area on the current page.
        $page = 0;
        $pages = (int) ceil($areas->count() / self::PAGE);
        $chosen = null;

        while ($inputs !== []) {
            $input = array_shift($inputs);

            if ($input === '9' && $page < $pages - 1) {
                $page++;

                continue;
            }

            $chosen = $areas->slice($page * self::PAGE, self::PAGE)->values()->get(((int) $input) - 1);

            if (! $chosen || $inputs !== []) {
                return $this->wrong();
            }
        }

        if (! $chosen) {
            $rows = [];
            foreach ($areas->slice($page * self::PAGE, self::PAGE)->values() as $i => $area) {
                $rows[] = ($i + 1).' '.$this->ascii($area->name, 24);
            }
            if ($page < $pages - 1) {
                $rows[] = '9 '.__('ussd.more');
            }

            return $this->con(__('ussd.where')."\n".implode("\n", $rows));
        }

        return $this->answer($need, $chosen);
    }

    private function answer(string $need, Area $area): string
    {
        $location = Location::inArea($area);
        $result = $this->matcher->find($need, $location);

        rescue(fn () => app(SearchCounter::class)->record($need, $location, $result['matches'] !== []));

        $lines = [];
        foreach ($result['lines'] as $line) {
            if ($line['when'] === 'always') {
                $lines[] = $this->ascii($line['label'], 24).': '.$line['number'];
            }
        }

        if ($result['matches'] === []) {
            $lines[] = __('ussd.nothing');
            foreach ($result['lines'] as $line) {
                if ($line['when'] !== 'always') {
                    $lines[] = $line['number'];
                }
            }

            return $this->end($this->fit($lines));
        }

        $danger = collect($result['lines'])->where('when', '!=', 'always')->pluck('number')->implode(' / ');

        foreach ($result['matches'] as $i => $m) {
            $note = $m['status'] === 'available' ? __('ussd.can_receive') : ($m['status'] === 'busy' ? __('ussd.busy') : __('ussd.call_first'));
            $lines[] = ($i === 0 ? __('ussd.best') : __('ussd.backup')).': '.$this->ascii($m['name'], 26).' '.preg_replace('/\s+/', '', $m['phone']).' ('.$m['distance_km'].'km, '.$note.')';

            // The danger number sits right after the best match, ahead of the backups.
            if ($i === 0 && $danger !== '') {
                $lines[] = __('ussd.danger').': '.$danger;
            }
        }

        return $this->end($this->fit($lines));
    }

    /** The number lines and best match come first, so anything cut off is the least important. */
    private function fit(array $lines): string
    {
        $out = '';
        foreach ($lines as $line) {
            $next = $out === '' ? $line : $out."\n".$line;
            if (strlen('END '.$next) > self::LIMIT) {
                break;
            }
            $out = $next;
        }

        return $out;
    }

    private function lines(string $need): string
    {
        $rows = array_map(fn ($l) => $this->ascii($l['label'], 24).': '.$l['number'], $this->catalogue->lines($need, null, true));

        return $this->fit($rows) ?: __('ussd.failed');
    }

    private function label(string $key): string
    {
        $need = $this->catalogue->get($key);

        return $this->ascii(app()->getLocale() === 'sw' ? $need['sw'] : $need['label'], 28);
    }

    private function wrong(): string
    {
        return $this->end(__('ussd.wrong'));
    }

    private function con(string $text): string
    {
        return 'CON '.$this->cut($text);
    }

    private function end(string $text): string
    {
        return 'END '.$this->cut($text);
    }

    private function cut(string $text): string
    {
        return substr($text, 0, self::LIMIT - 4);
    }

    /** Handsets and networks mangle accents, so keep it plain. */
    private function ascii(string $text, int $max): string
    {
        $plain = preg_replace('/[^\x20-\x7E]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: '');

        return mb_substr(trim($plain), 0, $max);
    }
}
