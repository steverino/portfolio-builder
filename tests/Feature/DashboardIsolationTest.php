<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_only_owned_projects(): void
    {
        $firstOwner = $this->createPortfolioOwner();
        $secondOwner = $this->createPortfolioOwner();

        $firstOwner->portfolio->projects()->create([
            'title' => 'First Owner Project',
            'summary' => 'First owner content.',
        ]);

        $secondOwner->portfolio->projects()->create([
            'title' => 'Second Owner Project One',
            'summary' => 'Second owner content.',
        ]);

        $secondOwner->portfolio->projects()->create([
            'title' => 'Second Owner Project Two',
            'summary' => 'Second owner content.',
        ]);

        Project::create([
            'title' => 'Unassigned Project',
            'summary' => 'Legacy unassigned content.',
        ]);

        $this->actingAs($firstOwner)
            ->get('/admin')
            ->assertOk()
            ->assertViewHas(
                'resources',
                fn ($resources) => $resources['projects']['count'] === 1
            );

        $this->actingAs($secondOwner)
            ->get('/admin')
            ->assertOk()
            ->assertViewHas(
                'resources',
                fn ($resources) => $resources['projects']['count'] === 2
            );
    }

    public function test_dashboard_counts_all_owned_content_types(): void
    {
        $owner = $this->createPortfolioOwner();
        $portfolio = $owner->portfolio;

        $portfolio->experiences()->create([
            'title' => 'IT Technician',
            'company' => 'Example Company',
            'start_label' => 'January 2026',
        ]);

        $portfolio->projects()->create([
            'title' => 'Linux Lab',
            'summary' => 'Training project.',
        ]);

        $portfolio->skills()->create([
            'category' => 'Linux',
            'name' => 'RHEL',
        ]);

        $portfolio->credentials()->create([
            'title' => 'Example Credential',
        ]);

        $portfolio->posts()->create([
            'title' => 'Example Article',
            'body' => 'Article content.',
        ]);

        $this->actingAs($owner)
            ->get('/admin')
            ->assertOk()
            ->assertViewHas(
                'resources',
                function ($resources) {
                    foreach ([
                        'experiences',
                        'projects',
                        'skills',
                        'credentials',
                        'posts',
                    ] as $resource) {
                        if ($resources[$resource]['count'] !== 1) {
                            return false;
                        }
                    }

                    return true;
                }
            );
    }
}
