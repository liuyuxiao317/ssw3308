<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_list_returns_ok(): void
    {
        $event = Event::factory()->open()->create([
            'title' => 'CTF Competition',
            'category' => 'Technology',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Campus Events Portal')
            ->assertSee('CTF Competition')
            ->assertSee('Event Schedule')
            ->assertSee('event-card')
            ->assertSee('Technology')
            ->assertSee($event->venue);
    }

    public function test_known_event_detail_returns_ok(): void
    {
        $event = Event::factory()->open()->create();

        $this->get('/events/'.$event->id)
            ->assertOk()
            ->assertSee($event->title)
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
        $event = Event::factory()->open()->create();

        $response = $this->from('/events/'.$event->id)->post('/registrations', [
            'name' => '',
            'email' => 'not-an-email',
            'event_id' => 999999,
            'attendance_mode' => 'teleport',
            'terms' => '',
        ]);

        $response->assertRedirect('/events/'.$event->id);
        $response->assertSessionHasErrors([
            'name',
            'email',
            'event_id',
            'attendance_mode',
            'terms',
        ]);

        $this->assertDatabaseCount('registrations', 0);
        $this->get('/registrations/success')->assertNotFound();
    }

    public function test_valid_registration_reaches_confirmation_page(): void
    {
        $event = Event::factory()->open()->create();

        $response = $this->post('/registrations', [
            'name' => 'Aina Rahman',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'physical',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('registrations.success'));

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'email' => 'aina@example.test',
        ]);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee($event->title);
    }

    public function test_user_input_is_escaped_on_confirmation_page(): void
    {
        $event = Event::factory()->open()->create();

        $response = $this->post('/registrations', [
            'name' => '<script>alert(1)</script>',
            'email' => 'x@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'online',
            'terms' => '1',
        ]);

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
