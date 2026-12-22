<?php

use App\Enums\DemoEventKind;
use App\Models\DemoEvent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Records that the scheduler ran, so the demo page can show the last run.
Schedule::call(function () {
    DemoEvent::record(DemoEventKind::Heartbeat);
    Log::info('The demo scheduler ran');
})->name('record-heartbeat')->everyMinute();

// Deletes the demo's old rows, so the table stays small.
Schedule::call(function () {
    $deleted = DemoEvent::where('created_at', '<', now()->subDays(DemoEvent::KEEP_FOR_DAYS))->delete();
    Log::info('Pruned old demo rows', ['deleted' => $deleted]);
})->name('prune-demo-events')->daily();
