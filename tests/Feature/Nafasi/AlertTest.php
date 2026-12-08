<?php

namespace Tests\Feature\Nafasi;

use App\Models\User;
use App\Nafasi\Alerts;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Incident;
use App\Nafasi\Models\IncidentAlert;
use App\Nafasi\Models\IncidentEvent;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\StatusUpdate;
use App\Nafasi\Sms\AfricasTalkingSender;
use App\Nafasi\Sms\Sender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    private ArraySender $sms;

    private Area $area;

    private string $secret = 'alert-s3cr3t-alert-s3cr3t-12';

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new ArraySender;
        $this->app->instance(Sender::class, $this->sms);
        config(['nafasi.alerts.enabled' => true, 'nafasi.sms.secret' => $this->secret]);
        $this->area = Area::create(['county' => 'Nakuru', 'name' => 'Bahati', 'latitude' => -0.30, 'longitude' => 36.08]);
    }

    private function station(string $code, float $lat, array $caps, ?string $duty, string $type = 'hospital'): Provider
    {
        $p = Provider::create(['code' => $code, 'name' => "Station {$code}", 'type' => $type, 'county' => 'Nakuru', 'latitude' => $lat, 'longitude' => 36.08,
            'phone' => '0700 000000', 'open_24h' => true, 'capabilities' => $caps, 'verified_on' => now()->toDateString(), 'is_active' => true]);
        $duty && $p->statusSenders()->create(['phone' => $duty]);

        return $p;
    }

    private function ask(array $extra = [])
    {
        return $this->post('/help', $extra + ['need' => 'fire.building', 'phone' => '0712 345678', 'area_id' => $this->area->id, 'landmark' => 'Behind the market']);
    }

    private function reply(string $from, string $text)
    {
        return $this->post("/sms/in/{$this->secret}", ['from' => $from, 'text' => $text])->assertOk();
    }

    public function test_it_is_off_until_switched_on(): void
    {
        config(['nafasi.alerts.enabled' => false]);
        $this->post('/help/start', ['need' => 'fire.building'])->assertNotFound();
        $this->post('/help', ['need' => 'fire.building', 'phone' => '0712345678', 'area_id' => $this->area->id])->assertNotFound();
        $this->get('/help/ABCDEF/abcdefghijkl')->assertNotFound();
        $this->get("/need/fire.building/area/{$this->area->id}")->assertDontSee('help/start', false);
    }

    public function test_the_button_and_consent_screen(): void
    {
        $this->station('f', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->get("/need/fire.building/area/{$this->area->id}")->assertSee('Ask nearby help to come to me')->assertSee('name="area_id"', false);
        $this->get("/need/health.medicine/area/{$this->area->id}")->assertDontSee('help/start', false); // not something to send a vehicle for
        $this->post('/need/fire.building/near', ['latitude' => -0.3, 'longitude' => 36.08])->assertSee('name="latitude" value="-0.3"', false);

        $this->post('/help/start', ['need' => 'fire.building', 'area_id' => $this->area->id])
            ->assertOk()->assertSee('We delete it from Nafasi within 24 hours')->assertSee('tel:', false)->assertSee('name="phone"', false);
        $this->post('/help/start?lang=sw', ['need' => 'fire.building', 'area_id' => $this->area->id])->assertSee('Wajulishe sasa');
        $this->post('/help/start', ['need' => 'health.medicine'])->assertNotFound();
        $this->post('/help/start', ['need' => 'nonsense'])->assertNotFound();
    }

    public function test_the_nearest_capable_stations_with_a_duty_phone_are_texted(): void
    {
        $this->station('near-no-phone', -0.3005, ['structural_fire'], null, 'fire_station');
        $this->station('near', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->station('mid', -0.31, ['structural_fire'], '+254711000002', 'fire_station');
        $this->station('far', -0.34, ['structural_fire'], '+254711000003', 'fire_station');
        $this->station('farther', -0.40, ['structural_fire'], '+254711000004', 'fire_station');
        $this->station('clinic', -0.3002, ['delivery'], '+254711000009'); // cannot fight fires

        $response = $this->ask();
        $incident = Incident::firstOrFail();
        $response->assertRedirect("/help/{$incident->ref}/{$incident->public_token}");

        $this->assertSame(['public', 'critical', '+254712345678'], [$incident->source, $incident->priority, $incident->callback_phone]);
        $this->assertSame(['+254711000001', '+254711000002', '+254711000003'], collect($this->sms->sent)->pluck('to')->all());
        $text = $this->sms->sent[0]['message'];
        $this->assertStringContainsString("NAFASI {$incident->ref}", $text);
        $this->assertStringContainsString('Behind the market', $text);
        $this->assertStringContainsString('+254712345678', $text);
        $this->assertStringContainsString("YES {$incident->ref}", $text);
        $this->assertMatchesRegularExpression('/^[\x20-\x7E]+$/', $text);
        $this->assertLessThanOrEqual(320, strlen($text));
        $this->assertSame([], \DB::table('nf_incidents')->where('callback_phone', '+254712345678')->get()->all(), 'stored encrypted, not as text');
    }

    public function test_yes_tells_the_caller_and_no_moves_on_to_the_next_station(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->station('s2', -0.302, ['structural_fire'], '+254711000002', 'fire_station');
        $this->station('s3', -0.303, ['structural_fire'], '+254711000003', 'fire_station');
        $this->station('s4', -0.304, ['structural_fire'], '+254711000004', 'fire_station');
        $this->ask();
        $incident = Incident::firstOrFail();
        $this->assertCount(3, $this->sms->sent);

        $this->reply('0711 000001', "no {$incident->ref}"); // declines: the next nearest is texted
        $this->assertSame(['+254711000004'], collect($this->sms->sent)->slice(3)->pluck('to')->all());

        $this->reply('+254711000002', "Yes {$incident->ref} on our way");
        $confirm = $this->sms->to('+254712345678');
        $this->assertCount(1, $confirm);
        $this->assertStringContainsString('Station s2 says they are responding', $confirm[0]['message']);

        $this->reply('+254711000003', "YES {$incident->ref}"); // a second yes does not text the caller again
        $this->assertCount(1, $this->sms->to('+254712345678'));

        $this->reply('+254711000002', "NO {$incident->ref}"); // an answer cannot be changed by repeating
        $this->assertSame('yes', IncidentAlert::where('phone', '+254711000002')->value('response'));

        $events = IncidentEvent::where('incident_id', $incident->id)->pluck('event')->all();
        $this->assertContains('declined', $events);
        $this->assertContains('responding', $events);

        $page = $this->get("/help/{$incident->ref}/{$incident->public_token}")->assertOk()->assertSee('A station says it is coming')->assertSee('Station s2');
        $page->assertDontSee('0712');
    }

    public function test_false_alarm_closes_the_request_and_strangers_are_ignored(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->ask();
        $incident = Incident::firstOrFail();

        $this->reply('+254799999999', "YES {$incident->ref}");  // not a texted phone
        $this->reply('+254711000001', 'YES WRONG1');              // wrong code
        $this->reply('+254711000001', 'YES');                     // no code: that is a status update, not an answer
        $this->assertNull(IncidentAlert::first()->response);
        $this->assertSame('available', StatusUpdate::first()->status);

        $this->reply('+254711000001', "FALSE {$incident->ref}");
        $this->assertSame('cancelled', $incident->fresh()->status);
        $this->get("/help/{$incident->ref}/{$incident->public_token}")->assertSee('This request was closed');
    }

    public function test_silence_escalates_after_a_few_minutes_and_eventually_flags_it(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->station('s2', -0.302, ['structural_fire'], '+254711000002', 'fire_station');
        $this->station('s3', -0.303, ['structural_fire'], '+254711000003', 'fire_station');
        $this->station('s4', -0.304, ['structural_fire'], '+254711000004', 'fire_station');
        config(['nafasi.alerts.stations_per_round' => 2]);
        $this->ask();
        $this->assertCount(2, $this->sms->sent);

        $this->assertSame(0, app(Alerts::class)->escalate(), 'too soon');
        $this->travel(4)->minutes();
        $this->assertSame(1, app(Alerts::class)->escalate());
        $this->assertSame(['+254711000003', '+254711000004'], collect($this->sms->sent)->slice(2)->pluck('to')->all());

        $this->travel(4)->minutes();
        $this->assertSame(0, app(Alerts::class)->escalate()); // nobody left to text
        $this->assertSame(1, IncidentEvent::where('event', 'unanswered')->count());
        $this->travel(4)->minutes();
        app(Alerts::class)->escalate();
        $this->assertSame(1, IncidentEvent::where('event', 'unanswered')->count(), 'flagged once');

        $this->actingAs($this->dispatcher());
        $this->get('/staff/dispatch')->assertSee('PUBLIC REQUEST')->assertSee('Waiting for a station to confirm');
    }

    public function test_a_confirmed_request_is_not_escalated(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->station('s2', -0.302, ['structural_fire'], '+254711000002', 'fire_station');
        config(['nafasi.alerts.stations_per_round' => 1]);
        $this->ask();
        $this->reply('+254711000001', 'YES '.Incident::first()->ref);
        $this->travel(10)->minutes();
        $this->assertSame(0, app(Alerts::class)->escalate());
        $this->assertCount(1, collect($this->sms->sent)->where('to', '+254711000001'));
        $this->assertCount(0, $this->sms->to('+254711000002'));
    }

    public function test_when_nobody_can_be_texted_the_caller_is_told_to_call(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], null, 'fire_station');
        $this->ask();
        $incident = Incident::firstOrFail();
        $this->assertSame([], $this->sms->sent);
        $this->get("/help/{$incident->ref}/{$incident->public_token}")->assertSee('We could not alert any station')->assertSee('tel:', false);
        $this->actingAs($this->dispatcher());
        $this->get('/staff/dispatch')->assertSee('No station could be texted: call now');

        // a failed send is recorded, not hidden
        $this->sms->works = false;
        $this->station('s2', -0.30, ['structural_fire'], '+254711000002', 'fire_station');
        $this->flushSession();
        $this->ask(['phone' => '0722 000111']);
        $this->assertFalse((bool) IncidentAlert::where('phone', '+254711000002')->value('sent'));
    }

    public function test_bad_input_and_abuse_limits(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');

        $this->ask(['phone' => 'not a number'])->assertStatus(422)->assertSee('Enter a Kenyan mobile number');
        $this->ask(['phone' => '+1 555 555 5555'])->assertStatus(422);
        $this->ask(['need' => 'health.medicine'])->assertSessionHasErrors('need');
        $this->post('/help', ['need' => 'fire.building', 'phone' => '0712345678'])->assertRedirect('/need/fire.building'); // no place given
        $this->ask(['latitude' => '1e500', 'longitude' => '1', 'area_id' => ''])->assertSessionHasErrors('latitude');
        $this->assertSame(0, Incident::count());

        // the same number three times an hour
        foreach (range(1, 3) as $i) {
            $this->ask()->assertRedirect();
        }
        $this->ask()->assertStatus(429)->assertSee('tel:', false)->assertSee('Too many requests');
        $this->assertSame(3, Incident::count());

        // another number from a new visitor is limited by the per-visitor cap too
        RateLimiter::clear('help-phone:'.sha1('+254712345678'));
        $this->ask(['phone' => '0733 111222'])->assertStatus(429);
    }

    public function test_the_all_callers_cap_protects_the_sms_budget(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        config(['nafasi.alerts.max_requests_per_hour' => 2]);
        foreach (['0700 000001', '0700 000002'] as $i => $phone) {
            RateLimiter::clear('help-ip:'.sha1('127.0.0.1'));
            $this->ask(['phone' => $phone])->assertRedirect();
        }
        RateLimiter::clear('help-ip:'.sha1('127.0.0.1'));
        $this->ask(['phone' => '0700 000003'])->assertStatus(429)->assertSee('tel:', false);
    }

    public function test_the_callers_number_is_deleted_after_24_hours_and_the_status_page_needs_the_key(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->ask();
        $incident = Incident::firstOrFail();

        $this->get("/help/{$incident->ref}/wrongtoken123")->assertNotFound();
        $this->get("/help/ZZZZZZ/{$incident->public_token}")->assertNotFound();
        $this->get('/help/short/abc')->assertNotFound();

        $this->travel(23)->hours();
        app(Alerts::class)->clearCallbackNumbers();
        $this->assertSame('+254712345678', $incident->fresh()->callback_phone);
        $this->travel(2)->hours();
        $this->assertSame(1, app(Alerts::class)->clearCallbackNumbers());
        $this->assertNull($incident->fresh()->callback_phone);
        $this->assertNull(\DB::table('nf_incidents')->value('callback_phone'));
    }

    public function test_the_desk_sees_the_callback_number_and_the_alerts(): void
    {
        $this->station('s1', -0.301, ['structural_fire'], '+254711000001', 'fire_station');
        $this->ask();
        $incident = Incident::firstOrFail();
        $this->reply('+254711000001', "YES {$incident->ref}");

        $this->actingAs($this->dispatcher());
        $this->get("/staff/dispatch/incidents/{$incident->id}")->assertOk()
            ->assertSee('Call the caller back')->assertSee('+254712345678', false)->assertSee('Station s1')->assertSee('responding')
            ->assertSee('Station says it is responding');
        $this->get('/staff/dispatch')->assertSee('A station is responding');
    }

    public function test_africas_talking_sender_reads_the_reply(): void
    {
        Http::fake([
            'api.africastalking.com/*' => Http::sequence()
                ->push(['SMSMessageData' => ['Recipients' => [['statusCode' => 101, 'status' => 'Success']]]])
                ->push(['SMSMessageData' => ['Recipients' => [['statusCode' => 403, 'status' => 'InvalidPhoneNumber']]]])
                ->push('error', 500),
        ]);
        $sender = new AfricasTalkingSender('myapp', 'key123', 'NAFASI');

        $this->assertTrue($sender->send('+254711000001', 'hello'));
        $this->assertFalse($sender->send('+254711000001', 'hello'));
        $this->assertFalse($sender->send('+254711000001', 'hello'));
        Http::assertSent(fn ($r) => str_starts_with($r->url(), 'https://api.africastalking.com/') && $r->hasHeader('apiKey', 'key123') && $r['username'] === 'myapp' && $r['to'] === '+254711000001');

        Http::fake(['api.sandbox.africastalking.com/*' => Http::response(['SMSMessageData' => ['Recipients' => [['statusCode' => 101]]]])]);
        $this->assertTrue((new AfricasTalkingSender('sandbox', 'k'))->send('+254711000001', 'x'));
    }

    private function dispatcher(): User
    {
        $u = (new User)->forceFill(['name' => 'D', 'email' => 'd@example.test', 'password' => 'a-long-test-password', 'role' => 'dispatcher']);
        $u->save();

        return $u;
    }
}
