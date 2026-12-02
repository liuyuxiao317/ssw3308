@extends('layouts.app')

@section('title', 'Edit — '.$event->title)

@section('content')
    <div class="container my-5">
        <h1 class="mb-2">Edit event</h1>
        <p class="text-muted">{{ $event->title }}</p>

        @include('events._form', [
            'event' => $event,
            'action' => route('events.update', $event),
            'method' => 'PUT',
        ])
    </div>
@endsection
