<?php

namespace App\Events;

use App\Support\LiveUpdates;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A live update that every open demo page shows without a reload.
 *
 * It goes out right away instead of through the queue, so the card works with the Queue off and the
 * page can say whether Reverb took it.
 */
class DemoUpdateSent implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public CarbonImmutable $sent_at) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel(LiveUpdates::CHANNEL);
    }

    public function broadcastAs(): string
    {
        return 'DemoUpdateSent';
    }

    /**
     * @return array{sent_at: string}
     */
    public function broadcastWith(): array
    {
        return ['sent_at' => $this->sent_at->toISOString()];
    }
}
