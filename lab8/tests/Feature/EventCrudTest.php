<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    private function organizer(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => User::ROLE_ORGANIZER], $attributes));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Robotics Demo',
            'description' => 'Student robots run a small obstacle course.',
            'category' => 'Technology',
            'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'venue' => 'Engineering Lab',
            'capacity' => 30,
            'status' => 'open',
        ], $overrides);
    }

    public function test_organizer_can_create_an_event(): void
    {
        $organizer = $this->organizer();

        $response = $this->actingAs($organizer)->post('/events', $this->payload());

        $response->assertRedirect();

        $this->assertDatabaseHas('events', [
            'title' => 'Robotics Demo',
            'status' => 'open',
            'user_id' => $organizer->id,
        ]);

        $this->get('/')->assertOk()->assertSee('Robotics Demo');
    }

    public function test_create_rejects_invalid_input(): void
    {
        $this->actingAs($this->organizer());

        $response = $this->from('/events/create')->post('/events', $this->payload([
            'title' => '',
            'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'capacity' => 0,
            'status' => 'cancelled',
        ]));

        $response->assertRedirect('/events/create');
        $response->assertSessionHasErrors(['title', 'starts_at', 'capacity', 'status']);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_organizer_can_update_an_event(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->create(['title' => 'Old title', 'capacity' => 10, 'user_id' => $organizer->id]);

        $response = $this->actingAs($organizer)->put('/events/'.$event->id, $this->payload([
            'title' => 'New title',
            'capacity' => 55,
        ]));

        $response->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'New title',
            'capacity' => 55,
        ]);
    }

    public function test_deleting_an_event_removes_its_registrations(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->open()->create(['user_id' => $organizer->id]);
        Registration::factory()->count(2)->create(['event_id' => $event->id]);

        $response = $this->actingAs($organizer)->delete('/events/'.$event->id);

        $response->assertRedirect(route('events.index'));

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_guest_cannot_create_or_change_events(): void
    {
        $event = Event::factory()->create();

        $this->post('/events', $this->payload())->assertRedirect('/login');
        $this->put('/events/'.$event->id, $this->payload(['title' => 'Hacked']))->assertRedirect('/login');
        $this->delete('/events/'.$event->id)->assertRedirect('/login');

        $this->assertDatabaseHas('events', ['id' => $event->id, 'title' => $event->title]);
        $this->assertDatabaseCount('events', 1);
    }

    public function test_student_cannot_create_or_delete_events(): void
    {
        $event = Event::factory()->create();
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student)->post('/events', $this->payload())->assertForbidden();
        $this->actingAs($student)->delete('/events/'.$event->id)->assertForbidden();

        $this->assertDatabaseCount('events', 1);
    }

    public function test_organizer_cannot_update_or_delete_another_organizers_event(): void
    {
        $owner = $this->organizer();
        $other = $this->organizer();
        $event = Event::factory()->create(['title' => 'Owner event', 'user_id' => $owner->id]);

        $this->actingAs($other)->put('/events/'.$event->id, $this->payload(['title' => 'Stolen']))->assertForbidden();
        $this->actingAs($other)->delete('/events/'.$event->id)->assertForbidden();

        $this->assertDatabaseHas('events', ['id' => $event->id, 'title' => 'Owner event']);
    }

    public function test_index_filters_by_status_and_search_term(): void
    {
        Event::factory()->open()->create(['title' => 'Open Badminton']);
        Event::factory()->closed()->create(['title' => 'Closed Debate']);

        $this->get('/?status=open')
            ->assertOk()
            ->assertSee('Open Badminton')
            ->assertDontSee('Closed Debate');

        $this->get('/?q=Debate')
            ->assertOk()
            ->assertSee('Closed Debate')
            ->assertDontSee('Open Badminton');
    }

    public function test_index_paginates_nine_events_per_page(): void
    {
        Event::factory()->open()->count(11)->create();

        $response = $this->get('/');

        $response->assertOk();
        $this->assertCount(9, $response->viewData('events'));
    }
}
