<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    private function student(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => User::ROLE_STUDENT], $attributes));
    }

    public function test_explorer_page_mounts_the_vue_app_with_config(): void
    {
        $this->get('/explorer')
            ->assertOk()
            ->assertSee('id="event-explorer"', false)
            ->assertSee('data-api-base=', false)
            ->assertSee('data-csrf-token=', false);
    }

    public function test_index_returns_a_paginated_collection(): void
    {
        Event::factory()->open()->count(3)->create();

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id', 'user_id', 'title', 'description', 'category', 'starts_at',
                    'starts_at_label', 'venue', 'capacity', 'registered',
                    'seats_left', 'full', 'status',
                ]],
                'links',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    public function test_dates_are_iso_8601(): void
    {
        Event::factory()->open()->create(['starts_at' => '2026-12-31 18:30:00']);

        $response = $this->getJson('/api/v1/events');

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            $response->json('data.0.starts_at')
        );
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

        $this->getJson('/api/v1/events?q=Sports')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/events?category=Technology')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Technology Talk');

        $this->getJson('/api/v1/events?availability=full')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Full Sports Day')
            ->assertJsonPath('data.0.seats_left', 0)
            ->assertJsonPath('data.0.full', true);
    }

    public function test_sort_accepts_allowlisted_fields_and_rejects_others(): void
    {
        Event::factory()->open()->create(['title' => 'Zeta', 'capacity' => 5]);
        Event::factory()->open()->create(['title' => 'Alpha', 'capacity' => 50]);

        $this->getJson('/api/v1/events?sort=title&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Alpha');

        $this->getJson('/api/v1/events?sort=capacity&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Alpha');

        $rejected = $this->getJson('/api/v1/events?sort=password');
        $rejected->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['code', 'message', 'details' => ['sort'], 'correlation_id']]);
    }

    public function test_show_returns_one_event_and_404_for_unknown_ids(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        Registration::factory()->count(2)->create(['event_id' => $event->id]);

        $this->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.registered', 2)
            ->assertJsonPath('data.seats_left', 8);

        $this->getJson('/api/v1/events/9999')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
        $this->getJson('/api/v1/events/abc')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_registration_is_created_for_the_signed_in_student(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        $student = $this->student(['name' => 'Aina Rahman', 'email' => 'aina@example.test']);

        $response = $this->actingAs($student)->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'physical',
            'terms' => '1',
            'name' => 'Somebody Else',
            'email' => 'somebody.else@example.test',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'aina@example.test')
            ->assertJsonPath('data.name', 'Aina Rahman')
            ->assertJsonPath('event.registered', 1)
            ->assertJsonPath('event.seats_left', 9);

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'user_id' => $student->id,
            'email' => 'aina@example.test',
        ]);
        $this->assertDatabaseMissing('registrations', ['email' => 'somebody.else@example.test']);
    }

    public function test_invalid_registration_returns_422_with_field_errors(): void
    {
        $event = Event::factory()->open()->create();
        $student = $this->student();

        $response = $this->actingAs($student)->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'teleport',
            'terms' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['code', 'message', 'details', 'correlation_id']]);
        $this->assertArrayHasKey('attendance_mode', $response->json('error.details'));
        $this->assertArrayHasKey('terms', $response->json('error.details'));
        $this->assertSame($response->headers->get('X-Correlation-ID'), $response->json('error.correlation_id'));

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_duplicate_registration_returns_409_conflict(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        $student = $this->student(['email' => 'aina@example.test']);

        Registration::factory()->create([
            'event_id' => $event->id,
            'email' => 'aina@example.test',
            'user_id' => $student->id,
        ]);

        $this->actingAs($student)
            ->postJson("/api/v1/events/{$event->id}/registrations", [
                'attendance_mode' => 'physical',
                'terms' => '1',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'duplicate_registration')
            ->assertJsonPath('error.message', 'This email is already registered for this event.');

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_full_event_returns_409_conflict(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 1]);
        $student = $this->student();

        Registration::factory()->create([
            'event_id' => $event->id,
            'email' => 'first@example.test',
        ]);

        $this->actingAs($student)
            ->postJson("/api/v1/events/{$event->id}/registrations", [
                'attendance_mode' => 'online',
                'terms' => '1',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'event_full')
            ->assertJsonPath('error.message', 'This event is full.');

        $this->assertDatabaseCount('registrations', 1);
    }
}
