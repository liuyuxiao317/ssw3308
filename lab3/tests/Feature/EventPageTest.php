<?php

namespace Tests\Feature;

use App\Support\EventCatalog;
use Tests\TestCase;

class EventPageTest extends TestCase
{
    public function test_event_list_returns_ok(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Campus Events Portal')
            ->assertSee('CTF Competition')
            ->assertSee('Event Schedule')
            // Lab 2 cards and category badges are preserved.
            ->assertSee('event-card')
            ->assertSee('Technology')
            ->assertSee('Academic');
    }

    public function test_known_event_detail_returns_ok(): void
    {
        $event = EventCatalog::all()[0];

        $this->get('/events/'.$event['id'])
            ->assertOk()
            ->assertSee($event['title'])
            ->assertSee('Register Your Interest');
    }

    public function test_unknown_event_detail_returns_404(): void
    {
        $this->get('/events/999')->assertNotFound();
    }

    public function test_non_numeric_event_id_returns_404(): void
    {
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_invalid_registration_redirects_back_with_errors(): void
    {
        $response = $this->from('/events/1')->post('/registrations', [
            'name' => '',
            'email' => 'not-an-email',
            'event_id' => 999,
            'attendance_mode' => 'teleport',
            'terms' => '',
        ]);

        $response->assertRedirect('/events/1');
        $response->assertSessionHasErrors([
            'name',
            'email',
            'event_id',
            'attendance_mode',
            'terms',
        ]);

        // An invalid submission must never reach the confirmation page.
        $this->get('/registrations/success')->assertNotFound();
    }

    public function test_valid_registration_reaches_confirmation_page(): void
    {
        $response = $this->post('/registrations', [
            'name' => 'Aina Rahman',
            'email' => 'aina@example.test',
            'event_id' => 1,
            'attendance_mode' => 'physical',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('registrations.success'));
        $response->assertSessionHas('registration.name', 'Aina Rahman');

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Aina Rahman');
    }

    public function test_user_input_is_escaped_on_confirmation_page(): void
    {
        $response = $this->post('/registrations', [
            'name' => '<script>alert(1)</script>',
            'email' => 'x@example.test',
            'event_id' => 2,
            'attendance_mode' => 'online',
            'terms' => '1',
        ]);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
