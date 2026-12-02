@extends('layouts.app')

@section('title', $event->title.' — Campus Events Portal')

@section('content')
    <div class="container mt-4">
        <h1>{{ $event->title }}</h1>
        <p class="lead">{{ $event->description }}</p>
        <p class="text-muted">
            {{ $event->starts_at->format('Y-m-d H:i') }} &middot; {{ $event->venue }}
            &middot; <span class="badge bg-primary">{{ $event->category }}</span>
            <span class="badge bg-secondary">{{ $event->status }}</span>
        </p>
        <p class="text-muted">
            {{ $event->registrations_count }} / {{ $event->capacity }} registered
            &middot; {{ max(0, $event->capacity - $event->registrations_count) }} seats left
        </p>

        <div class="d-flex flex-wrap gap-2 mb-2">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('events.edit', $event) }}">Edit this event</a>
            <form method="POST" action="{{ route('events.destroy', $event) }}"
                  onsubmit="return confirm('Delete this event and all of its registrations?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger btn-sm" type="submit">Delete this event</button>
            </form>
            <a class="btn btn-link btn-sm" href="{{ route('events.index') }}#featured-events">&larr; Back to all events</a>
        </div>
    </div>

    <section id="register" class="container my-5">
        <h2 class="mb-3">Register Your Interest</h2>

        @if ($event->status !== 'open')
            <div class="alert alert-warning" role="alert">
                This event is not open for registration right now.
            </div>
        @endif

        @if ($event->capacity <= $event->registrations_count)
            <div class="alert alert-warning" role="alert">
                This event is full. No further registrations can be accepted.
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="mb-1">Please correct the following fields:</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="row g-3 needs-validation" method="POST"
              action="{{ route('registrations.store') }}" novalidate>
            @csrf
            <input type="hidden" name="event_id" value="{{ $event->id }}">

            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="attendance_mode" class="form-label">Attendance</label>
                <select id="attendance_mode" name="attendance_mode"
                        class="form-select @error('attendance_mode') is-invalid @enderror" required>
                    <option value="" selected disabled>Choose an option</option>
                    <option value="physical" @selected(old('attendance_mode') === 'physical')>On campus</option>
                    <option value="online" @selected(old('attendance_mode') === 'online')>Online</option>
                </select>
                @error('attendance_mode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input id="terms" name="terms" type="checkbox" value="1"
                           class="form-check-input @error('terms') is-invalid @enderror"
                           @checked(old('terms')) required>
                    <label for="terms" class="form-check-label">I accept the registration terms.</label>
                    @error('terms')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="col-12">
                <button class="btn btn-primary" type="submit"
                        @disabled($event->status !== 'open' || $event->capacity <= $event->registrations_count)>
                    Submit registration
                </button>
            </div>
        </form>
    </section>
@endsection
