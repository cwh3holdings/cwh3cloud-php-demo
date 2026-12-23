<?php

namespace App\Enums;

/**
 * Something the demo did that its page shows.
 */
enum DemoEventKind: string
{
    /** Someone pressed "Add a row" on the demo page. */
    case Visit = 'visit';

    /** The scheduler ran the every-minute task. */
    case Heartbeat = 'heartbeat';

    /** A queued job ran to the end. */
    case JobSucceeded = 'job_succeeded';

    /** Amazon SES accepted an email from the demo page. */
    case EmailSent = 'email_sent';
}
