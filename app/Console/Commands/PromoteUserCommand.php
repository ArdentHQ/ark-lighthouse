<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:promote {email : The email address of the user to promote}')]
#[Description('Promote a user to admin')]
class PromoteUserCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->components->error('No user found with that email.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->components->info("[{$user->email}] is already an admin.");

            return self::SUCCESS;
        }

        $user->role = UserRole::Admin;
        $user->save();

        $this->components->info("[{$user->email}] has been promoted to admin.");

        return self::SUCCESS;
    }
}
