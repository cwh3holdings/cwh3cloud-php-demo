<?php

namespace App\Http\Controllers;

use App\Jobs\DemoJob;
use Illuminate\Http\RedirectResponse;

class DemoJobController extends Controller
{
    /**
     * Queues a job that waits two seconds, then adds a row.
     */
    public function store(): RedirectResponse
    {
        DemoJob::dispatch(shouldFail: false);

        return back()->with('status', 'Queued a job that should succeed.');
    }

    /**
     * Queues a job that fails on purpose, so it shows up as a failed job.
     */
    public function storeFailing(): RedirectResponse
    {
        DemoJob::dispatch(shouldFail: true);

        return back()->with('status', 'Queued a job that will fail on purpose.');
    }
}
