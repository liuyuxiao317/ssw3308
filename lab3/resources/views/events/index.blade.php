@extends('layouts.app')

@section('title', 'Campus Events Portal')

@section('content')
    <div class="container mt-4">
        <h1>Campus Events Portal</h1>
        <p class="lead">Welcome to the Campus Events Portal. Here you can discover upcoming events on campus.</p>
    </div>

    <section id="about" class="container my-5">
        <h2>About</h2>
        <p>This portal lists fictional campus events for students and staff.</p>
        <p>
            Visit the
            <a href="https://www.upm.edu.my/" target="_blank" rel="noopener">UPM website</a>
            to learn more about us.
        </p>
        <img src="{{ asset('images/campus.jpg') }}"
             alt="Students gathering at the campus main hall"
             class="img-fluid rounded mt-3 campus-photo">
    </section>

    <section id="featured-events" class="container my-5">
        <h2 class="mb-4">Featured Events</h2>

        <div class="row g-4">
            @foreach ($events as $event)
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card event-card h-100">
                        <div class="card-body">
                            <h3 class="card-title h5">{{ $event['title'] }}</h3>
                            <span class="badge bg-primary mb-2">{{ $event['category'] }}</span>
                            <span class="badge bg-secondary mb-2">{{ $event['status'] }}</span>
                            <p class="card-text">{{ $event['summary'] }}</p>
                            <a class="btn btn-outline-primary btn-sm"
                               href="{{ route('events.show', ['event' => $event['id']]) }}">
                                View and register
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section id="schedule" class="container my-5">
        <h2 class="mb-3">Event Schedule</h2>
        <div class="table-wrapper">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Event</th>
                        <th scope="col">Venue</th>
                        <th scope="col">Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        @php
                            [$date, $time] = explode(' ', $event['starts_at']);
                        @endphp
                        <tr>
                            <td>{{ $date }}</td>
                            <td>{{ $event['title'] }}</td>
                            <td>{{ $event['venue'] }}</td>
                            <td>{{ $time }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section id="register" class="container my-5">
        <h2 class="mb-3">Register Your Interest</h2>
        <p>Choose an event to open its registration form.</p>

        <div class="list-group">
            @foreach ($events as $event)
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                   href="{{ route('events.show', ['event' => $event['id']]) }}">
                    <span>
                        <strong>{{ $event['title'] }}</strong>
                        <span class="text-muted small d-block">{{ $event['starts_at'] }} &middot; {{ $event['venue'] }}</span>
                    </span>
                    <span class="badge bg-secondary">Register</span>
                </a>
            @endforeach
        </div>
    </section>
@endsection
