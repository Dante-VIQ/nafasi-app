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
}
