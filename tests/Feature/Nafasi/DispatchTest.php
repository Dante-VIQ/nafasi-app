<?php

namespace Tests\Feature\Nafasi;

use App\Models\User;
use App\Nafasi\Dispatch;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Incident;
use App\Nafasi\Models\IncidentEvent;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchTest extends TestCase
{
    use RefreshDatabase;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->area = Area::create(['county' => 'Nakuru', 'name' => 'Town', 'latitude' => -0.30, 'longitude' => 36.08]);
    }

    private function provider(string $code, float $lat, float $lng, array $caps = ['emergency_department']): Provider
    {
        return Provider::create(['code' => $code, 'name' => "Hosp {$code}", 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => $lat, 'longitude' => $lng,
            'phone' => '0700 000000', 'open_24h' => true, 'capabilities' => $caps, 'verified_on' => now()->toDateString(), 'is_active' => true]);
    }

    private function unit(string $code, ?Provider $base, string $kind = 'ambulance'): Unit
    {
        return Unit::create(['code' => $code, 'name' => "Unit {$code}", 'kind' => $kind, 'provider_id' => $base?->id, 'phone' => '0711 000000', 'is_active' => true]);
    }

    private function user(string $role): User
    {
        $u = (new User)->forceFill(['name' => $role, 'email' => $role.uniqid().'@example.test', 'password' => 'a-long-test-password', 'role' => $role]);
        $u->save();

        return $u;
    }

    private function incident(string $need = 'health.injury'): Incident
    {
        return app(Dispatch::class)->open(['need' => $need, 'priority' => 'critical', 'area_id' => $this->area->id, 'landmark' => 'Near the roundabout'], null);
    }

    public function test_only_dispatchers_and_admins_reach_dispatch(): void
    {
        foreach (['/staff/dispatch', '/staff/dispatch/new', '/staff/dispatch/units', '/staff/dispatch/times'] as $url) {
            $this->get($url)->assertRedirect('/staff/login');
        }

        foreach (['provider', 'facility_admin'] as $role) {
            $this->flushSession();
            $this->actingAs($this->user($role));
            $this->get('/staff/dispatch')->assertForbidden();
            $this->post('/staff/dispatch', [])->assertForbidden();
            $this->get('/staff/dispatch/units')->assertForbidden();
        }

        foreach (['dispatcher', 'admin'] as $role) {
            $this->flushSession();
            $this->actingAs($this->user($role));
            foreach (['/staff/dispatch', '/staff/dispatch/new', '/staff/dispatch/units', '/staff/dispatch/times'] as $url) {
                $this->get($url)->assertOk();
            }
        }

        // a dispatcher cannot manage the unit register
        $this->flushSession();
        $this->actingAs($this->user('dispatcher'));
        $this->get('/staff/units/new')->assertForbidden();
        $this->post('/staff/units', [])->assertForbidden();
    }

    public function test_dispatcher_lands_on_the_board_and_runs_a_whole_incident(): void
    {
        $near = $this->provider('near', -0.301, 36.081);
        $far = $this->provider('far', -0.60, 36.30);
        $a = $this->unit('a', $far);
        $b = $this->unit('b', $near);
        $dispatcher = $this->user('dispatcher');
        $this->actingAs($dispatcher);

        $this->get('/staff')->assertRedirect('/staff/dispatch');

        $this->post('/staff/dispatch', ['need' => 'health.injury', 'priority' => 'critical', 'area_id' => $this->area->id, 'landmark' => 'Gate 3'])->assertRedirect();
        $incident = Incident::firstOrFail();
        $this->assertSame($dispatcher->id, (int) $incident->created_by);

        $page = $this->get("/staff/dispatch/incidents/{$incident->id}")->assertOk();
        $page->assertSeeInOrder(['Unit b', 'Unit a'])->assertSee('Gate 3')->assertSee('Hosp near');

        $this->post("/staff/dispatch/incidents/{$incident->id}/units/{$b->id}")->assertSessionHas('done');
        $this->assertSame(['assigned', $incident->id], [$b->fresh()->status, $b->fresh()->current_incident_id]);
        $this->assertSame('dispatched', $incident->fresh()->status);

        // steps must follow in order
        $this->post("/staff/dispatch/units/{$b->id}/advance", ['to' => 'transporting'])->assertSessionHasErrors('dispatch');
        foreach (['en_route', 'on_scene', 'transporting', 'at_hospital'] as $step) {
            $this->post("/staff/dispatch/units/{$b->id}/advance", ['to' => $step])->assertSessionHasNoErrors();
        }
        $this->assertSame('at_hospital', $b->fresh()->status);

        $this->post("/staff/dispatch/incidents/{$incident->id}/destination", ['provider_id' => $near->id])->assertSessionHasNoErrors();
        $this->post("/staff/dispatch/incidents/{$incident->id}/finish")->assertSessionHasErrors('dispatch'); // unit still attached
        $this->post("/staff/dispatch/units/{$b->id}/release")->assertSessionHasNoErrors();
        $this->post("/staff/dispatch/incidents/{$incident->id}/finish")->assertSessionHas('done');

        $this->assertSame(['closed', 'free', null], [$incident->fresh()->status, $b->fresh()->status, $b->fresh()->current_incident_id]);
        $events = IncidentEvent::where('incident_id', $incident->id)->pluck('event')->all();
        $this->assertSame(['created', 'assigned', 'en_route', 'on_scene', 'transporting', 'at_hospital', 'destination', 'released', 'closed'], $events);
        $this->post("/staff/dispatch/incidents/{$incident->id}/units/{$a->id}")->assertSessionHasErrors('dispatch'); // closed
    }

    public function test_a_unit_cannot_be_on_two_incidents_or_the_wrong_kind(): void
    {
        $hosp = $this->provider('h', -0.30, 36.08);
        $amb = $this->unit('amb', $hosp);
        $fire = $this->unit('fire', null, 'fire_engine');
        $dispatch = app(Dispatch::class);
        $one = $this->incident();
        $two = $this->incident();

        $dispatch->assign($one, $amb, null);
        $this->expectExceptionMessage('is not free');
        try {
            $dispatch->assign($two, $amb, null);
        } finally {
            $this->assertSame($one->id, $amb->fresh()->current_incident_id);
            try {
                $dispatch->assign($two, $fire, null);
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('wrong kind', $e->getMessage());
            }
            $this->assertSame('free', $fire->fresh()->status);
        }
    }

    public function test_candidates_only_the_right_kind_free_first_and_out_of_service_hidden(): void
    {
        $near = $this->provider('n', -0.301, 36.081);
        $far = $this->provider('f', -0.5, 36.2);
        $busyNear = $this->unit('busy', $near);
        $freeFar = $this->unit('free-far', $far);
        $freeNear = $this->unit('free-near', $near);
        $out = $this->unit('out', $near);
        $this->unit('fire', $near, 'fire_engine');
        $noBase = $this->unit('nobase', null);
        $dispatch = app(Dispatch::class);
        $dispatch->assign($this->incident(), $busyNear, null);
        $dispatch->setOutOfService($out, true);

        $order = collect($dispatch->candidates($this->incident()))->pluck('unit.code')->all();
        $this->assertSame(['free-near', 'free-far', 'nobase', 'busy'], $order);

        $fireOrder = collect($dispatch->candidates($this->incident('fire.building')))->pluck('unit.code')->all();
        $this->assertSame(['fire'], $fireOrder);
    }

    public function test_cancelling_frees_every_unit_and_out_of_service_is_guarded(): void
    {
        $hosp = $this->provider('h', -0.30, 36.08);
        $a = $this->unit('a', $hosp);
        $b = $this->unit('b', $hosp);
        $dispatch = app(Dispatch::class);
        $incident = $this->incident();
        $dispatch->assign($incident, $a, null);
        $dispatch->assign($incident, $b, null);

        try {
            $dispatch->setOutOfService($a, true);
            $this->fail('should refuse');
        } catch (\RuntimeException) {
        }

        $dispatch->finish($incident, true, null);
        $this->assertSame(['free', 'free', 'cancelled'], [$a->fresh()->status, $b->fresh()->status, $incident->fresh()->status]);
        $dispatch->setOutOfService($a, true);
        $this->assertSame('out_of_service', $a->fresh()->status);
    }

    public function test_incident_form_validation(): void
    {
        $this->actingAs($this->user('dispatcher'));
        $base = ['need' => 'health.injury', 'priority' => 'urgent', 'area_id' => $this->area->id];

        $this->post('/staff/dispatch', ['need' => 'health.medicine'] + $base)->assertSessionHasErrors('need'); // not dispatchable
        $this->post('/staff/dispatch', ['priority' => 'whenever'] + $base)->assertSessionHasErrors('priority');
        $this->post('/staff/dispatch', ['area_id' => '', 'priority' => 'urgent', 'need' => 'health.injury'])->assertSessionHasErrors('area_id');
        $this->post('/staff/dispatch', ['latitude' => '1e500', 'longitude' => '36'] + $base)->assertSessionHasErrors('latitude');
        $this->post('/staff/dispatch', ['latitude' => '-0.3', 'longitude' => '36.1', 'area_id' => ''] + $base)->assertSessionHasNoErrors();
        $this->assertSame(1, Incident::count());
        $this->assertNotNull(Incident::first()->location());
    }

    public function test_html_in_a_landmark_is_escaped(): void
    {
        $this->actingAs($this->user('dispatcher'));
        $incident = app(Dispatch::class)->open(['need' => 'health.injury', 'priority' => 'urgent', 'area_id' => $this->area->id, 'landmark' => '<script>alert(1)</script>'], null);
        $this->get("/staff/dispatch/incidents/{$incident->id}")->assertDontSee('<script>alert', false);
        $this->get('/staff/dispatch')->assertDontSee('<script>alert', false);
    }

    public function test_response_times_are_worked_out_from_the_recorded_steps(): void
    {
        $hosp = $this->provider('h', -0.30, 36.08);
        $unit = $this->unit('a', $hosp);
        $dispatch = app(Dispatch::class);

        $this->travelTo(now()->startOfMinute());
        $incident = $this->incident();
        $this->travel(2)->minutes();
        $dispatch->assign($incident, $unit, null);
        $this->travel(10)->minutes();
        $dispatch->advance($unit, 'en_route', null);
        $dispatch->advance($unit, 'on_scene', null);

        $t = $dispatch->timings();
        $this->assertSame([1, 120, 600], [$t['incidents'], (int) $t['call_to_dispatch'], (int) $t['dispatch_to_scene']]);
        $this->assertNull($t['scene_to_hospital']);

        $this->actingAs($this->user('dispatcher'));
        $this->get('/staff/dispatch/times')->assertOk()->assertSee('2 min')->assertSee('10 min');
    }

    public function test_places_are_cleared_early_and_incidents_deleted_later(): void
    {
        $dispatch = app(Dispatch::class);
        $old = $this->incident();
        $old->forceFill(['created_at' => now()->subDays(8), 'latitude' => -0.3, 'longitude' => 36.0])->save();
        $fresh = $this->incident();
        $ancient = $this->incident();
        $ancient->forceFill(['created_at' => now()->subDays(100)])->save();

        $dispatch->clearOldPlaces();
        $this->assertSame([null, null, null, null], [$old->fresh()->landmark, $old->fresh()->area_id, $old->fresh()->latitude, $old->fresh()->longitude]);
        $this->assertSame('Near the roundabout', $fresh->fresh()->landmark);

        $this->artisan('model:prune', ['--model' => [Incident::class]])->assertSuccessful();
        $this->assertNull(Incident::find($ancient->id));
        $this->assertSame(0, IncidentEvent::where('incident_id', $ancient->id)->count());
        $this->assertNotNull(Incident::find($old->id));
    }

    public function test_admin_manages_units_and_can_create_a_dispatcher(): void
    {
        $hosp = $this->provider('h', -0.30, 36.08);
        $this->actingAs($this->user('admin'));

        $this->post('/staff/units', ['code' => 'amb-1', 'name' => 'Ambulance 1', 'kind' => 'ambulance', 'provider_id' => $hosp->id, 'phone' => '0711 222333', 'is_active' => '1'])->assertSessionHasNoErrors();
        $unit = Unit::firstOrFail();
        $this->post('/staff/units', ['code' => 'amb-1', 'name' => 'Dup', 'kind' => 'ambulance', 'phone' => '0711 222333'])->assertSessionHasErrors('code');
        $this->post('/staff/units', ['code' => 'x', 'name' => 'Bad', 'kind' => 'helicopter', 'phone' => 'javascript:1'])->assertSessionHasErrors(['kind', 'phone']);
        $this->put("/staff/units/{$unit->id}", ['code' => 'amb-1', 'name' => 'Ambulance One', 'kind' => 'ambulance', 'phone' => '0711 222333'])->assertSessionHasNoErrors();
        $this->assertFalse($unit->fresh()->is_active, 'unticked Active switches it off');

        $this->post("/staff/providers/{$hosp->id}/users", ['name' => 'Desk', 'email' => 'desk@example.test', 'role' => 'dispatcher']);
        $this->assertSame('dispatcher', User::where('email', 'desk@example.test')->value('role'));
        $this->get('/staff/dispatch/units')->assertOk()->assertSee('Ambulance One');
        $this->delete("/staff/units/{$unit->id}");
        $this->assertNull($unit->fresh());
    }

    public function test_the_new_incident_form_offers_real_need_keys(): void
    {
        $this->actingAs($this->user('dispatcher'));
        $html = $this->get('/staff/dispatch/new')->assertOk()->getContent();

        preg_match_all('/<option value="([^"]*)"/', substr($html, strpos($html, 'id="need"'), strpos($html, 'id="priority"') - strpos($html, 'id="need"')), $m);
        $this->assertEqualsCanonicalizing(config('nafasi.dispatch.needs'), $m[1]);
    }
}
