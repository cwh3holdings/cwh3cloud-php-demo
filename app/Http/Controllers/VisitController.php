<?php

namespace App\Http\Controllers;

use App\Enums\DemoEventKind;
use App\Models\DemoEvent;
use Illuminate\Http\RedirectResponse;

class VisitController extends Controller
{
    /**
     * Adds a row to the demo's table.
     */
    public function store(): RedirectResponse
    {
        DemoEvent::record(DemoEventKind::Visit);

        return back()->with('status', 'Added a row to the database.');
    }
}
