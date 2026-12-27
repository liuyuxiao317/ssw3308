<?php

namespace Tests\Feature;

use App\Exceptions\ApiErrorRenderer;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;


class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Security Test Event',
            'description' => 'Created by SecurityTest.',
            'category' => 'Technology',
            'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'venue' => 'Lab 1',
            'capacity' => 10,
            'status' => 'open',
        ], $overrides);
    }

    private function student(): User
    {
        return User::factory()->create(['role' => User::ROLE_STUDENT]);
    }

    private function organizer(): User
    {
        return User::factory()->create(['role' => User::ROLE_ORGANIZER]);
    }



    public function test_api_state_changing_request_without_csrf_token_is_rejected(): void
    {
       
        $this->app['env'] = 'local';

        try {
            $response = $this->postJson('/api/v1/login', [
                'email' => 'student.a@example.test',
                'password' => 'password',
            ]);

            $response->assertStatus(419)
                ->assertJsonPath('error.code', 'csrf_token_mismatch');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_web_login_form_without_csrf_token_is_rejected(): void
    {
        $this->app['env'] = 'local';

        try {
            $this->post('/login', [
                'email' => 'student.a@example.test',
                'password' => 'password',
            ])->assertStatus(419);
        } finally {
            $this->app['env'] = 'testing';
        }
    }


    public function test_mass_assignment_attempts_are_ignored_on_event_create(): void
    {
        $owner = $this->organizer();
        $other = $this->organizer();

        $response = $this->actingAs($owner)->postJson('/api/v1/events', array_merge($this->eventPayload(), [
            'user_id' => $other->id,
            'id' => 9999,
        ]));

        $response->assertCreated()->assertJsonPath('data.user_id', $owner->id);
        $this->assertDatabaseMissing('events', ['id' => 9999]);
        $this->assertDatabaseHas('events', ['title' => 'Security Test Event', 'user_id' => $owner->id]);
    }

    public function test_registration_identity_cannot_be_tampered_with(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        $victim = User::factory()->create(['role' => User::ROLE_STUDENT, 'email' => 'victim@example.test']);
        $attacker = User::factory()->create(['role' => User::ROLE_STUDENT, 'email' => 'attacker@example.test']);

        $this->actingAs($attacker)->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'online',
            'terms' => '1',
            'user_id' => $victim->id,
            'name' => $victim->name,
            'email' => $victim->email,
        ])->assertCreated()->assertJsonPath('data.email', $attacker->email);

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'user_id' => $attacker->id,
            'email' => $attacker->email,
        ]);
        $this->assertDatabaseMissing('registrations', [
            'event_id' => $event->id,
            'email' => $victim->email,
        ]);
    }

    

    public function test_event_title_is_escaped_in_the_blade_list(): void
    {
        $organizer = $this->organizer();

        $this->actingAs($organizer)->postJson('/api/v1/events', $this->eventPayload([
            'title' => '<script>alert("xss")</script>',
        ]))->assertCreated();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_blade_views_have_no_unescaped_output_or_inline_code(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $contents = $file->getContents();
            $name = $file->getRelativePathname();

            $this->assertStringNotContainsString('{!!', $contents, "{$name} uses unescaped output");
            $this->assertStringNotContainsString('onsubmit=', $contents, "{$name} uses an inline handler");
            $this->assertStringNotContainsString('onclick=', $contents, "{$name} uses an inline handler");
            $this->assertStringNotContainsString('<script', $contents, "{$name} contains an inline script");
        }
    }

    public function test_vue_templates_do_not_render_raw_html(): void
    {
        foreach (File::allFiles(resource_path('js/vue')) as $file) {
            $contents = $file->getContents();
            $name = $file->getRelativePathname();

            $this->assertStringNotContainsString('v-html', $contents, "{$name} uses v-html");
            $this->assertStringNotContainsString('innerHTML', $contents, "{$name} writes innerHTML");
        }
    }


    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429)
            ->assertJsonPath('error.code', 'too_many_requests');
    }


    public function test_security_headers_are_present_on_pages_and_api(): void
    {
        $page = $this->get('/');

        $page->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $csp = $page->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);

        $this->getJson('/api/v1/events')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    // ---------------------------------------------- errors do not leak details --

    public function test_unexpected_errors_never_leak_exception_details(): void
    {
        $request = Request::create('/api/v1/events', 'GET');
        $request->headers->set('Accept', 'application/json');

        $renderer = app(ApiErrorRenderer::class);
        $response = $renderer(new RuntimeException('SQLSTATE[HY000] password=topsecret'), $request);

        $this->assertSame(500, $response->getStatusCode());

        $body = (string) $response->getContent();
        $this->assertStringContainsString('server_error', $body);
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString('topsecret', $body);
    }


    public function test_a_student_cannot_read_another_students_registration(): void
    {
        $owner = $this->student();
        $intruder = $this->student();
        $event = Event::factory()->open()->create(['capacity' => 10]);

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $owner->id,
            'email' => $owner->email,
            'name' => $owner->name,
        ]);

        $this->actingAs($intruder)
            ->getJson("/api/v1/registrations/{$registration->id}")
            ->assertForbidden();

        $this->actingAs($intruder)
            ->getJson('/api/v1/registrations')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_an_organizer_cannot_update_or_delete_an_event_owned_by_another_user(): void
    {
        $owner = $this->organizer();
        $intruder = $this->organizer();
        $event = Event::factory()->create(['title' => 'Owned event', 'user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->patchJson("/api/v1/events/{$event->id}", $this->eventPayload(['title' => 'Tampered']))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('events', ['id' => $event->id, 'title' => 'Owned event']);
    }



    public function test_env_example_is_a_safe_production_template(): void
    {
        $example = (string) file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('APP_ENV=production', $example);
        $this->assertStringContainsString('APP_DEBUG=false', $example);
        $this->assertStringContainsString('DB_PASSWORD=CHANGE_ME', $example);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $example);
        $this->assertStringContainsString('SESSION_HTTP_ONLY=true', $example);
        $this->assertStringContainsString('SESSION_SAME_SITE=lax', $example);

        $localPassword = (string) config('database.connections.mysql.password');
        $this->assertNotSame('', $localPassword);
        $this->assertStringNotContainsString($localPassword, $example);
    }

    public function test_tracked_docs_and_setup_sql_do_not_contain_the_database_password(): void
    {
        $password = (string) config('database.connections.mysql.password');
        $this->assertNotSame('', $password);

        foreach (['README.md', 'database/lab4-setup.sql', 'SECURITY-REVIEW.md', 'deployment-checklist.md', 'manual-test.md'] as $file) {
            if (! is_file(base_path($file))) {
                continue;
            }

            $this->assertStringNotContainsString($password, (string) file_get_contents(base_path($file)), $file);
        }
    }

    public function test_login_page_hides_the_demo_account_hint_in_production(): void
    {
        $this->get('/login')->assertOk()->assertSee('student.a@example.test');

        $this->app['env'] = 'production';

        try {
            $this->get('/login')
                ->assertOk()
                ->assertDontSee('student.a@example.test')
                ->assertDontSee('Demo accounts');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new \Database\Seeders\DatabaseSeeder())->run();
        } finally {
            $this->app['env'] = 'testing';
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('events', 0);
    }
}
