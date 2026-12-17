<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\DeploymentMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SetupPortfolio extends Command
{
    protected $signature = 'portfolio:setup';

    protected $description = 'Create the first owner and draft portfolio for a fresh standalone installation';

    private const TABLES = [
        'users',
        'portfolios',
        'settings',
        'experiences',
        'projects',
        'skills',
        'credentials',
        'posts',
    ];

    public function handle(DeploymentMode $deployment): int
    {
        if (! $deployment->isStandalone()) {
            $this->error('Setup requires PORTFOLIO_MODE=standalone.');

            return self::FAILURE;
        }

        $slug = config('portfolio.standalone_slug');

        if (! is_string($slug) || strlen($slug) > 160 ||
            ! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
            $this->error('Set PORTFOLIO_STANDALONE_SLUG to a valid lowercase slug.');

            return self::FAILURE;
        }

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $this->error('Run php artisan migrate before setup.');

                return self::FAILURE;
            }
        }

        if ($this->hasExistingData()) {
            return $this->refuseExistingData();
        }

        if (! $this->input->isInteractive()) {
            $this->error('Setup requires an interactive terminal.');

            return self::FAILURE;
        }

        $this->info("Creating standalone portfolio: {$slug}");

        $name = trim((string) $this->ask('Your name'));
        $email = strtolower(trim((string) $this->ask('Login email')));

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
        ], [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (at least 12 characters)', false);

        if (mb_strlen($password) < 12 || strlen($password) > 72 ||
            trim($password) === '' || str_contains($password, "\0")) {
            $this->error('Use at least 12 characters and no more than 72 bytes for your password.');

            return self::FAILURE;
        }

        $confirmation = (string) $this->secret('Confirm password', false);

        if ($password !== $confirmation) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($name, $email, $password, $slug) {
            if ($this->hasExistingData()) {
                return false;
            }

            $owner = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $owner->portfolio()->create([
                'slug' => $slug,
                'display_name' => $name,
                'template' => 'classic',
            ]);

            return true;
        });

        if (! $created) {
            return $this->refuseExistingData();
        }

        $this->info('Setup complete. Your portfolio is a private draft.');
        $this->line('Log in at /admin/login using your chosen email and password.');

        return self::SUCCESS;
    }

    private function hasExistingData(): bool
    {
        foreach (self::TABLES as $table) {
            if (DB::table($table)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function refuseExistingData(): int
    {
        $this->error('Setup refused: existing account or portfolio data was found.');
        $this->line('Use the existing installation or a fresh empty database.');

        return self::FAILURE;
    }
}
