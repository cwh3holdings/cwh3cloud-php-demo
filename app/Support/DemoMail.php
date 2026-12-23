<?php

namespace App\Support;

use App\Enums\DemoEventKind;
use App\Mail\DemoEmail;
use App\Models\DemoEvent;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * The email the demo sends through Amazon SES, which the Email Service sets up.
 */
class DemoMail
{
    /**
     * Whether MAIL_MAILER is ses, which setting up Email in the Console does.
     */
    public function isSetUp(): bool
    {
        return config('mail.default') === 'ses';
    }

    /**
     * Sends right away instead of from the queue, so the page can say whether SES took it.
     */
    public function sendTo(User $user): void
    {
        Mail::to($user->email)->send(new DemoEmail);
        DemoEvent::record(DemoEventKind::EmailSent);
    }

    /**
     * What the Email Service card shows.
     *
     * @return array{is_set_up: bool, from: string, sent: int, last_sent_at: ?string}
     */
    public function summary(): array
    {
        return [
            'is_set_up' => $this->isSetUp(),
            'from' => config('mail.from.address'),
            'sent' => DemoEvent::countOf(DemoEventKind::EmailSent),
            'last_sent_at' => DemoEvent::latestOf(DemoEventKind::EmailSent)?->created_at->toISOString(),
        ];
    }
}
