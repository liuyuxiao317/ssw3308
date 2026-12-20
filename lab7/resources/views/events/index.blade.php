@extends('layouts.app')

@section('title', 'Campus Events Portal')

@section('content')
    <div class="container mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="mb-1">Campus Events Portal</h1>
                <p class="lead mb-0">Discover upcoming events and register your interest.</p>
            </div>
            @can('create', \App\Models\Event::class)
                <a class="btn btn-success" href="{{ route('events.create') }}">Add event</a>
            @endcan
        </div>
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

        <form class="row g-2 align-items-end mb-3" method="GET"
              action="{{ route('events.index') }}" data-event-filter>
            <div class="col-12 col-md-3">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" class="form-control"
                       value="{{ $filters['q'] ?? '' }}" placeholder="Title or venue">
            </div>
            <div class="col-6 col-md-2">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">Any category</option>
                    @foreach (\App\Http\Controllers\EventController::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="availability" class="form-label">Availability</label>
                <select id="availability" name="availability" class="form-select">
                    <option value="">Any</option>
                    <option value="available" @selected(($filters['availability'] ?? '') === 'available')>Seats left</option>
                    <option value="full" @selected(($filters['availability'] ?? '') === 'full')>Full</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Any status</option>
                    @foreach (['open', 'draft', 'closed'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <div class="form-check mb-2">
                    <input id="upcoming" name="upcoming" type="checkbox" value="1"
                           class="form-check-input" @checked(request()->boolean('upcoming'))>
                    <label for="upcoming" class="form-check-label">Upcoming</label>
                </div>
            </div>
            <div class="col-12 col-md-1 d-flex gap-2">
                <button class="btn btn-primary w-100" type="submit">Filter</button>
            </div>
        </form>

        <div class="d-flex justify-content-between align-items-baseline">
            <p class="text-muted small mb-0" data-filter-status role="status" aria-live="polite">
                Showing all {{ $events->count() }} events on this page.
            </p>
            <a class="small" href="{{ route('events.index') }}">Reset</a>
        </div>

        @if ($events->isEmpty())
            <div class="alert alert-info" role="status">No events match this filter.</div>
        @else
            <div class="row g-4">
                @foreach ($events as $event)
                    @php
                        $seatsLeft = max(0, $event->capacity - $event->registrations_count);
                    @endphp
                    <div class="col-12 col-md-6 col-lg-4"
                         data-event-card
                         data-title="{{ $event->title }}"
                         data-venue="{{ $event->venue }}"
                         data-category="{{ $event->category }}"
                         data-availability="{{ $seatsLeft === 0 ? 'full' : 'available' }}">
                        <div class="card event-card h-100">
                            <div class="card-body d-flex flex-column">
                                <h3 class="card-title h5">{{ $event->title }}</h3>
                                <p class="mb-2">
                                    <span class="badge bg-primary">{{ $event->category }}</span>
                                    <span class="badge bg-secondary">{{ $event->status }}</span>
                                    @if ($seatsLeft === 0)
                                        <span class="badge bg-danger">Full</span>
                                    @endif
                                </p>
                                <p class="card-text">{{ $event->description }}</p>
                                <p class="text-muted small mb-3">
                                    {{ $event->starts_at->format('Y-m-d H:i') }} &middot; {{ $event->venue }}
                                    <br>
                                    {{ $event->registrations_count }} / {{ $event->capacity }} registered
                                    &middot; {{ $seatsLeft }} seats left
                                </p>

                                <div class="mt-auto d-flex flex-wrap gap-2">
                                    <a class="btn btn-outline-primary btn-sm"
                                       href="{{ route('events.show', $event) }}">View and register</a>
                                    @can('update', $event)
                                        <a class="btn btn-outline-secondary btn-sm"
                                           href="{{ route('events.edit', $event) }}">Edit</a>
                                        <form method="POST" action="{{ route('events.destroy', $event) }}"
                                              onsubmit="return confirm('Delete this event and all of its registrations?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $events->links() }}
            </div>
        @endif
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
                        <tr>
                            <td>{{ $event->starts_at->format('Y-m-d') }}</td>
                            <td>{{ $event->title }}</td>
                            <td>{{ $event->venue }}</td>
                            <td>{{ $event->starts_at->format('H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
