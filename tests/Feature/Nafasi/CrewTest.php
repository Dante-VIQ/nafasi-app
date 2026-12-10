<?php

namespace Tests\Feature\Nafasi;

use App\Nafasi\Dispatch;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Incident;
use App\Nafasi\Models\IncidentEvent;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\Unit;
use App\Nafasi\Sms\Sender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrewTest extends TestCase
{
    use RefreshDatabase;

    private ArraySender $sms;

    private Unit $unit;

    private Provider $hospital;

    private Incident $incident;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new ArraySender;
        $this->app->instance(Sender::class, $this->sms);
        config(['nafasi.crew.enabled' => true]);
        $area = Area::create(['county' => 'Nakuru', 'name' => 'Bahati', 'latitude' => -0.30, 'longitude' => 36.08]);
        $base = Provider::create(['code' => 'b', 'name' => 'Base', 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => -0.29, 'longitude' => 36.07, 'phone' => '0700', 'open_24h' => true, 'capabilities' => ['emergency'], 'verified_on' => now()->toDateString(), 'is_active' => true]);
        $this->hospital = Provider::create(['code' => 'h', 'name' => 'Bahati Hospital', 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => -0.31, 'longitude' => 36.08, 'phone' => '0701', 'open_24h' => true, 'capabilities' => ['emergency'], 'verified_on' => now()->toDateString(), 'is_active' => true]);
        $this->hospital->statusSenders()->create(['phone' => '+254711000009']);
        $this->unit = Unit::create(['code' => 'A1', 'name' => 'Ambulance 1', 'kind' => 'ambulance', 'provider_id' => $base->id, 'phone' => '0722 111222', 'is_active' => true]);
        $this->incident = app(Dispatch::class)->open(['need' => 'health.injury', 'priority' => 'critical', 'area_id' => $area->id, 'landmark' => 'Bahati stage'], null);
    }

    public function test_every_unit_gets_a_private_link_and_it_is_off_until_switched_on(): void
    {
        $this->assertSame(24, strlen($this->unit->crew_token));
        $this->assertArrayNotHasKey('crew_token', $this->unit->toArray());
        $this->get("/crew/{$this->unit->crew_token}")->assertOk()->assertSee('Nothing assigned')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/crew/'.str_repeat('a', 24))->assertNotFound();
        $this->get('/crew/short')->assertNotFound();
        config(['nafasi.crew.enabled' => false]);
        $this->get("/crew/{$this->unit->crew_token}")->assertNotFound();
        $this->unit->update(['is_active' => false]);
        config(['nafasi.crew.enabled' => true]);
        $this->get("/crew/{$this->unit->crew_token}")->assertNotFound();
    }

    public function test_assigning_texts_the_crew_the_place_and_their_link(): void
    {
        app(Dispatch::class)->assign($this->incident, $this->unit, null);
        $texts = $this->sms->to('+254722111222');
        $this->assertCount(1, $texts);
        $this->assertStringContainsString('Bahati stage', $texts[0]['message']);
        $this->assertStringContainsString("/crew/{$this->unit->crew_token}", $texts[0]['message']);
        $this->assertStringNotContainsString('accident', strtolower($texts[0]['message']));
    }

    public function test_the_crew_walks_through_the_steps_and_says_they_are_free(): void
    {
        $t = $this->unit->crew_token;
        app(Dispatch::class)->assign($this->incident, $this->unit, null);

        $this->get("/crew/{$t}")->assertSee('Bahati stage')->assertSee('I am on my way');
        foreach ([['en_route', 'I have arrived'], ['on_scene', 'Taking the patient to hospital'], ['transporting', 'Arrived at the hospital']] as [$status, $next]) {
            $this->post("/crew/{$t}/step")->assertRedirect("/crew/{$t}");
            $this->assertSame($status, $this->unit->fresh()->status);
            $this->get("/crew/{$t}")->assertSee($next);
        }
        $this->post("/crew/{$t}/step");
        $this->assertSame('at_hospital', $this->unit->fresh()->status);
        $this->get("/crew/{$t}")->assertDontSee('Arrived at the hospital');
        $this->post("/crew/{$t}/step");
        $this->assertSame('at_hospital', $this->unit->fresh()->status, 'no step after the hospital');

        $this->post("/crew/{$t}/free")->assertRedirect();
        $this->assertSame('free', $this->unit->fresh()->status);
        $this->get("/crew/{$t}")->assertSee('Nothing assigned');
        $this->assertNull(IncidentEvent::where('event', 'at_hospital')->value('user_id'), 'logged as the crew, not a staff user');
        $this->assertContains('released', IncidentEvent::pluck('event')->all());
    }

    public function test_a_free_or_out_of_service_unit_cannot_be_moved(): void
    {
        $t = $this->unit->crew_token;
        $this->post("/crew/{$t}/step")->assertRedirect();
        $this->assertSame('free', $this->unit->fresh()->status);
        $this->unit->forceFill(['status' => 'out_of_service'])->save();
        $this->post("/crew/{$t}/free");
        $this->assertSame('out_of_service', $this->unit->fresh()->status, 'the crew cannot put themselves back in service');
    }

    public function test_the_hospital_is_told_without_any_patient_details(): void
    {
        $d = app(Dispatch::class);
        $d->assign($this->incident, $this->unit, null);
        $d->setDestination($this->incident, $this->hospital->id, null);
        $first = $this->sms->to('+254711000009');
        $this->assertCount(1, $first);
        $this->assertStringContainsString('ambulance coming to Bahati Hospital', $first[0]['message']);
        $this->assertStringNotContainsString('Arriving in', $first[0]['message']);

        foreach (['en_route', 'on_scene', 'transporting'] as $to) {
            $d->advance($this->unit, $to, null);
        }
        $second = $this->sms->to('+254711000009');
        $this->assertCount(2, $second);
        $this->assertMatchesRegularExpression('/Arriving in about \d+ min/', $second[1]['message']);
        $this->assertStringContainsString('Case: ', $second[1]['message']);
        $this->assertSame(['prealert', 'prealert_eta'], IncidentEvent::whereIn('event', ['prealert', 'prealert_eta'])->orderBy('id')->pluck('event')->all());
        $this->assertSame($this->hospital->id, IncidentEvent::where('event', 'prealert')->value('provider_id'));
    }

    public function test_nothing_is_sent_when_switched_off_or_no_hospital_phone(): void
    {
        config(['nafasi.crew.enabled' => false]);
        $d = app(Dispatch::class);
        $d->assign($this->incident, $this->unit, null);
        $d->setDestination($this->incident, $this->hospital->id, null);
        $this->assertSame([], $this->sms->sent);

        config(['nafasi.crew.enabled' => true]);
        $this->hospital->statusSenders()->delete();
        $d->setDestination($this->incident, $this->hospital->id, null);
        $this->assertSame([], $this->sms->to('+254711000009'));
    }
}
