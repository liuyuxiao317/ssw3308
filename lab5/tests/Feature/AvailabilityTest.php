<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_availability_endpoint_returns_counts(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);
        Registration::factory()->count(3)->create(['event_id' => $event->id]);

        $this->getJson("/events/{$event->id}/availability")
            ->assertOk()
            ->assertJson([
                'id' => $event->id,
                'capacity' => 10,
                'registered' => 3,
                'seats_left' => 7,
                'full' => false,
            ]);
    }

    public function test_availability_endpoint_reports_a_full_event(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 1]);
        Registration::factory()->create(['event_id' => $event->id]);

        $this->getJson("/events/{$event->id}/availability")
            ->assertOk()
            ->assertJson([
                'seats_left' => 0,
                'full' => true,
            ]);
    }

    public function test_availability_endpoint_returns_404_for_unknown_event(): void
    {
        $this->getJson('/events/9999/availability')->assertNotFound();
    }

    public function test_availability_endpoint_returns_404_for_non_numeric_id(): void
    {
        $this->getJson('/events/abc/availability')->assertNotFound();
    }

    public function test_index_filters_by_category_and_availability(): void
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

        Registration::factory()->create(['event_id' => $full->id]);

        $this->get('/?category=Sports')
            ->assertOk()
            ->assertSee('Open Sports Day')
            ->assertSee('Full Sports Day');

        $this->get('/?availability=available')
            ->assertOk()
            ->assertSee('Open Sports Day')
            ->assertDontSee('Full Sports Day');

        $this->get('/?availability=full')
            ->assertOk()
            ->assertSee('Full Sports Day')
            ->assertDontSee('Open Sports Day');
    }
}
