<?php

namespace App\Http\Controllers;

use App\Events\DemoUpdateSent;
use App\Support\LiveUpdates;
use Illuminate\Http\RedirectResponse;
use Throwable;

class LiveUpdateController extends Controller
{
    /**
     * Sends a live update to every open demo page.
     */
    public function store(LiveUpdates $updates): RedirectResponse
    {
        if (! $updates->isSetUp()) {
            return back()->with('status', "Realtime isn't turned on for this Site yet.");
        }

        try {
            DemoUpdateSent::dispatch(now()->toImmutable());
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', "Couldn't send the live update. The Site's log says why.");
        }

        return back()->with('status', 'Sent a live update to every open demo page.');
    }
}
