<?php

namespace App\Support;

use App\Enums\DemoEventKind;
use App\Models\DemoEvent;

/**
 * What the Scheduler card shows. The app can't see whether the Scheduler is turned on in the
 * Console, so the state comes only from the runs it recorded.
 */
class SchedulerStatus
{
    /**
     * How long after the last recorded run the page says the scheduler stopped. The task runs every
     * minute, so by then two runs in a row are missing, and one late run doesn't raise a false alarm.
     */
    private const STOPPED_AFTER_SECONDS = 150;

    /**
     * @return array{state: string, runs: int, last_run_at: ?string, seconds_since_last_run: ?int}
     */
    public function summary(): array
    {
        $lastRunAt = DemoEvent::latestOf(DemoEventKind::Heartbeat)?->created_at;
        $seconds = $lastRunAt === null ? null : (int) $lastRunAt->diffInSeconds(now());

        return [
            'state' => match (true) {
                $seconds === null => 'never_run',
                $seconds > self::STOPPED_AFTER_SECONDS => 'stopped',
                default => 'running',
            },
            'runs' => DemoEvent::countOf(DemoEventKind::Heartbeat),
            'last_run_at' => $lastRunAt?->toISOString(),
            'seconds_since_last_run' => $seconds,
        ];
    }
}
