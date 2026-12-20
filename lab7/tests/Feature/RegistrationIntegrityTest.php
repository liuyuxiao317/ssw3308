<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RegistrationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aina Rahman',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'physical',
            'terms' => '1',
        ], $overrides);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 10]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'email' => 'aina@example.test',
        ]);

        // Lab 7: the form is posted by the signed-in student who owns that email.
        $this->actingAs(User::factory()->create([
            'name' => 'Aina Rahman',
            'email' => 'aina@example.test',
            'role' => User::ROLE_STUDENT,
        ]));

        $response = $this->from('/events/'.$event->id)
            ->post('/registrations', $this->payload($event));

        $response->assertRedirect('/events/'.$event->id);
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_registration_is_rejected_when_the_event_is_full(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 1]);

        Registration::factory()->create([
            'event_id' => $event->id,
            'email' => 'first@example.test',
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]));

        $response = $this->from('/events/'.$event->id)
            ->post('/registrations', $this->payload($event));

        $response->assertRedirect('/events/'.$event->id);
        $response->assertSessionHasErrors(['event_id']);
        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_the_last_seat_is_not_oversold_by_two_parallel_requests(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 1]);

        /** @var RegistrationService $service */
        $service = $this->app->make(RegistrationService::class);

        $service->register($event, [
            'name' => 'First',
            'email' => 'first@example.test',
            'attendance_mode' => 'physical',
        ]);

        $this->expectExceptionMessage('This event is full.');

        $service->register($event, [
            'name' => 'Second',
            'email' => 'second@example.test',
            'attendance_mode' => 'online',
        ]);
    }

    public function test_transaction_rolls_back_when_a_later_step_fails(): void
    {
        $event = Event::factory()->open()->create(['capacity' => 5]);

        $this->app->bind(RegistrationService::class, fn () => new class extends RegistrationService
        {
            protected function afterCreate(Registration $registration): void
            {
                throw new RuntimeException('Forced failure after insert');
            }
        });

        $this->actingAs(User::factory()->create(['role' => User::ROLE_STUDENT]));

        try {
            $this->withoutExceptionHandling()->post('/registrations', $this->payload($event));
            $this->fail('The forced failure was not raised.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced failure after insert', $exception->getMessage());
        }

        // The insert that happened before the failure must be rolled back.
        $this->assertDatabaseCount('registrations', 0);
        $this->assertSame(5, $event->fresh()->capacity);
    }
}
