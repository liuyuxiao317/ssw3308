<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RegistrationController extends Controller
{
   
    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        return redirect()
            ->route('registrations.success')
            ->with('registration', $request->validated());
    }

    public function success(): View
    {
        $registration = session('registration');

        
        abort_if($registration === null, 404);

        return view('registrations.success', [
            'registration' => $registration,
        ]);
    }
}
