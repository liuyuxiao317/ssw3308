<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_valid_credentials_returns_the_user_and_authenticates(): void
    {
        $user = User::factory()->create([
            'email' => 'student.a@example.test',
            'role' => User::ROLE_STUDENT,
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'student.a@example.test',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'student')
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->get('/login')->assertOk();
        $before = session()->getId();

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_message(): void
    {
        User::factory()->create(['email' => 'known@example.test', 'password' => 'password']);

        $wrong = $this->postJson('/api/v1/login', [
            'email' => 'known@example.test',
            'password' => 'not-the-password',
        ]);

        $unknown = $this->postJson('/api/v1/login', [
            'email' => 'nobody@example.test',
            'password' => 'not-the-password',
        ]);

        $wrong->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');
        $unknown->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');

        $this->assertSame(
            $wrong->json('error.details.email'),
            $unknown->json('error.details.email')
        );
        $this->assertSame(
            ['These credentials do not match our records.'],
            $wrong->json('error.details.email')
        );
        $this->assertGuest();
    }

    public function test_me_requires_authentication_and_returns_the_user_when_signed_in(): void
    {
        $this->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'unauthenticated');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password');
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);

        $this->postJson('/api/v1/logout')->assertNoContent();

        $this->assertGuest();
        $this->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_web_login_form_signs_in_and_logout_redirects_home(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('explorer'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('events.index'));
        $this->assertGuest();
    }

    public function test_guests_are_redirected_away_from_the_web_login_page_only_when_signed_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');

        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect();
    }
}
