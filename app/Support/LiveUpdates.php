<?php

namespace App\Support;

/**
 * The live updates the demo sends through Laravel Reverb, which the Realtime Service sets up.
 */
class LiveUpdates
{
    /** The private channel every signed-in person's demo page listens on. */
    public const CHANNEL = 'demo-updates';

    /**
     * Whether BROADCAST_CONNECTION is reverb, which turning on Realtime in the Console does.
     */
    public function isSetUp(): bool
    {
        return config('broadcasting.default') === 'reverb';
    }

    /**
     * What the Realtime Service card needs. The browser connects with the key, which isn't secret.
     *
     * @return array{is_set_up: bool, key: ?string, endpoint: ?string}
     */
    public function summary(): array
    {
        if (! $this->isSetUp()) {
            return ['is_set_up' => false, 'key' => null, 'endpoint' => null];
        }

        $reverb = config('broadcasting.connections.reverb');
        ['scheme' => $scheme, 'host' => $host, 'port' => $port] = $reverb['options'];

        return ['is_set_up' => true, 'key' => $reverb['key'], 'endpoint' => "{$scheme}://{$host}:{$port}"];
    }
}
