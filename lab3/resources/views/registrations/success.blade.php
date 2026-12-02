@extends('layouts.app')

@section('title', 'Registration received')

@section('content')
    <div class="container mt-4">
        <h1>Registration Received</h1>

        <div class="alert alert-success" role="status">
            Thank you, {{ $registration['name'] }}. Your interest has been recorded.
        </div>

        <dl class="row">
            <dt class="col-sm-3">Email</dt>
            <dd class="col-sm-9">{{ $registration['email'] }}</dd>

            <dt class="col-sm-3">Event ID</dt>
            <dd class="col-sm-9">{{ $registration['event_id'] }}</dd>

            <dt class="col-sm-3">Attendance</dt>
            <dd class="col-sm-9">{{ $registration['attendance_mode'] }}</dd>
        </dl>

        <a class="btn btn-primary" href="{{ route('events.index') }}">Back to Home</a>
    </div>
@endsection
