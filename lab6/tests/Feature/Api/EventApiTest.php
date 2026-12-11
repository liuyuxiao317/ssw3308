<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_explorer_page_mounts_the_vue_app_with_config(): void
    {
        $response = $this->get('/explorer');

        $response->assertOk()
            ->assertSee('id="event-explorer"', false)
            ->assertSee('data-api-base=', false)
            ->assertSee('data-csrf-token=', false);
    }

    public function test_index_returns_a_paginated_collection(): void
    {
        Event::factory()->open()->count(3)->create();

        $response = $this->getJson('/api/events');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id', 'title', 'description', 'category', 'starts_at',
                    'starts_at_label', 'venue', 'capacity', 'registered',
                    'seats_left', 'full', 'status',
                ]],
                'links',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    public function test_index_applies_search_category_and_availability_filters(): void
    {
        Event::factory()->open()->create([
            'title' => 'Open Sports Day',
            'category' => 'Sports',
            'capacity' => 5,
        ]);

        $full = Event::factory()->open()->create([
            'title' => 'Full Sports Day',
            'category' => 'Sports',
            'capacity' => 1,
        ]);

        Event::factory()->open()->create([
            'title' => 'Technology Talk',
            'category' => 'Technology',
            'venue' => 'Lecture Hall',
        ]);

        Registration::factory()->create(['event_id' => $full->id]);

        $this->getJson('/api/events?q=Sports')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/events?category=Technology')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Technology Talk');

        $this->getJson('/api/events?availability=full')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Full Sports Day')
            ->assertJsonPath('data.0.seats_left', 0)
            ->assertJsonPath('data.0.full', true);
    }

    public function test_show_returns_one_event_and_404_for_unknown_ids(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        Registration::factory()->count(2)->create(['event_id' => $event->id]);

        $this->getJson("/api/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.registered', 2)
            ->assertJsonPath('data.seats_left', 8);

        $this->getJson('/api/events/9999')->assertNotFound();
        $this->getJson('/api/events/abc')->assertNotFound();
    }

    public function test_registration_is_created_and_returns_updated_capacity(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);

        $response = $this->postJson('/api/registrations', [
            'name' => 'Aina Rahman',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'physical',
            'terms' => '1',
        ]);

        $response->assertCreated()
            ->assertJsonPath('event.registered', 1)
            ->assertJsonPath('event.seats_left', 9)
            ->assertJsonPath('registration.email', 'aina@example.test');

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'email' => 'aina@example.test',
        ]);
    }

    public function test_invalid_registration_returns_422_with_field_errors(): void
    {
        $event = Event::factory()->open()->create();

        $response = $this->postJson('/api/registrations', [
            'name' => '',
            'email' => 'not-an-email',
            'event_id' => $event->id,
            'attendance_mode' => 'teleport',
            'terms' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'attendance_mode', 'terms']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_duplicate_registration_returns_422_on_email(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'email' => 'aina@example.test',
        ]);

        $this->postJson('/api/registrations', [
            'name' => 'Aina Rahman',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'physical',
            'terms' => '1',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_full_event_returns_422_on_event_id(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 1]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'email' => 'first@example.test',
        ]);

        $this->postJson('/api/registrations', [
            'name' => 'Second Person',
            'email' => 'second@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'online',
            'terms' => '1',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['event_id']);

        $this->assertDatabaseCount('registrations', 1);
    }
}
