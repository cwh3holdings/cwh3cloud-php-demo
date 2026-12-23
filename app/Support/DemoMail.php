<?php

namespace App\Support;

use App\Enums\DemoEventKind;
use App\Mail\DemoEmail;
use App\Models\DemoEvent;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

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
     *
     * @throws RefusedBySandbox
     */
    public function sendTo(User $user): void
    {
        try {
            Mail::to($user->email)->send(new DemoEmail);
        } catch (Throwable $e) {
            if (! $this->isSandboxRefusal($e, $user->email)) {
                throw $e;
            }

            DemoEvent::record(DemoEventKind::EmailRefusedBySandbox);
            throw new RefusedBySandbox($e->getMessage(), previous: $e);
        }

        DemoEvent::record(DemoEventKind::EmailSent);
    }

    /**
     * What the Email Service card shows.
     *
     * @return array{is_set_up: bool, from: string, sent: int, last_sent_at: ?string, refused_by_sandbox: bool}
     */
    public function summary(): array
    {
        $lastSent = DemoEvent::latestOf(DemoEventKind::EmailSent);
        $lastRefusal = DemoEvent::latestOf(DemoEventKind::EmailRefusedBySandbox);

        return [
            'is_set_up' => $this->isSetUp(),
            'from' => config('mail.from.address'),
            'sent' => DemoEvent::countOf(DemoEventKind::EmailSent),
            'last_sent_at' => $lastSent?->created_at->toISOString(),
            'refused_by_sandbox' => $lastRefusal !== null && $lastRefusal->id > ($lastSent->id ?? 0),
        ];
    }

    /**
     * Whether SES refused the email because its recipient isn't verified, which it only asks for in
     * the sandbox. The same message can name the sender instead, so look for the recipient. The
     * Site's AWS key may only send, so it can't ask SES about the sandbox directly.
     *
     * @see https://docs.aws.amazon.com/ses/latest/dg/troubleshoot-error-messages.html
     */
    private function isSandboxRefusal(Throwable $e, string $recipient): bool
    {
        $failed = Str::after($e->getMessage(), 'Email address is not verified.');

        return $failed !== $e->getMessage() && Str::contains($failed, $recipient, ignoreCase: true);
    }
}
