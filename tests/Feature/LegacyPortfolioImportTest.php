<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyPortfolioImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_does_not_modify_database(): void
    {
        $owner = User::factory()->create();

        $project = Project::create([
            'title' => 'Legacy Project',
            'summary' => 'Existing content.',
        ]);

        $this->artisan('portfolio:import-legacy', [
            'owner' => $owner->id,
            'slug' => 'test-portfolio',
        ])->assertSuccessful();

        $this->assertDatabaseCount('portfolios', 0);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'portfolio_id' => null,
        ]);
    }

    public function test_import_assigns_existing_content_to_owner(): void
    {
        $owner = User::factory()->create();

        DB::table('settings')->insert([
            [
                'name' => 'site_name',
                'value' => 'Legacy Portfolio',
            ],
            [
                'name' => 'headline',
                'value' => 'Linux Administrator',
            ],
        ]);

        $records = [
            'experiences' => [
                'title' => 'IT Support Specialist',
                'company' => 'Example Company',
                'start_label' => 'January 2026',
            ],
            'projects' => [
                'title' => 'Linux Lab',
                'summary' => 'Training project.',
            ],
            'skills' => [
                'category' => 'Linux',
                'name' => 'RHEL',
            ],
            'credentials' => [
                'title' => 'Example Credential',
            ],
            'posts' => [
                'title' => 'Legacy Article',
                'slug' => 'legacy-article',
                'body' => 'Existing article content.',
            ],
        ];

        foreach ($records as $table => $data) {
            DB::table($table)->insert($data);
        }

        $this->artisan('portfolio:import-legacy', [
            'owner' => $owner->id,
            'slug' => 'legacy-portfolio',
            '--apply' => true,
        ])->assertSuccessful();

        $portfolio = Portfolio::where(
            'owner_id',
            $owner->id
        )->firstOrFail();

        $this->assertDatabaseHas('portfolios', [
            'owner_id' => $owner->id,
            'slug' => 'legacy-portfolio',
            'display_name' => 'Legacy Portfolio',
            'headline' => 'Linux Administrator',
            'status' => 'draft',
        ]);

        foreach (array_keys($records) as $table) {
            $this->assertDatabaseCount($table, 1);

            $this->assertDatabaseHas($table, [
                'portfolio_id' => $portfolio->id,
            ]);
        }

        $this->assertDatabaseCount('settings', 2);
    }

    public function test_duplicate_import_is_refused(): void
    {
        $owner = User::factory()->create();

        $arguments = [
            'owner' => $owner->id,
            'slug' => 'test-portfolio',
            '--apply' => true,
        ];

        $this->artisan(
            'portfolio:import-legacy',
            $arguments
        )->assertSuccessful();

        $this->artisan(
            'portfolio:import-legacy',
            $arguments
        )->assertFailed();

        $this->assertDatabaseCount('portfolios', 1);
    }

    public function test_import_rejects_unknown_owner(): void
    {
        $this->artisan('portfolio:import-legacy', [
            'owner' => 999999,
            'slug' => 'test-portfolio',
            '--apply' => true,
        ])->assertFailed();

        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_import_rejects_invalid_slug(): void
    {
        $owner = User::factory()->create();

        $this->artisan('portfolio:import-legacy', [
            'owner' => $owner->id,
            'slug' => 'Invalid Portfolio Slug!',
            '--apply' => true,
        ])->assertFailed();

        $this->assertDatabaseCount('portfolios', 0);
    }
}
