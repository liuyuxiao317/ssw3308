@extends('layouts.app')

@section('title', 'Event Explorer')

@push('head')
    @vite('resources/js/vue/main.js')
@endpush

@section('content')
    <div class="container my-4">
        <h1 class="mb-1">Event Explorer</h1>
        <p class="lead">A Vue 3 client over the Campus Events JSON API.</p>

        {{-- Blade's only job here is to mount the app and hand over configuration. --}}
        <div id="event-explorer"
             data-api-base="{{ $apiBase }}"
             data-csrf-token="{{ $csrfToken }}"
             data-login-url="{{ route('login') }}"
             data-user="{{ json_encode(auth()->user()?->only('id', 'name', 'email', 'role')) }}">
            <noscript>
                <div class="alert alert-warning">
                    This explorer needs JavaScript.
                    <a href="{{ route('events.index') }}">Use the server-rendered event list instead</a>.
                </div>
            </noscript>
            <div class="alert alert-secondary" role="status">Loading the explorer…</div>
        </div>
    </div>
@endsection
