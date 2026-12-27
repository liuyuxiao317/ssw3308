@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="container my-5" style="max-width: 480px;">
        <h1 class="h3 mb-4">Sign in</h1>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror" required autofocus>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password"
                       class="form-control @error('password') is-invalid @enderror" required>
            </div>

            <div class="form-check mb-3">
                <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
                <label for="remember" class="form-check-label">Remember me</label>
            </div>

            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>

        @if (app()->environment(['local', 'testing']))
            {{-- Lab 8: the demo-account hint is local only; production must never show it. --}}
            <hr class="my-4">

            <p class="text-muted small mb-1">Demo accounts (fictional, password <code>password</code>):</p>
            <ul class="text-muted small">
                <li>Student: <code>student.a@example.test</code></li>
                <li>Student: <code>student.b@example.test</code></li>
                <li>Organizer (owner): <code>organizer.one@example.test</code></li>
                <li>Organizer (non-owner): <code>organizer.two@example.test</code></li>
            </ul>
        @endif
    </div>
@endsection
