<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use function Laravel\Prompts\password;

class CreateDivisionUser extends Command
{
    protected $signature = 'make:division-user {name} {email} {--admin : Give this account administrator access}';

    protected $description = 'Create an account for a file-sharing division member';

    public function handle(): int
    {
        $data = [
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
        ];

        Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ])->validate();

        $accountPassword = password('Password for this user', required: true);

        User::create([
            ...$data,
            'password' => Hash::make($accountPassword),
            'is_admin' => $this->option('admin'),
        ]);

        $role = $this->option('admin') ? 'administrator' : 'member';
        $this->components->info("{$role} account created for {$data['email']}.");

        return self::SUCCESS;
    }
}
