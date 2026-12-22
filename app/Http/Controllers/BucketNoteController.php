<?php

namespace App\Http\Controllers;

use App\Support\BucketNotes;
use Illuminate\Http\RedirectResponse;
use Throwable;

class BucketNoteController extends Controller
{
    /**
     * Adds a line with the time to a file in the Site's S3 bucket.
     */
    public function store(BucketNotes $notes): RedirectResponse
    {
        if (! $notes->isSetUp()) {
            return back()->with('status', "Storage isn't set up for this Site yet.");
        }

        try {
            $notes->append();
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', "Couldn't write to the S3 bucket. The Site's log says why.");
        }

        return back()->with('status', 'Wrote a line to a file in the S3 bucket.');
    }
}
