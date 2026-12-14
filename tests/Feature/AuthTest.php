<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\DatabaseTestCase;

class AuthTest extends DatabaseTestCase
{
    public function test_registration_normalizes_email_and_ignores_privileged_fields(): void
    {
        $input = [
            'nama' => 'Pemilih Baru', 'email' => 'BARU@example.com', 'no_hp' => '08100000000',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
            'role' => 'admin', 'status' => 'Nonaktif',
        ];

        $this->post(route('register.store'), $input)->assertRedirect(route('login'));
        $user = User::query()->sole();
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('pemilih', $user->role);
        $this->assertSame('Aktif', $user->status);
        $this->assertTrue(Hash::check($input['password'], $user->password));
        $this->assertGuest();
        $this->post(route('register.store'), $input)->assertSessionHasErrors('email');
    }

    public function test_login_restricts_inactive_users_and_logout_revokes_access(): void
    {
        $user = User::factory()->create();
        $input = ['email' => $user->email, 'password' => 'password'];

        $this->post(route('login.store'), array_replace($input, ['password' => 'wrong']))->assertSessionHasErrors('email');
        $user->forceFill(['status' => 'Nonaktif'])->save();
        $this->post(route('login.store'), $input)->assertSessionHasErrors('email');
        $this->assertGuest();
        $user->forceFill(['status' => 'Aktif'])->save();

        $this->get(route('voting.show', ['kontestan' => 12, 'source' => 'profil']))->assertRedirect(route('login'));
        $this->post(route('login.store'), $input)->assertRedirect(route('voting.show', ['kontestan' => 12]));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('voting.show'))->assertRedirect(route('login'));
    }

    public function test_admin_login_and_dashboard_require_active_admin_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $voter = User::factory()->create();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->withoutVite()->get(route('admin.dashboard'))->assertOk();
        $this->get(route('voting.show'))->assertForbidden();
        $this->actingAs($voter)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_login_throttles_repeated_failed_attempts(): void
    {
        $user = User::factory()->create();
        $route = route('login.store');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post($route, ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post($route, ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
