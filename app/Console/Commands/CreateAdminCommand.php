<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('user:create-admin {email} {name}')]
#[Description('Create an admin account and email the user a link to set their password')]
class CreateAdminCommand extends Command
{
    use ProfileValidationRules;

    public function handle(): int
    {
        $validator = Validator::make($this->arguments(), [
            'email' => $this->emailRules(),
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        /** @var array{email: string, name: string} $input */
        $input = $validator->validated();

        $user = new User;
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Str::password(64),
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::ResetLinkSent) {
            $this->components->warn("Created {$user->email}, but the password link could not be sent. They can use \"Forgot password\" to set one.");

            return self::SUCCESS;
        }

        $this->components->info("Created {$user->email} and emailed them a link to set their password.");

        return self::SUCCESS;
    }
}
