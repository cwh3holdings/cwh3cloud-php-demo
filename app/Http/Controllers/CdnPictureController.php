<?php

namespace App\Http\Controllers;

use App\Support\CdnPicture;
use Illuminate\Http\RedirectResponse;
use Throwable;

class CdnPictureController extends Controller
{
    /**
     * Publishes a picture with the time on it, which the page then loads from the CDN.
     */
    public function store(CdnPicture $picture): RedirectResponse
    {
        if (! $picture->isSetUp()) {
            return back()->with('status', "The CDN isn't set up for this Site yet.");
        }

        try {
            $picture->publish();
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', "Couldn't publish the picture. The Site's log says why.");
        }

        return back()->with('status', 'Published a new picture for the CDN.');
    }
}
