<?php

namespace App\Http\Controllers;

use App\Http\Requests\SignInRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    /**
     * Shows the sign-in form.
     */
    public function create(): Response
    {
        return Inertia::render('Login');
    }

    /**
     * Signs the visitor in.
     */
    public function store(SignInRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /**
     * Signs the visitor out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // With encrypted history, the back button can't bring back pages from before the sign-out...
        Inertia::clearHistory();

        return to_route('login');
    }
}
