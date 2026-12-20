<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 7, Task 6 — the access matrix.
 *
 * Actors: guest, student A, student B, organiser owner, organiser non-owner.
 * Resources: an event owned by the owner organiser, a registration made by
 * student A, and a second event used for new registrations.
 */
class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $studentA;

    private User $studentB;

    private User $owner;

    private User $otherOrganizer;

    private Event $ownedEvent;

    private Event $otherEvent;

    private Registration $registrationByA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->studentA = User::factory()->create(['role' => User::ROLE_STUDENT, 'email' => 'student.a@example.test']);
        $this->studentB = User::factory()->create(['role' => User::ROLE_STUDENT, 'email' => 'student.b@example.test']);
        $this->owner = User::factory()->create(['role' => User::ROLE_ORGANIZER, 'email' => 'organizer.one@example.test']);
        $this->otherOrganizer = User::factory()->create(['role' => User::ROLE_ORGANIZER, 'email' => 'organizer.two@example.test']);

        $this->ownedEvent = Event::factory()->open()->create(['capacity' => 20, 'user_id' => $this->owner->id]);
        $this->otherEvent = Event::factory()->open()->create(['capacity' => 20, 'user_id' => $this->otherOrganizer->id]);

        $this->registrationByA = Registration::factory()->create([
            'event_id' => $this->ownedEvent->id,
            'user_id' => $this->studentA->id,
            'email' => $this->studentA->email,
            'name' => $this->studentA->name,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Matrix Event',
            'description' => 'Created by the access matrix test.',
            'category' => 'Technology',
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'venue' => 'Lab 1',
            'capacity' => 10,
            'status' => 'open',
        ], $overrides);
    }

    // ---- reads are public -------------------------------------------------

    public function test_guest_can_read_the_list_and_a_detail(): void
    {
        $this->getJson('/api/v1/events')->assertOk();
        $this->getJson("/api/v1/events/{$this->ownedEvent->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->ownedEvent->id);
    }

    // ---- everyone else is denied with the right status ---------------------

    public function test_guest_is_rejected_from_every_protected_endpoint_with_401(): void
    {
        $calls = [
            fn () => $this->postJson('/api/v1/events', $this->eventPayload()),
            fn () => $this->putJson("/api/v1/events/{$this->ownedEvent->id}", $this->eventPayload()),
            fn () => $this->deleteJson("/api/v1/events/{$this->ownedEvent->id}"),
            fn () => $this->postJson("/api/v1/events/{$this->otherEvent->id}/registrations", [
                'attendance_mode' => 'physical',
                'terms' => '1',
            ]),
            fn () => $this->getJson('/api/v1/registrations'),
            fn () => $this->getJson("/api/v1/registrations/{$this->registrationByA->id}"),
        ];

        foreach ($calls as $index => $call) {
            $response = $call();
            $response->assertStatus(401)
                ->assertJsonPath('error.code', 'unauthenticated');

            $this->assertNotEmpty($response->headers->get('X-Correlation-ID'), "call #{$index} lacks a correlation id");
        }
    }

    // ---- organiser role and ownership --------------------------------------

    public function test_organizer_owner_can_create_update_and_delete_their_event(): void
    {
        $created = $this->actingAs($this->owner)->postJson('/api/v1/events', $this->eventPayload());
        $created->assertCreated()->assertJsonPath('data.user_id', $this->owner->id);

        $eventId = $created->json('data.id');

        $this->actingAs($this->owner)
            ->patchJson("/api/v1/events/{$eventId}", $this->eventPayload(['title' => 'Updated title']))
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated title');

        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/events/{$eventId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('events', ['id' => $eventId]);
    }

    public function test_organizer_non_owner_cannot_update_or_delete_someone_elses_event(): void
    {
        $this->actingAs($this->otherOrganizer)
            ->patchJson("/api/v1/events/{$this->ownedEvent->id}", $this->eventPayload(['title' => 'Stolen']))
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');

        $this->actingAs($this->otherOrganizer)
            ->deleteJson("/api/v1/events/{$this->ownedEvent->id}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');

        $this->assertDatabaseHas('events', [
            'id' => $this->ownedEvent->id,
            'title' => $this->ownedEvent->title,
        ]);
    }

    public function test_student_cannot_create_update_or_delete_events(): void
    {
        $this->actingAs($this->studentA)
            ->postJson('/api/v1/events', $this->eventPayload())
            ->assertForbidden();

        $this->actingAs($this->studentA)
            ->patchJson("/api/v1/events/{$this->ownedEvent->id}", $this->eventPayload(['title' => 'Student edit']))
            ->assertForbidden();

        $this->actingAs($this->studentA)
            ->deleteJson("/api/v1/events/{$this->ownedEvent->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('events', 2);
    }

    // ---- registration ------------------------------------------------------

    public function test_student_can_register_themselves_but_not_someone_else(): void
    {
        // studentB uses the endpoint with a payload that tries to spoof studentA.
        $response = $this->actingAs($this->studentB)->postJson(
            "/api/v1/events/{$this->otherEvent->id}/registrations",
            [
                'attendance_mode' => 'online',
                'terms' => '1',
                'name' => 'Aina Rahman',
                'email' => 'student.a@example.test',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('data.email', 'student.b@example.test')
            ->assertJsonPath('data.name', $this->studentB->name);

        $this->assertDatabaseHas('registrations', [
            'event_id' => $this->otherEvent->id,
            'user_id' => $this->studentB->id,
            'email' => 'student.b@example.test',
        ]);
    }

    public function test_organizer_cannot_register_for_an_event(): void
    {
        $this->actingAs($this->owner)
            ->postJson("/api/v1/events/{$this->otherEvent->id}/registrations", [
                'attendance_mode' => 'physical',
                'terms' => '1',
            ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
    }

    public function test_student_sees_only_their_own_registrations(): void
    {
        $response = $this->actingAs($this->studentA)->getJson('/api/v1/registrations');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->registrationByA->id);

        $this->actingAs($this->studentB)
            ->getJson('/api/v1/registrations')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_another_students_registration_is_forbidden(): void
    {
        $this->actingAs($this->studentB)
            ->getJson("/api/v1/registrations/{$this->registrationByA->id}")
            ->assertForbidden();

        $this->actingAs($this->studentA)
            ->getJson("/api/v1/registrations/{$this->registrationByA->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->registrationByA->id);
    }

    public function test_event_owner_organizer_can_view_a_registration_for_their_event_but_other_organizer_cannot(): void
    {
        $this->actingAs($this->owner)
            ->getJson("/api/v1/registrations/{$this->registrationByA->id}")
            ->assertOk();

        $this->actingAs($this->otherOrganizer)
            ->getJson("/api/v1/registrations/{$this->registrationByA->id}")
            ->assertForbidden();
    }
}
