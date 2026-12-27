<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Lab 8: the demo accounts and demo password below must never be
        // created in a production database. Seeding is a local/testing tool.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DatabaseSeeder skipped: demo data only runs in local/testing.');

            return;
        }

        // Demo accounts (fictional, password "password" for all four).
        $studentA = User::factory()->create(['name' => 'Aina Rahman', 'email' => 'student.a@example.test', 'role' => User::ROLE_STUDENT]);
        $studentB = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'student.b@example.test', 'role' => User::ROLE_STUDENT]);
        $organizerA = User::factory()->create(['name' => 'Organizer One', 'email' => 'organizer.one@example.test', 'role' => User::ROLE_ORGANIZER]);
        $organizerB = User::factory()->create(['name' => 'Organizer Two', 'email' => 'organizer.two@example.test', 'role' => User::ROLE_ORGANIZER]);

        $events = [
            ['title' => 'Badminton Match', 'category' => 'Sports', 'description' => 'Activities to make friends and keep fit.', 'starts_at' => '2026-11-01 10:00', 'venue' => 'Sports Complex', 'capacity' => 32, 'status' => 'open'],
            ['title' => 'CTF Competition', 'category' => 'Technology', 'description' => 'Practice your network penetration and defence skills.', 'starts_at' => '2026-11-05 19:00', 'venue' => 'Computer Lab 1', 'capacity' => 24, 'status' => 'open'],
            ['title' => 'Algorithm Contest', 'category' => 'Academic', 'description' => 'Competing to see whose code is better.', 'starts_at' => '2026-11-10 08:00', 'venue' => 'Main Hall', 'capacity' => 60, 'status' => 'open'],
            ['title' => 'Campus Run 5K', 'category' => 'Sports', 'description' => 'A five kilometre run around the campus lake.', 'starts_at' => '2026-11-14 07:00', 'venue' => 'Stadium Track', 'capacity' => 120, 'status' => 'open'],
            ['title' => 'AI Workshop', 'category' => 'Technology', 'description' => 'Hands-on session on training small language models.', 'starts_at' => '2026-11-18 14:00', 'venue' => 'Seminar Room 2', 'capacity' => 40, 'status' => 'open'],
            ['title' => 'Cultural Night', 'category' => 'Culture', 'description' => 'Music, dance and food from the student societies.', 'starts_at' => '2026-11-21 20:00', 'venue' => 'Main Hall', 'capacity' => 200, 'status' => 'open'],
            ['title' => 'Debate Finals', 'category' => 'Academic', 'description' => 'The final round of the inter-faculty debate cup.', 'starts_at' => '2026-11-25 15:00', 'venue' => 'Auditorium', 'capacity' => 80, 'status' => 'closed'],
            ['title' => 'Robotics Demo', 'category' => 'Technology', 'description' => 'Student robots run a small obstacle course.', 'starts_at' => '2026-11-28 11:00', 'venue' => 'Engineering Lab', 'capacity' => 30, 'status' => 'open'],
            ['title' => 'Photography Walk', 'category' => 'Culture', 'description' => 'Golden hour walk around the campus lake.', 'starts_at' => '2026-12-02 09:00', 'venue' => 'Campus Lake', 'capacity' => 25, 'status' => 'open'],
            ['title' => 'Chess Tournament', 'category' => 'Sports', 'description' => 'Swiss format, seven rounds, bring your own clock.', 'starts_at' => '2026-12-05 13:00', 'venue' => 'Student Centre', 'capacity' => 48, 'status' => 'open'],
            ['title' => 'Charity Bazaar', 'category' => 'Culture', 'description' => 'Student stalls raising money for local shelters.', 'starts_at' => '2026-12-08 10:00', 'venue' => 'Courtyard', 'capacity' => 150, 'status' => 'draft'],
            ['title' => 'Cybersecurity Talk', 'category' => 'Technology', 'description' => 'Industry speaker on incident response basics.', 'starts_at' => '2026-12-11 16:00', 'venue' => 'Auditorium', 'capacity' => 100, 'status' => 'draft'],
            ['title' => 'Esports Friendly', 'category' => 'Technology', 'description' => 'Small warm-up bracket before the regional qualifier.', 'starts_at' => '2026-12-13 18:00', 'venue' => 'Computer Lab 2', 'capacity' => 2, 'status' => 'open'],
            ['title' => 'New Year Concert', 'category' => 'Culture', 'description' => 'The campus orchestra closes the semester.', 'starts_at' => '2026-12-20 19:30', 'venue' => 'Main Hall', 'capacity' => 250, 'status' => 'closed'],
        ];

        foreach ($events as $index => $event) {
            // Organizer One owns the first ten events, Organizer Two the rest.
            Event::create([...$event, 'user_id' => $index < 10 ? $organizerA->id : $organizerB->id]);
        }

        
        $openEvents = Event::where('status', 'open')->orderBy('capacity')->get();

        foreach ($openEvents as $index => $event) {
            $limit = $index === 0
                ? $event->capacity
                : min($event->capacity - 1, 8);

            $count = $index === 0
                ? $limit
                : fake()->numberBetween(0, max(0, $limit));

            Registration::factory()->count($count)->create(['event_id' => $event->id]);
        }

        // A few registrations tied to the demo student accounts, so
        // "view my registrations" has something to show.
        foreach ([$studentA, $studentB] as $student) {
            foreach ([1, 2, 4] as $eventId) {
                $event = Event::find($eventId);

                if ($event === null
                    || $event->registrations()->count() >= $event->capacity
                    || $event->registrations()->where('email', $student->email)->exists()) {
                    continue;
                }

                $event->registrations()->create([
                    'user_id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'attendance_mode' => 'physical',
                ]);
            }
        }
    }
}
