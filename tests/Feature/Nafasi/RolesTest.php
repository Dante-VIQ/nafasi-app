<?php

namespace Tests\Feature\Nafasi;

use App\Models\User;
use App\Nafasi\Models\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $role, ?Provider $p = null, string $email = null): User
    {
        $u = (new User)->forceFill(['name' => ucfirst($role), 'email' => $email ?? $role.'@example.test', 'password' => 'a-long-test-password', 'role' => $role, 'provider_id' => $p?->id]);
        $u->save();

        return $u;
    }

    private function hospital(): Provider
    {
        return Provider::create(['code' => 'h', 'name' => 'Test Hospital', 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => -0.15, 'longitude' => 36.15,
            'phone' => '0700 000000', 'open_24h' => true, 'capabilities' => ['delivery'], 'verified_on' => now()->toDateString(), 'is_active' => true]);
    }

    public function test_each_role_can_sign_in_and_sees_its_own_navbar(): void
    {
        $p = $this->hospital();
        $cases = [
            'admin' => [$this->make('admin'), '/staff/providers', ['Providers', 'Areas', 'Gaps', 'Password', 'Sign out']],
            'provider' => [$this->make('provider', $p), '/staff', ['Password', 'Sign out']],
        ];

        foreach ($cases as $role => [$user, $landing, $links]) {
            $this->post('/staff/login', ['email' => $user->email, 'password' => 'a-long-test-password'])->assertRedirect($landing === '/staff/providers' ? '/staff' : '/staff');
            $page = $this->get($landing)->assertOk();
            foreach ($links as $link) {
                $page->assertSee($link);
            }
            if ($role === 'provider') {
                $page->assertDontSee('>Providers<', false)->assertDontSee('>Gaps<', false)->assertSee('Test Hospital');
            }
            $this->post('/staff/logout');
        }
    }

    public function test_unlinked_and_unknown_roles_get_nothing_useful(): void
    {
        $this->actingAs($this->make('provider'));
        $this->get('/staff')->assertOk()->assertSee('not linked');
        $this->post('/staff/status', ['status' => 'busy'])->assertForbidden();
        $this->get('/staff/providers')->assertForbidden();

        $this->flushSession();
        $this->actingAs($this->make('tenant', null, 'tenant@example.test'));
        $this->get('/staff/providers')->assertForbidden();
        $this->get('/staff/areas')->assertForbidden();
    }

    public function test_a_removed_provider_takes_its_sign_ins_with_it_and_the_public_can_find_the_staff_link(): void
    {
        $p = $this->hospital();
        $u = $this->make('provider', $p);
        $p->delete();
        $this->assertNull($u->fresh());

        $this->get('/')->assertSee('/staff/login', false);
        $this->get('/staff/login')->assertOk()->assertSee('Staff sign in');
    }

    private function details(Provider $p, array $changes = []): array
    {
        return $changes + ['phone' => $p->phone, 'landmark' => 'Gate', 'latitude' => (string) $p->latitude, 'longitude' => (string) $p->longitude,
            'capabilities' => $p->capabilities, 'open_24h' => '1'];
    }

    public function test_facility_admin_edits_only_its_own_facility(): void
    {
        $mine = $this->hospital();
        $other = Provider::create(['code' => 'o', 'name' => 'Other', 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => -0.2, 'longitude' => 36.1,
            'phone' => '0711 111111', 'open_24h' => true, 'capabilities' => ['delivery'], 'verified_on' => now()->toDateString(), 'is_active' => true]);
        $this->actingAs($this->make('facility_admin', $mine));

        $this->get('/staff/facility')->assertOk()->assertSee('Test Hospital')->assertSee('Our details');
        $this->get('/staff/providers')->assertForbidden();
        $this->get("/staff/providers/{$other->id}")->assertForbidden();

        // harmless change keeps the listing public; extra fields in the request are ignored
        $this->put('/staff/facility', $this->details($mine, ['landmark' => 'Blue gate', 'name' => 'Hacked', 'code' => 'x', 'is_active' => '0', 'verified_on' => '2020-01-01', 'provider_id' => $other->id, 'county' => 'Elsewhere']))->assertSessionHasNoErrors();
        $fresh = $mine->fresh();
        $this->assertSame(['Test Hospital', 'h', true, 'Nakuru', 'Blue gate'], [$fresh->name, $fresh->code, $fresh->is_active, $fresh->county, $fresh->landmark]);
        $this->assertNotNull($fresh->verified_on);
        $this->assertSame('0711 111111', $other->fresh()->phone);

        // a new phone number must be checked again; SMS phones are saved
        $this->put('/staff/facility', $this->details($mine, ['phone' => '0722 222222', 'status_phones' => '0733 333333']))->assertSessionHas('done');
        $this->assertNull($mine->fresh()->verified_on);
        $this->assertSame(['+254733333333'], $mine->statusSenders()->pluck('phone')->all());
        $this->put('/staff/facility', $this->details($mine, ['phone' => 'javascript:alert(1)']))->assertSessionHasErrors('phone');
    }

    public function test_facility_admin_manages_only_its_own_staff(): void
    {
        $mine = $this->hospital();
        $other = Provider::create(['code' => 'o', 'name' => 'Other', 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => -0.2, 'longitude' => 36.1,
            'phone' => '0711 111111', 'open_24h' => true, 'capabilities' => ['delivery'], 'verified_on' => now()->toDateString(), 'is_active' => true]);
        $theirStaff = $this->make('provider', $other, 'theirs@example.test');
        $admin = $this->make('admin');
        $me = $this->make('facility_admin', $mine, 'me@example.test');
        $this->actingAs($me);

        $this->post('/staff/facility/users', ['name' => 'Nurse', 'email' => 'Nurse@Example.test', 'role' => 'admin', 'provider_id' => $other->id])->assertSessionHas('password');
        $nurse = User::where('email', 'nurse@example.test')->firstOrFail();
        $this->assertSame(['provider', $mine->id], [$nurse->role, $nurse->provider_id]);

        $this->post("/staff/facility/users/{$nurse->id}/password")->assertSessionHas('password');
        foreach ([$theirStaff, $admin, $me] as $forbidden) {
            $this->post("/staff/facility/users/{$forbidden->id}/password")->assertForbidden();
            $this->delete("/staff/facility/users/{$forbidden->id}")->assertForbidden();
        }
        $this->delete("/staff/facility/users/{$nurse->id}");
        $this->assertNull($nurse->fresh());

        // plain staff and the other roles cannot reach it
        foreach ([$this->make('provider', $mine, 'staff@example.test'), $admin] as $user) {
            $this->flushSession();
            $this->actingAs($user);
            $this->get('/staff/facility')->assertForbidden();
            $this->post('/staff/facility/users', ['name' => 'x', 'email' => 'x@example.test'])->assertForbidden();
        }
    }

    public function test_site_admin_can_make_a_facility_admin_and_staff_limit_holds(): void
    {
        $p = $this->hospital();
        $this->actingAs($this->make('admin'));
        $this->post("/staff/providers/{$p->id}/users", ['name' => 'Boss', 'email' => 'boss@example.test', 'role' => 'facility_admin']);
        $this->assertSame('facility_admin', User::where('email', 'boss@example.test')->value('role'));
        $this->post("/staff/providers/{$p->id}/users", ['name' => 'Bad', 'email' => 'bad@example.test', 'role' => 'admin'])->assertSessionHasErrors('role');

        $this->flushSession();
        $this->actingAs(User::where('email', 'boss@example.test')->first());
        foreach (range(1, 9) as $i) {
            $this->post('/staff/facility/users', ['name' => 'S', 'email' => "s{$i}@example.test"])->assertSessionHasNoErrors();
        }
        $this->post('/staff/facility/users', ['name' => 'S', 'email' => 'over@example.test'])->assertStatus(422);
    }
}
