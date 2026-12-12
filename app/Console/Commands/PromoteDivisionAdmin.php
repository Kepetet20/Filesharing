<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteDivisionAdmin extends Command
{
    protected $signature = 'division:promote-admin {email}';

    protected $description = 'Give an existing division account administrator access';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->components->error('No account was found with that email address.');

            return self::FAILURE;
        }

        if ($user->is_admin) {
            $this->components->info("{$user->email} is already an administrator.");

            return self::SUCCESS;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->components->info("Administrator access granted to {$user->email}.");

        return self::SUCCESS;
    }
}
