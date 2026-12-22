<?php

namespace App\Jobs;

use App\Enums\DemoEventKind;
use App\Models\DemoEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use RuntimeException;

/**
 * A job the demo page queues to show the queue at work: it either finishes after a short wait or
 * fails on purpose, so it lands in the failed jobs.
 */
class DemoJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public bool $shouldFail) {}

    public function handle(): void
    {
        if ($this->shouldFail) {
            Log::warning('The demo job is failing on purpose');

            throw new RuntimeException('This demo job fails on purpose.');
        }

        Sleep::for(2)->seconds();
        DemoEvent::record(DemoEventKind::JobSucceeded);
        Log::info('The demo job finished');
    }
}
