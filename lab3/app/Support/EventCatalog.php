<?php

namespace App\Support;


class EventCatalog
{
    
    public static function all(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'Badminton Match',
                'category' => 'Sports',
                'summary' => 'Activities to make friends and keep fit.',
                'starts_at' => '2026-11-01 10:00',
                'venue' => 'Sports Complex',
                'status' => 'open',
            ],
            [
                'id' => 2,
                'title' => 'CTF Competition',
                'category' => 'Technology',
                'summary' => 'Practice your network penetration and defence skills.',
                'starts_at' => '2026-11-05 19:00',
                'venue' => 'Computer Lab 1',
                'status' => 'open',
            ],
            [
                'id' => 3,
                'title' => 'Algorithm Contest',
                'category' => 'Academic',
                'summary' => 'Competing to see whose code is better.',
                'starts_at' => '2026-11-10 08:00',
                'venue' => 'Main Hall',
                'status' => 'closed',
            ],
        ];
    }

 
    public static function find(int $id): ?array
    {
        foreach (self::all() as $event) {
            if ($event['id'] === $id) {
                return $event;
            }
        }

        return null;
    }

   
    public static function ids(): array
    {
        return array_column(self::all(), 'id');
    }
}
