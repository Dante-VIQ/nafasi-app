<?php

namespace Tests\Feature\Nafasi;

use App\Models\User;
use App\Nafasi\Models\Area;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\StatusUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    private function area(): Area
    {
        return Area::create(['county' => 'Nakuru', 'name' => 'Bahati', 'latitude' => -0.15, 'longitude' => 36.15]);
    }

    private function provider(array $extra = []): Provider
    {
        return Provider::create($extra + [
            'code' => 'p'.uniqid(), 'name' => 'Test Hospital', 'type' => 'hospital', 'county' => 'Nakuru',
            'latitude' => -0.15, 'longitude' => 36.15, 'phone' => '0700 000000', 'open_24h' => true,
            'capabilities' => ['delivery'], 'verified_on' => now()->toDateString(), 'is_active' => true,
        ]);
    }

    private function user(string $role = 'provider', ?Provider $provider = null): User
    {
        $user = (new User)->forceFill([
            'name' => 'U', 'email' => uniqid().'@example.test', 'password' => 'a-long-test-password',
            'role' => $role, 'provider_id' => $provider?->id,
        ]);
        $user->save();

        return $user;
    }

    private function form(Provider $p, array $changes = []): array
    {
        return $changes + [
            'code' => $p->code, 'name' => $p->name, 'type' => $p->type, 'county' => $p->county,
            'latitude' => (string) $p->latitude, 'longitude' => (string) $p->longitude, 'phone' => $p->phone,
            'capabilities' => $p->capabilities, 'open_24h' => '1', 'is_active' => '1',
        ];
    }

    public function test_every_public_screen_opens_in_both_languages_without_cookies(): void
    {
        $area = $this->area();
        $urls = ['/', '/offline', '/service/health', '/service/fire', '/service/security'];
        foreach (array_keys(config('nafasi.needs')) as $need) {
            $urls[] = "/need/{$need}";
            $urls[] = "/need/{$need}/area/{$area->id}";
        }

        foreach ($urls as $url) {
            foreach (['', '?lang=sw'] as $lang) {
                $response = $this->get($url.$lang)->assertOk()->assertDontSee('ui.');
                $this->assertSame([], $response->headers->getCookies(), $url);
            }
        }
    }

    public function test_results_show_a_call_button_by_area_and_by_location(): void
    {
        $area = $this->area();
        $this->provider();

        $this->get("/need/health.birth/area/{$area->id}")->assertOk()->assertSee('tel:0700000000', false)->assertSee('Unconfirmed');
        $this->post('/need/health.birth/near', ['latitude' => -0.151, 'longitude' => 36.151])->assertOk()->assertSee('Test Hospital');
        $this->post('/need/health.birth/near?lang=sw', ['latitude' => -0.151, 'longitude' => 36.151])->assertSee('Chaguo bora');
        $this->assertSame(3, (int) DB::table('nf_search_counts')->sum('total'));
    }

    public function test_bad_input_is_handled(): void
    {
        $this->get('/need/health.nothing')->assertNotFound()->assertSee('tel:999', false);
        $this->get('/need/health.birth/area/999')->assertNotFound();
        foreach ([500, 'x', '1e1000000000', ['1'], "1\n"] as $bad) {
            $this->post('/need/health.birth/near', ['latitude' => $bad, 'longitude' => '36.1'])->assertRedirect('/need/health.birth');
        }
    }

    public function test_emergency_numbers_survive_a_broken_database(): void
    {
        Schema::drop('nf_area_provider');
        Schema::drop('nf_status_updates');
        Schema::drop('users');
        Schema::drop('nf_providers');
        Schema::drop('nf_areas');

        $this->get('/')->assertOk()->assertSee('tel:922', false);
        $this->get('/need/health.birth')->assertOk()->assertSee('tel:922', false);
        $this->get('/need/health.birth/area/1')->assertStatus(503)->assertSee('tel:922', false);
        $this->post('/need/health.birth/near', ['latitude' => -0.15, 'longitude' => 36.15])->assertStatus(503)->assertSee('tel:922', false);
    }

    public function test_provider_text_cannot_inject_markup_and_security_headers_are_set(): void
    {
        $area = $this->area();
        $this->provider(['name' => '<script>alert(1)</script>', 'landmark' => '"><img src=x>']);

        $this->get("/need/health.birth/area/{$area->id}")
            ->assertDontSee('<script>alert', false)->assertDontSee('<img src=x', false)
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString("default-src 'self'", $this->get('/')->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $this->get('/staff/login')->headers->get('Cache-Control'));
    }

    public function test_sign_in_is_required_and_guessing_is_slowed(): void
    {
        foreach (['/staff', '/staff/providers', '/staff/gaps', '/staff/password'] as $url) {
            $this->get($url)->assertRedirect('/staff/login');
        }

        $user = $this->user();
        foreach (range(1, 5) as $i) {
            $this->post('/staff/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/staff/login', ['email' => $user->email, 'password' => 'a-long-test-password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(2)->minutes();
        $this->post('/staff/login', ['email' => strtoupper($user->email), 'password' => 'a-long-test-password'])->assertRedirect('/staff/password'); // back to where they were headed
        $this->assertAuthenticatedAs($user);
        $this->post('/staff/logout')->assertRedirect('/staff/login');
        $this->assertGuest();
    }

    public function test_a_provider_can_only_report_its_own_status(): void
    {
        $mine = $this->provider();
        $other = $this->provider();
        $this->actingAs($this->user('provider', $mine));

        $this->get('/staff')->assertOk()->assertSee($mine->name);
        $this->post('/staff/status', ['status' => 'busy', 'provider_id' => $other->id])->assertRedirect('/staff');
        $this->post('/staff/status', ['status' => 'closed-forever'])->assertSessionHasErrors('status');

        $this->assertSame([$mine->id], StatusUpdate::pluck('provider_id')->all());

        $this->get('/staff/providers')->assertForbidden();
        $this->get("/staff/providers/{$other->id}")->assertForbidden();
        $this->put("/staff/providers/{$mine->id}", $this->form($mine))->assertForbidden();
        $this->post("/staff/providers/{$mine->id}/verify")->assertForbidden();
        $this->post("/staff/providers/{$other->id}/users", ['name' => 'x', 'email' => 'x@example.test'])->assertForbidden();
    }

    public function test_admin_manages_providers_and_changes_need_checking_again(): void
    {
        $this->area();
        $provider = $this->provider(['landmark' => 'Gate']);
        $this->actingAs($this->user('admin'));

        foreach (['/staff/providers', '/staff/providers/new', "/staff/providers/{$provider->id}", '/staff/areas', '/staff/gaps', '/staff/password'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->put("/staff/providers/{$provider->id}", $this->form($provider, ['landmark' => 'Blue gate']))->assertSessionHasNoErrors();
        $this->assertNotNull($provider->fresh()->verified_on, 'a landmark edit keeps verification');

        $this->put("/staff/providers/{$provider->id}", $this->form($provider, ['phone' => '0711 111111', 'verified_on' => '2020-01-01']));
        $this->assertNull($provider->fresh()->verified_on, 'a new number must be checked');

        $this->post("/staff/providers/{$provider->id}/verify");
        $this->assertNotNull($provider->fresh()->verified_on);

        $this->post('/staff/providers', $this->form($provider, ['code' => 'new-one', 'verified_on' => '2020-01-01']))->assertSessionHasNoErrors();
        $this->assertNull(Provider::where('code', 'new-one')->value('verified_on'));

        $this->post('/staff/providers', $this->form($provider))->assertSessionHasErrors('code');
        $this->put("/staff/providers/{$provider->id}", $this->form($provider, ['overflow_provider_id' => $provider->id]))->assertSessionHasErrors('overflow_provider_id');
        $this->post('/staff/providers', $this->form($provider, ['code' => 'bad', 'phone' => 'javascript:alert(1)']))->assertSessionHasErrors('phone');
    }

    public function test_admin_creates_resets_and_removes_sign_ins(): void
    {
        $provider = $this->provider();
        $admin = $this->user('admin');
        $this->actingAs($admin);

        $this->post("/staff/providers/{$provider->id}/users", ['name' => 'Nurse', 'email' => 'Nurse@Example.test', 'role' => 'admin']);
        $user = User::where('email', 'nurse@example.test')->firstOrFail();
        $this->assertSame('provider', $user->role);
        $this->assertTrue(Hash::check(session('password'), $user->password));

        $old = $user->password;
        $this->post("/staff/users/{$user->id}/password");
        $this->assertNotSame($old, $user->fresh()->password);

        $this->post("/staff/users/{$admin->id}/password")->assertForbidden();
        $this->delete("/staff/users/{$admin->id}")->assertForbidden();
        $this->delete("/staff/users/{$user->id}");
        $this->assertNull($user->fresh());
    }

    public function test_changing_a_password(): void
    {
        $user = $this->user('admin');
        $this->post('/staff/login', ['email' => $user->email, 'password' => 'a-long-test-password']);

        $this->put('/staff/password', ['current_password' => 'wrong', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])->assertSessionHasErrors('current_password');
        $this->put('/staff/password', ['current_password' => 'a-long-test-password', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->put('/staff/password', ['current_password' => 'a-long-test-password', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])->assertRedirect('/staff');

        $this->assertTrue(Hash::check('another-long-password', $user->fresh()->password));
        $this->get('/staff/providers')->assertOk(); // this device stays signed in
    }

    public function test_make_admin_command_and_status_cleanup(): void
    {
        $this->artisan('nafasi:make-admin', ['email' => 'a@example.test'])->expectsQuestion('Password (12+ characters)', 'short')->assertFailed();
        $this->artisan('nafasi:make-admin', ['email' => 'a@example.test'])->expectsQuestion('Password (12+ characters)', 'a-long-test-password')->assertSuccessful();
        $this->assertTrue(User::firstOrFail()->isAdmin());

        $provider = $this->provider();
        $provider->reportStatus('busy', now()->subDays(40));
        $provider->reportStatus('busy');
        $this->artisan('model:prune', ['--model' => [StatusUpdate::class]])->assertSuccessful();
        $this->assertSame(1, StatusUpdate::count());
    }
}
