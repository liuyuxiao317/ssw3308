@extends('layouts.app')

@section('title', $event['title'].' — Campus Events Portal')

@section('content')
    <div class="container mt-4">
        <h1>{{ $event['title'] }}</h1>
        <p class="lead">{{ $event['summary'] }}</p>
        <p class="text-muted">
            {{ $event['starts_at'] }} &middot; {{ $event['venue'] }}
            &middot; <span class="badge bg-primary">{{ $event['category'] }}</span>
            <span class="badge bg-secondary">{{ $event['status'] }}</span>
        </p>
        <a class="btn btn-link px-0" href="{{ route('events.index') }}#featured-events">&larr; Back to all events</a>
    </div>

    <section id="register" class="container my-5">
        <h2 class="mb-3">Register Your Interest</h2>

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
            <input type="hidden" name="event_id" value="{{ $event['id'] }}">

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
                <button class="btn btn-primary" type="submit">Submit registration</button>
            </div>
        </form>
    </section>
@endsection
