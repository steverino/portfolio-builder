<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class MakeAdmin extends Command
{
    protected $signature = 'portfolio:admin {email : Login email} {--name=Admin}';
    protected $description = 'Create or reset the admin login for the portfolio';

    public function handle(): int
    {
        $password = (string) $this->secret('Password (12+ characters)');

        if (strlen($password) < 12) {
            $this->error('Use at least 12 characters.');

            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => Hash::make($password)]
        );

        $this->info('Admin saved. Log in at /admin');

        return self::SUCCESS;
    }
}
