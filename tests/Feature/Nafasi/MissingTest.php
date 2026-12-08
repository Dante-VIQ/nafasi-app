<?php

namespace Tests\Feature\Nafasi;

use App\Models\User;
use App\Nafasi\Missing;
use App\Nafasi\Models\MissingCase;
use App\Nafasi\Models\Sighting;
use App\Nafasi\Sms\Sender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MissingTest extends TestCase
{
    use RefreshDatabase;

    private ArraySender $sms;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->sms = new ArraySender;
        $this->app->instance(Sender::class, $this->sms);
        config(['nafasi.missing.enabled' => true]);
    }

    private function user(string $role, ?string $agency = null, string $email = 'o@example.test'): User
    {
        $u = (new User)->forceFill(['name' => 'Officer', 'email' => $email, 'password' => 'a-long-test-password', 'role' => $role, 'agency' => $agency]);
        $u->save();

        return $u;
    }

    private function body(array $extra = []): array
    {
        return $extra + ['authority' => '1', 'child_name' => 'Amina Wanjiru', 'age' => 7, 'description' => 'Red dress, braids', 'last_seen_place' => 'Bahati market',
            'contact_phone' => '0711 222333', 'photo' => UploadedFile::fake()->image('c.jpg', 1600, 1200)];
    }

    private function issue(?User $by = null, array $extra = []): MissingCase
    {
        $this->actingAs($by ?? $this->user('officer', 'police'))->post('/staff/missing', $this->body($extra))->assertRedirect();

        return MissingCase::firstOrFail();
    }

    public function test_it_is_off_until_switched_on(): void
    {
        config(['nafasi.missing.enabled' => false]);
        $this->get('/missing')->assertNotFound();
        $this->actingAs($this->user('officer', 'police'))->get('/staff/missing')->assertForbidden();
    }

    public function test_only_verified_officers_can_issue_alerts(): void
    {
        foreach ([['admin', null], ['dispatcher', null], ['provider', null], ['facility_admin', null], ['officer', null], ['officer', 'fire']] as $i => [$role, $agency]) {
            $this->flushSession();
            $this->actingAs($this->user($role, $agency, "x{$i}@example.test"))->get('/staff/missing')->assertForbidden();
            $this->post('/staff/missing', $this->body())->assertForbidden();
        }
        $this->assertSame(0, MissingCase::count());
        $this->flushSession();
        auth()->logout();
        $this->post('/staff/missing', $this->body())->assertRedirect('/staff/login');
    }

    public function test_an_admin_creates_officers_and_roles_cannot_be_smuggled(): void
    {
        $admin = $this->user('admin', null, 'a@example.test');
        $this->actingAs($admin)->get('/staff/officers')->assertOk()->assertSee('checked the person');
        $this->post('/staff/officers', ['name' => 'Ofc', 'email' => 'ofc@example.test', 'agency' => 'child_protection'])->assertSessionHas('password');
        $o = User::where('email', 'ofc@example.test')->first();
        $this->assertTrue($o->isOfficer());
        $this->post('/staff/officers', ['name' => 'Bad', 'email' => 'bad@example.test', 'agency' => 'army'])->assertSessionHasErrors('agency');
        $this->flushSession();
        $this->actingAs($this->user('provider', null, 'p@example.test'))->post('/staff/officers', ['name' => 'X', 'email' => 'x@example.test', 'agency' => 'police'])->assertForbidden();
        $this->flushSession();
        $this->actingAs($o)->get('/staff')->assertRedirect('/staff/missing');
    }

    public function test_issuing_publishes_a_clean_photo_and_the_alert_is_public(): void
    {
        $case = $this->issue();
        $this->assertSame('active', $case->status);
        $this->assertSame('police', $case->agency);
        $this->assertSame('Amina Wanjiru', $case->child_name);
        $this->assertStringNotContainsString('Amina', (string) \DB::table('nf_missing_cases')->value('child_name'), 'stored encrypted');
        Storage::disk('local')->assertExists($case->photo_path);
        [$w] = getimagesizefromstring(Storage::disk('local')->get($case->photo_path));
        $this->assertLessThanOrEqual(900, $w);

        auth()->logout();
        $this->get('/missing')->assertOk()->assertSee('Amina Wanjiru')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get("/missing/{$case->ref}")->assertOk()->assertSee('Bahati market')->assertSee('tel:0711222333', false)->assertSee('Did you see this child?');
        $this->get("/missing/{$case->ref}/photo/child")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get("/missing/{$case->ref}?lang=sw")->assertSee('Je, umemwona mtoto huyu?');
        $this->get("/missing/{$case->ref}/photo/person")->assertNotFound();
    }

    public function test_a_persons_details_are_published_only_when_authorised_and_never_as_an_accusation(): void
    {
        $officer = $this->user('officer', 'police');
        $this->actingAs($officer)->post('/staff/missing', $this->body(['person_description' => 'Man in blue cap', 'person_photo' => UploadedFile::fake()->image('p.png')]))
            ->assertSessionHasErrors('person_authorised');
        $this->assertSame(0, MissingCase::count());

        $this->post('/staff/missing', $this->body(['person_authorised' => '1', 'person_description' => 'Man in blue cap', 'person_photo' => UploadedFile::fake()->image('p.png')]))->assertRedirect();
        $case = MissingCase::first();
        auth()->logout();
        $page = $this->get("/missing/{$case->ref}")->assertSee('Police would like to speak to this person')->assertSee('Man in blue cap')->assertSee('Do not approach');
        $page->assertDontSee('suspect')->assertDontSee('abduct')->assertDontSee('kidnap');
        $this->get("/missing/{$case->ref}/photo/person")->assertOk();

        $case->update(['person_authorised' => false]);
        $this->get("/missing/{$case->ref}/photo/person")->assertNotFound();
        $this->get("/missing/{$case->ref}")->assertDontSee('Man in blue cap');
    }

    public function test_input_is_validated(): void
    {
        $o = $this->actingAs($this->user('officer', 'police'));
        $o->post('/staff/missing', $this->body(['authority' => null]))->assertSessionHasErrors('authority');
        $o->post('/staff/missing', $this->body(['child_name' => '']))->assertSessionHasErrors('child_name');
        $o->post('/staff/missing', $this->body(['age' => 30]))->assertSessionHasErrors('age');
        $o->post('/staff/missing', $this->body(['contact_phone' => 'call me']))->assertSessionHasErrors('contact_phone');
        $o->post('/staff/missing', $this->body(['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('photo');
        $o->post('/staff/missing', $this->body(['last_seen_at' => now()->addDay()->toDateTimeString()]))->assertSessionHasErrors('last_seen_at');
        $this->assertSame(0, MissingCase::count());
    }

    public function test_sightings_are_anonymous_private_and_limited(): void
    {
        $officer = $this->user('officer', 'police');
        $case = $this->issue($officer);
        auth()->logout();

        $this->post("/missing/{$case->ref}/sighting", ['place' => 'Nakuru bus stage', 'seen_when' => 'today 4pm', 'note' => 'With a tall man'])->assertRedirect("/missing/{$case->ref}?sent=1");
        $this->get("/missing/{$case->ref}?sent=1")->assertSee('Thank you')->assertDontSee('Nakuru bus stage');
        $this->post("/missing/{$case->ref}/sighting", ['place' => ''])->assertStatus(422)->assertSee('Please say where');

        $row = (array) \DB::table('nf_sightings')->first();
        $this->assertSame(['id', 'case_id', 'place', 'seen_when', 'note', 'created_at'], array_keys($row), 'no sender details are stored');

        // the issuing officer gets one text, then at most one per ten minutes
        $this->assertCount(1, $this->sms->to('+254711222333'));
        $this->post("/missing/{$case->ref}/sighting", ['place' => 'Again']);
        $this->assertCount(1, $this->sms->to('+254711222333'));

        // only the issuer reads them
        $this->actingAs($officer)->get("/staff/missing/{$case->id}")->assertSee('Nakuru bus stage')->assertSee('Anonymous and unverified');
        $other = $this->user('officer', 'child_protection', 'other@example.test');
        $this->flushSession();
        $this->actingAs($other)->get("/staff/missing/{$case->id}")->assertNotFound();
        $this->post("/staff/missing/{$case->id}/close", ['outcome' => 'found'])->assertNotFound();

        // per-connection limit
        auth()->logout();
        RateLimiter::clear('missing-ip:'.sha1('127.0.0.1'));
        foreach (range(1, 10) as $i) {
            RateLimiter::hit('missing-ip:'.sha1('127.0.0.1'), 3600);
        }
        $this->post("/missing/{$case->ref}/sighting", ['place' => 'Spam'])->assertStatus(429)->assertSee('Too many reports');
    }

    public function test_the_officer_can_delete_a_report_and_extend_only_so_far(): void
    {
        $officer = $this->user('officer', 'police');
        $case = $this->issue($officer);
        $s = $case->sightings()->create(['place' => 'x', 'created_at' => now()]);
        $this->post("/staff/missing/{$case->id}/sightings/{$s->id}", ['_method' => 'DELETE'])->assertRedirect();
        $this->assertSame(0, Sighting::count());

        $this->post("/staff/missing/{$case->id}/extend")->assertSessionHas('done', 'Extended by 7 days.');
        $this->post("/staff/missing/{$case->id}/extend")->assertSessionHas('done', 'Extended by 7 days.');
        $this->post("/staff/missing/{$case->id}/extend")->assertSessionHas('done', 'This alert cannot be extended further.'); // 14 + 7 + 7 = 28; the next 35 passes the 30-day cap
    }

    public function test_found_deletes_everything_personal_at_once(): void
    {
        $officer = $this->user('officer', 'police');
        $case = $this->issue($officer, ['person_authorised' => '1', 'person_description' => 'Man', 'person_photo' => UploadedFile::fake()->image('p.jpg')]);
        $case->sightings()->create(['place' => 'x', 'created_at' => now()]);
        $paths = [$case->photo_path, $case->person_photo_path];

        $this->post("/staff/missing/{$case->id}/close", ['outcome' => 'found'])->assertRedirect('/staff/missing');

        foreach ($paths as $p) {
            Storage::disk('local')->assertMissing($p);
        }
        $row = \DB::table('nf_missing_cases')->first();
        $this->assertSame('found', $row->status);
        $this->assertNull($row->child_name);
        $this->assertNull($row->description);
        $this->assertNull($row->person_description);
        $this->assertSame(0, Sighting::count());
        auth()->logout();
        $this->get("/missing/{$case->ref}")->assertNotFound();
        $this->get('/missing')->assertDontSee('Amina');
    }

    public function test_alerts_lapse_by_themselves_and_old_records_are_pruned(): void
    {
        $case = $this->issue();
        $this->travel(13)->days();
        $this->assertSame(0, app(Missing::class)->expireOld());
        $this->travel(2)->days();
        $this->assertSame(1, app(Missing::class)->expireOld());
        $this->assertSame('expired', $case->fresh()->status);
        Storage::disk('local')->assertMissing($case->photo_path);
        auth()->logout();
        $this->get("/missing/{$case->ref}")->assertNotFound();

        $this->travel(91)->days();
        $this->assertSame(1, (new MissingCase)->prunable()->count());
    }
}
