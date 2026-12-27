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
            @can('update', $event)
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('events.edit', $event) }}">Edit this event</a>
                <form method="POST" action="{{ route('events.destroy', $event) }}"
                      data-confirm="Delete this event and all of its registrations?">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete this event</button>
                </form>
            @endcan
            <a class="btn btn-link btn-sm" href="{{ route('events.index') }}#featured-events">&larr; Back to all events</a>
        </div>
    </div>

    <section id="register" class="container my-5">
        <h2 class="mb-3">Register Your Interest</h2>

        <div class="mb-4">
            <label for="availability-event" class="form-label">Check remaining seats for another event</label>
            <select id="availability-event" name="availability_event" class="form-select"
                    data-availability-select
                    data-url-template="{{ route('events.availability', ['event' => '__ID__']) }}">
                @foreach ($eventOptions as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $event->id)>
                        {{ $option->title }}
                    </option>
                @endforeach
            </select>
            <p class="form-text mt-2 mb-0" role="status" aria-live="polite"
               data-availability-status data-state="loading">Checking availability…</p>
        </div>

        @guest
            <div class="alert alert-info" role="status">
                <a href="{{ route('login') }}">Sign in</a> with a student account to register for this event.
            </div>
        @endguest

        @auth
            @if (auth()->user()->isOrganizer())
                <div class="alert alert-secondary" role="status">
                    Organizer accounts manage events; only students can register.
                </div>
            @else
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
                    <div class="alert alert-danger" role="alert" tabindex="-1"
                         id="error-summary" data-error-summary>
                        <p class="mb-1">Please correct the following fields:</p>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p class="small text-muted">
                    Registrations are recorded against your account:
                    <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).
                </p>

                <form class="row g-3" method="POST" action="{{ route('registrations.store') }}"
                      data-registration-form>
                    @csrf
                    <input type="hidden" name="event_id" value="{{ $event->id }}">

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <label for="name" class="form-label">Name</label>
                            <small class="text-muted" aria-live="polite" data-counter-output="name"></small>
                        </div>
                        <input id="name" name="name" type="text" value="{{ old('name', auth()->user()->name) }}"
                               maxlength="100" required readonly data-counter="name"
                               aria-describedby="name-hint"
                               class="form-control @error('name') is-invalid @enderror">
                        <small id="name-hint" class="form-text" data-hint="name"></small>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <label for="email" class="form-label">Email</label>
                            <small class="text-muted" aria-live="polite" data-counter-output="email"></small>
                        </div>
                        <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}"
                               maxlength="150" required readonly data-counter="email"
                               aria-describedby="email-hint"
                               class="form-control @error('email') is-invalid @enderror">
                        <small id="email-hint" class="form-text" data-hint="email"></small>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="attendance_mode" class="form-label">Attendance</label>
                        <select id="attendance_mode" name="attendance_mode"
                                class="form-select @error('attendance_mode') is-invalid @enderror"
                                required data-attendance-select>
                            <option value="" selected disabled>Choose an option</option>
                            <option value="physical" @selected(old('attendance_mode') === 'physical')>On campus</option>
                            <option value="online" @selected(old('attendance_mode') === 'online')>Online</option>
                        </select>
                        @error('attendance_mode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12" data-attendance-panel="physical" hidden>
                        <div class="alert alert-info py-2 mb-0">
                            On-campus attendance is at <strong>{{ $event->venue }}</strong>.
                            Bring your student card for entry.
                        </div>
                    </div>

                    <div class="col-12" data-attendance-panel="online" hidden>
                        <div class="alert alert-info py-2 mb-0">
                            Online attendance: a joining link will be sent to your email
                            one day before the event starts.
                        </div>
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
            @endif
        @endauth
    </section>
@endsection
