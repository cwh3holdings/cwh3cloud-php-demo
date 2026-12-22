<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewPasswordRequest;
use App\Support\PasswordLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    /**
     * Shows the form that a link from the users:invite command opens.
     */
    public function edit(): Response
    {
        return Inertia::render('SetPassword');
    }

    /**
     * Saves the new password and signs its owner in.
     */
    public function update(NewPasswordRequest $request, PasswordLinks $links): RedirectResponse
    {
        $user = $links->redeem(...$request->safe()->only(['email', 'token', 'password']));

        if ($user === null) {
            throw ValidationException::withMessages([
                'email' => 'This link has expired or was already used. Run users:invite again for a new one.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('home')->with('status', "Your password is set and you're signed in.");
    }
}
