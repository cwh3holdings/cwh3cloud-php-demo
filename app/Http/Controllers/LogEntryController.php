<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class LogEntryController extends Controller
{
    /**
     * Writes one line at each level, so the Logs page has something to show.
     */
    public function store(): RedirectResponse
    {
        Log::info('Demo log line at info level');
        Log::warning('Demo log line at warning level');
        Log::error('Demo log line at error level');

        return back()->with('status', 'Wrote an info, a warning and an error line to the log.');
    }
}
