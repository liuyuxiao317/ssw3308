@extends('layouts.app')

@section('title', 'New event')

@section('content')
    <div class="container my-5">
        <h1 class="mb-4">Create an event</h1>

        @include('events._form', [
            'event' => $event,
            'action' => route('events.store'),
            'method' => 'POST',
        ])
    </div>
@endsection
