<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Blade session login (Lab 7, Task 3): regenerate the session id on login and
 * invalidate the session on logout.
 */
class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::guard('web')->attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            // Same text for an unknown email and a wrong password.
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        $this->audit->record('auth.login', (int) $request->user()->getKey(), null);

        return redirect()->intended(route('explorer'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $userId = $request->user()?->getKey();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->audit->record('auth.logout', $userId === null ? null : (int) $userId, null);

        return redirect()->route('events.index');
    }
}
