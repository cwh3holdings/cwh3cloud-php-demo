<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * One-time links that let someone choose a password, kept in Laravel's password reset table.
 */
class PasswordLinks
{
    /** How long a link works. */
    public function minutes(): int
    {
        return (int) config('auth.passwords.users.expire');
    }

    /**
     * Makes a link for $user. A new link replaces the last one.
     *
     * The token sits after the #, which browsers never send, so it can't reach a request log.
     */
    public function issue(User $user): string
    {
        return route('passwords.edit').'#'.http_build_query([
            'email' => $user->email,
            'token' => $this->broker()->createToken($user),
        ]);
    }

    /**
     * Saves $password if $token is the newest unused link for $email, and uses the link up.
     */
    public function redeem(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): ?User
    {
        $redeemed = null;

        $this->broker()->reset(
            ['email' => $email, 'token' => $token, 'password' => $password],
            function (User $user, #[\SensitiveParameter] string $password) use (&$redeemed) {
                // A new remember token signs out browsers that kept the old password's cookie...
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $redeemed = $user;
            },
        );

        return $redeemed;
    }

    private function broker(): PasswordBroker
    {
        return Password::broker('users');
    }
}
