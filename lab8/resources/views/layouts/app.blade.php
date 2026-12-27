<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Campus Events Portal')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-campus">
        <div class="container">
            <a class="navbar-brand" href="{{ route('events.index') }}">Campus Events Portal</a>
            <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false"
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('events.index') }}#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('events.index') }}#featured-events">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('events.index') }}#schedule">Schedule</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('events.index') }}#register">Register</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('explorer') }}">Explorer</a>
                    </li>
                    @auth
                        <li class="nav-item">
                            <span class="navbar-text text-white-50 ms-lg-3">
                                {{ auth()->user()->name }} &middot; {{ auth()->user()->role }}
                            </span>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link nav-link">Logout</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Sign in</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    @if (session('status'))
        <div class="container mt-4">
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="text-center text-muted py-4">
        <p class="mb-0">&copy; 2026 Campus Events Portal (fictional).</p>
    </footer>
</body>
</html>
