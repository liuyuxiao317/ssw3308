<?php

namespace App\Http\Controllers;

use App\Support\EventCatalog;
use Illuminate\Contracts\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        return view('events.index', [
            'events' => EventCatalog::all(),
        ]);
    }

    public function show(int $event): View
    {
        $record = EventCatalog::find($event);

       
        abort_if($record === null, 404);

        return view('events.show', [
            'event' => $record,
        ]);
    }
}
