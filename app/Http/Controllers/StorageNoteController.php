<?php

namespace App\Http\Controllers;

use App\Support\NotesFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class StorageNoteController extends Controller
{
    /**
     * Adds a line to a file under storage/ on the Shared Server, which lasts between Deployments but
     * not a rebuilt server. The Storage Service's S3 bucket is BucketNoteController.
     */
    public function store(): RedirectResponse
    {
        $written = (new NotesFile(Storage::disk('local')))->append();

        return back()->with('status', $written
            ? 'Wrote a line to a file in storage.'
            : "Couldn't write to the Site's storage folder.");
    }
}
