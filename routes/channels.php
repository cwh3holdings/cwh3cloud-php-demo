<?php

use App\Support\LiveUpdates;
use Illuminate\Support\Facades\Broadcast;

// Anyone signed in may listen. Laravel refuses guests on every private channel.
Broadcast::channel(LiveUpdates::CHANNEL, fn () => true);
