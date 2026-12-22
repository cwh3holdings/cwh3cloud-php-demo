<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordLinks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class InviteUser extends Command
{
    protected $signature = 'users:invite {email : The email address the person signs in with}';

    protected $description = "Print a one-time link to choose a password, creating the account if it's new";

    public function handle(PasswordLinks $links): int
    {
        $email = Str::lower(trim($this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error("That isn't an email address.");

            return self::FAILURE;
        }

        // Nobody learns this password, so the account can't be used until its link is...
        $user = User::firstOrCreate(['email' => $email], ['name' => $email, 'password' => Str::random(60)]);

        $this->line("Open this link to choose a password for {$user->email}. It works once, for {$links->minutes()} minutes:");
        $this->line($links->issue($user));

        return self::SUCCESS;
    }
}
