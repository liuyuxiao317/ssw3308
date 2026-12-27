@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <div class="container my-5">
        <h1 class="mb-3">404 — Page not found</h1>
        <p>The event you asked for does not exist, or it has been removed.</p>
        <a class="btn btn-primary" href="{{ route('events.index') }}">Back to the event list</a>
    </div>
@endsection
