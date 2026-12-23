<?php

namespace App\Http\Controllers;

use App\Support\DemoMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class DemoEmailController extends Controller
{
    /**
     * Emails the signed-in person, and nobody else, so the demo can't be used to email strangers.
     */
    public function store(Request $request, DemoMail $mail): RedirectResponse
    {
        if (! $mail->isSetUp()) {
            return back()->with('status', "Email isn't set up for this Site yet.");
        }

        try {
            $mail->sendTo($request->user());
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', "Couldn't send the email. The Site's log says why.");
        }

        return back()->with('status', "Amazon SES accepted an email to {$request->user()->email}. Check your inbox.");
    }
}
