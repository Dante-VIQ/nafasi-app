<?php

namespace Tests\Feature\Nafasi;

use App\Nafasi\Location;
use App\Nafasi\Matcher;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Provider;
use App\Nafasi\NeedCatalogue;
use App\Nafasi\SearchCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MatchingTest extends TestCase
{
    use RefreshDatabase;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-03 09:00:00'); // 12:00 in Nairobi
        $this->area = Area::create(['county' => 'Nakuru', 'name' => 'Test Ward', 'latitude' => -0.30, 'longitude' => 36.08]);
    }

    /** About 1.1 km per 0.01 degree north of the area centre. */
    private function provider(string $code, float $km, array $capabilities, array $extra = []): Provider
    {
        return Provider::create($extra + [
            'code' => $code, 'name' => $code, 'type' => 'test', 'county' => 'Nakuru',
            'latitude' => -0.30 + $km / 111.2, 'longitude' => 36.08, 'phone' => '0000000000',
            'capabilities' => $capabilities, 'verified_on' => '2026-12-01',
        ]);
    }

    private function find(string $need): array
    {
        return app(Matcher::class)->find($need, Location::inArea($this->area));
    }

    private function codes(string $need): array
    {
        return array_column($this->find($need)['matches'], 'code');
    }

    /** The catalogue as agreed in the build plan, written out independently of the config. */
    public static function buttons(): array
    {
        return [
            'life in danger' => ['health.life_danger', ['922'], [], ['emergency_department']],
            'birth' => ['health.birth', [], ['922'], ['delivery']],
            'sick child' => ['health.sick_child', [], ['922'], ['child_outpatient']],
            'injury' => ['health.injury', ['922'], [], ['emergency_department']],
            'snake bite' => ['health.snake_bite', ['922'], [], ['antivenom']],
            'medicine' => ['health.medicine', [], [], ['pharmacy']],
            'talk' => ['health.talk', [], ['922'], ['mental_health', 'crisis_support']],
            'building fire' => ['fire.building', ['0800724138'], [], ['structural_fire']],
            'bush fire' => ['fire.bush', ['0800724138'], [], ['bush_fire']],
            'trapped' => ['fire.trapped', ['0800724138', '922'], [], ['auto_extrication']],
            'drowning' => ['fire.drowning', ['0800724138', '922'], [], ['water_rescue']],
            'danger now' => ['security.danger_now', ['999'], [], ['police_response']],
            'theft' => ['security.theft', ['999'], [], ['police_response']],
            'gender violence' => ['security.gender_violence', ['1195'], ['999'], ['post_rape_care', 'gbv_desk']],
            'child at risk' => ['security.child_risk', ['116'], ['999'], ['child_protection']],
        ];
    }

    #[DataProvider('buttons')]
    public function test_each_button_shows_its_lines_and_only_capable_providers(string $need, array $always, array $ifDanger, array $requires): void
    {
        $expected = [];
        foreach ($requires as $i => $capability) {
            $this->provider("can-{$capability}", 2 + $i, [$capability]);
            $expected[] = "can-{$capability}";
        }
        $this->provider('cannot', 0.5, array_values(array_diff(config('nafasi.capabilities'), $requires)));

        $result = $this->find($need);
        $numbers = fn (string $when) => array_column(array_filter($result['lines'], fn ($l) => $l['when'] === $when), 'number');

        $this->assertSame($always, array_values($numbers('always')));
        $this->assertSame($ifDanger, array_values($numbers('if_danger')));
        $this->assertSame($expected, array_column($result['matches'], 'code'));
    }

    public function test_the_catalogue_is_complete_and_consistent(): void
    {
        $needs = app(NeedCatalogue::class)->all();

        $this->assertEqualsCanonicalizing(array_column(self::buttons(), 0), array_keys($needs));

        foreach ($needs as $need) {
            $this->assertNotEmpty($need['sw']);
            $this->assertEmpty(array_diff(array_merge($need['requires_any'], $need['also_show']), config('nafasi.capabilities')));
            $this->assertEmpty(array_diff(array_keys($need['lines']), array_keys(config('nafasi.lines'))));
        }
    }

    public function test_unverified_inactive_and_opted_out_providers_are_hidden(): void
    {
        $this->provider('unverified', 1, ['delivery'], ['verified_on' => null]);
        $this->provider('inactive', 1, ['delivery'], ['is_active' => false]);
        $this->provider('opted-out', 1, ['delivery'], ['does_not_handle' => ['health.birth']]);
        $this->provider('ok', 5, ['delivery']);

        $this->assertSame(['ok'], $this->codes('health.birth'));
    }

    public function test_danger_needs_go_to_the_nearest_even_if_busy(): void
    {
        $this->provider('near-busy', 2, ['emergency_department'])->reportStatus('busy');
        $this->provider('far-available', 12, ['emergency_department'])->reportStatus('available');

        $this->assertSame(['near-busy', 'far-available'], $this->codes('health.injury'));
    }

    public function test_other_needs_prefer_available_then_unconfirmed_then_busy(): void
    {
        $this->provider('busy', 1, ['child_outpatient'])->reportStatus('busy');
        $this->provider('unconfirmed', 2, ['child_outpatient']);
        $this->provider('available', 9, ['child_outpatient'])->reportStatus('available');

        $this->assertSame(['available', 'unconfirmed', 'busy'], $this->codes('health.sick_child'));
    }

    public function test_a_status_older_than_four_hours_is_unconfirmed(): void
    {
        $this->provider('stale', 1, ['delivery'])->reportStatus('cannot_receive', now()->subHours(5));

        $match = $this->find('health.birth')['matches'][0];
        $this->assertSame('unconfirmed', $match['status']);
        $this->assertNull($match['status_reported_at']);
    }

    public function test_only_the_latest_status_counts(): void
    {
        $p = $this->provider('reopened', 1, ['delivery']);
        $p->reportStatus('cannot_receive', now()->subHour());
        $p->reportStatus('available', now()->subMinute());

        $this->assertSame('available', $this->find('health.birth')['matches'][0]['status']);
    }

    public function test_cannot_receive_is_dropped_and_its_overflow_is_offered(): void
    {
        $overflow = $this->provider('overflow', 45, ['delivery']); // outside the normal radius
        $this->provider('full', 1, ['delivery'], ['overflow_provider_id' => $overflow->id])->reportStatus('cannot_receive');
        $this->provider('other', 3, ['delivery']);

        $matches = $this->find('health.birth')['matches'];

        $this->assertSame(['other', 'overflow'], array_column($matches, 'code'));
        $this->assertSame('full', $matches[1]['instead_of']);
    }

    public function test_an_overflow_that_cannot_help_is_not_offered(): void
    {
        $overflow = $this->provider('no-delivery', 2, ['pharmacy']);
        $this->provider('full', 1, ['delivery'], ['overflow_provider_id' => $overflow->id])->reportStatus('cannot_receive');

        $this->assertSame([], $this->codes('health.birth'));
    }

    public function test_overflow_is_followed_past_a_second_full_provider(): void
    {
        $third = $this->provider('third', 45, ['delivery']);
        $second = $this->provider('second', 40, ['delivery'], ['overflow_provider_id' => $third->id]);
        $first = $this->provider('first', 1, ['delivery'], ['overflow_provider_id' => $second->id]);
        $this->provider('other', 3, ['delivery']);
        $first->reportStatus('cannot_receive');
        $second->reportStatus('cannot_receive');

        $this->assertSame(['other', 'third'], $this->codes('health.birth'));
    }

    public function test_an_overflow_loop_ends(): void
    {
        $a = $this->provider('a', 1, ['delivery']);
        $b = $this->provider('b', 2, ['delivery'], ['overflow_provider_id' => $a->id]);
        $a->update(['overflow_provider_id' => $b->id]);
        $a->reportStatus('cannot_receive');
        $b->reportStatus('cannot_receive');

        $this->assertSame([], $this->codes('health.birth'));
    }

    public function test_county_names_match_regardless_of_case(): void
    {
        $lines = app(NeedCatalogue::class)->lines('fire.building', 'nakuru ');

        $this->assertSame(['0800724138'], array_column($lines, 'number'));
    }

    public function test_import_rejects_repeated_codes_and_equal_opening_hours(): void
    {
        $rows = file(database_path('nafasi/providers.example.csv'));
        $row = str_replace('DEMO Area A|DEMO Area B', '', $rows[1]);

        foreach ([$row.$row, str_replace(',1,,,', ',0,00:00,00:00,', $row)] as $body) {
            $file = tempnam(sys_get_temp_dir(), 'csv');
            file_put_contents($file, $rows[0].$body);

            $this->artisan('nafasi:import', ['kind' => 'providers', 'file' => $file])->assertFailed();
            $this->assertSame(0, Provider::count());
        }
    }

    public function test_the_police_post_covering_the_area_leads_even_if_farther(): void
    {
        $this->provider('nearer', 2, ['police_response']);
        $this->provider('responsible', 40, ['police_response'])->coverageAreas()->attach($this->area);

        $this->assertSame(['responsible', 'nearer'], $this->codes('security.danger_now'));
    }

    public function test_closed_pharmacies_are_hidden_using_nairobi_time(): void
    {
        $this->provider('closed', 1, ['pharmacy'], ['opens_at' => '14:00', 'closes_at' => '20:00']);
        $this->provider('open', 2, ['pharmacy'], ['opens_at' => '11:00', 'closes_at' => '13:00']);
        $this->provider('overnight-closed', 3, ['pharmacy'], ['opens_at' => '18:00', 'closes_at' => '06:00']);
        $this->provider('hours-unknown', 4, ['pharmacy']);

        $this->assertSame(['open', 'hours-unknown'], $this->codes('health.medicine'));
    }

    public function test_a_closed_provider_is_hidden_unless_it_just_reported_in(): void
    {
        $this->travelTo('2026-12-03 23:00:00'); // 02:00 in Nairobi
        $hours = ['opens_at' => '08:00', 'closes_at' => '17:00'];
        $this->provider('day-clinic', 1, ['delivery'], $hours);
        $this->provider('staying-late', 2, ['delivery'], $hours)->reportStatus('available');
        $this->provider('hospital', 9, ['delivery'], ['open_24h' => true]);

        $this->assertSame(['staying-late', 'hospital'], $this->codes('health.birth'));
    }

    public function test_search_widens_when_nothing_is_close(): void
    {
        $this->provider('distant', 80, ['antivenom']);

        $result = $this->find('health.snake_bite');

        $this->assertTrue($result['widened']);
        $this->assertSame(['distant'], array_column($result['matches'], 'code'));
    }

    public function test_when_nothing_matches_a_line_is_still_shown(): void
    {
        $this->provider('too-far', 400, ['pharmacy']);

        $result = $this->find('health.medicine');

        $this->assertSame([], $result['matches']);
        $this->assertSame(['922'], array_column($result['lines'], 'number'));
    }

    public function test_a_county_without_a_fire_line_falls_back_to_999(): void
    {
        $lines = app(NeedCatalogue::class)->lines('fire.building', 'Nyandarua');

        $this->assertSame(['999'], array_column($lines, 'number'));
    }

    public function test_no_more_than_three_results(): void
    {
        foreach (range(1, 5) as $km) {
            $this->provider("p{$km}", $km, ['delivery']);
        }

        $this->assertSame(['p1', 'p2', 'p3'], $this->codes('health.birth'));
    }

    public function test_search_counts_hold_no_personal_data_and_withhold_small_numbers(): void
    {
        $counter = app(SearchCounter::class);
        $location = Location::at(-0.3001, 36.0801);

        foreach (range(1, 4) as $i) {
            $counter->record('health.snake_bite', $location, false);
        }
        $this->assertCount(0, $counter->gaps());

        $counter->record('health.snake_bite', $location, false);
        $this->assertEquals(5, $counter->gaps()->first()->total);
        $this->assertEquals($this->area->id, $counter->gaps()->first()->area_id);

        $this->assertEqualsCanonicalizing(
            ['id', 'need', 'area_id', 'hour', 'matched', 'total'],
            \Schema::getColumnListing('nf_search_counts'),
        );
    }

    public function test_example_files_import_and_a_bad_row_imports_nothing(): void
    {
        $this->artisan('nafasi:import', ['kind' => 'areas', 'file' => database_path('nafasi/areas.example.csv')])->assertSuccessful();
        $this->artisan('nafasi:import', ['kind' => 'providers', 'file' => database_path('nafasi/providers.example.csv')])->assertSuccessful();
        $this->assertSame(5, Provider::count());
        $this->assertNotNull(Provider::firstWhere('code', 'demo-hc')->overflow_provider_id);

        $bad = tempnam(sys_get_temp_dir(), 'csv');
        $good = file(database_path('nafasi/providers.example.csv'));
        file_put_contents($bad, $good[0].str_replace('demo-hosp', 'new-one', $good[1]).str_replace('delivery', 'teleport', $good[2]));

        $this->artisan('nafasi:import', ['kind' => 'providers', 'file' => $bad])->assertFailed();
        $this->assertSame(5, Provider::count());
    }

    public function test_release_is_blocked_while_numbers_are_unverified(): void
    {
        $this->artisan('nafasi:check-release')->assertFailed();
    }
}
