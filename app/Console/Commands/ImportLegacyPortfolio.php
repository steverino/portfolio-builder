<?php

namespace App\Console\Commands;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLegacyPortfolio extends Command
{
    protected $signature = 'portfolio:import-legacy
                            {owner : User ID of the portfolio owner}
                            {slug : Public portfolio slug}
                            {--apply : Execute the import}';

    protected $description = 'Import existing portfolio content into a user-owned portfolio';

    private const TABLES = [
        'experiences',
        'projects',
        'skills',
        'credentials',
        'posts',
    ];

    public function handle(): int
    {
        $owner = User::find($this->argument('owner'));
        $slug = (string) $this->argument('slug');

        if (! $owner) {
            $this->error('The specified user does not exist.');

            return self::FAILURE;
        }

        if (
            strlen($slug) > 160 ||
            ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
        ) {
            $this->error('Invalid portfolio slug.');

            return self::FAILURE;
        }

        return DB::transaction(function () use ($owner, $slug) {
            if (Portfolio::exists()) {
                $this->error(
                    'Import refused: a portfolio already exists.'
                );

                return self::FAILURE;
            }

            $settings = DB::table('settings')
                ->pluck('value', 'name');

            $counts = [];

            foreach (self::TABLES as $table) {
                if (
                    DB::table($table)
                        ->whereNotNull('portfolio_id')
                        ->exists()
                ) {
                    $this->error(
                        "Import refused: {$table} contains assigned records."
                    );

                    return self::FAILURE;
                }

                $counts[$table] = DB::table($table)->count();
            }

            $this->info("Owner ID: {$owner->id}");
            $this->info("Owner name: {$owner->name}");
            $this->info("Portfolio slug: {$slug}");

            foreach ($counts as $table => $count) {
                $this->line("{$table}: {$count}");
            }

            $this->info(
                'Total content records: '.array_sum($counts)
            );

            if (! $this->option('apply')) {
                $this->warn(
                    'PREVIEW ONLY — no records were modified.'
                );

                return self::SUCCESS;
            }

            $portfolio = new Portfolio([
                'slug' => $slug,
                'display_name' => $settings['site_name'] ?? $owner->name,
                'headline' => $settings['headline'] ?? null,
                'about' => $settings['about'] ?? null,
                'location' => $settings['location'] ?? null,
                'availability' => $settings['availability'] ?? null,
                'contact_email' => $settings['email'] ?? null,
                'linkedin_url' => $settings['linkedin'] ?? null,
                'github_url' => $settings['github'] ?? null,
                'template' => 'classic',
            ]);

            $portfolio->owner_id = $owner->id;
            $portfolio->status = 'draft';
            $portfolio->save();

            foreach (self::TABLES as $table) {
                DB::table($table)
                    ->whereNull('portfolio_id')
                    ->update([
                        'portfolio_id' => $portfolio->id,
                    ]);
            }

            $this->info(
                "Import successful. Portfolio ID: {$portfolio->id}"
            );

            return self::SUCCESS;
        });
    }
}
