<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_owns_a_portfolio(): void
    {
        $user = User::factory()->create();

        $portfolio = $user->portfolio()->create([
            'slug' => 'test-portfolio',
            'display_name' => 'Test Portfolio',
        ]);

        $this->assertTrue($user->portfolio->is($portfolio));
        $this->assertTrue($portfolio->owner->is($user));

        $this->assertDatabaseHas('portfolios', [
            'id' => $portfolio->id,
            'owner_id' => $user->id,
        ]);
    }

    public function test_content_belongs_to_correct_portfolio(): void
    {
        $user = User::factory()->create();

        $portfolio = $user->portfolio()->create([
            'slug' => 'test-portfolio',
            'display_name' => 'Test Portfolio',
        ]);

        $records = [
            'experiences' => [
                'title' => 'IT Support Specialist',
                'company' => 'Example Company',
                'start_label' => 'January 2026',
            ],
            'projects' => [
                'title' => 'Linux Lab',
                'summary' => 'Linux training environment.',
            ],
            'skills' => [
                'category' => 'Linux',
                'name' => 'RHEL',
            ],
            'credentials' => [
                'title' => 'Example Certification',
            ],
            'posts' => [
                'title' => 'Linux Training Article',
                'body' => 'Example article content.',
            ],
        ];

        foreach ($records as $relationship => $data) {
            $record = $portfolio->$relationship()->create($data);

            $this->assertEquals(
                $portfolio->id,
                $record->portfolio_id
            );

            $this->assertTrue(
                $record->portfolio->is($portfolio)
            );

            $this->assertTrue(
                $portfolio->$relationship()
                    ->firstOrFail()
                    ->is($record)
            );
        }
    }

    public function test_portfolio_relationships_separate_users_content(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstPortfolio = $firstUser->portfolio()->create([
            'slug' => 'first-portfolio',
            'display_name' => 'First Portfolio',
        ]);

        $secondPortfolio = $secondUser->portfolio()->create([
            'slug' => 'second-portfolio',
            'display_name' => 'Second Portfolio',
        ]);

        $firstProject = $firstPortfolio->projects()->create([
            'title' => 'First User Project',
            'summary' => 'First user content.',
        ]);

        $secondProject = $secondPortfolio->projects()->create([
            'title' => 'Second User Project',
            'summary' => 'Second user content.',
        ]);

        $this->assertCount(1, $firstPortfolio->projects);
        $this->assertCount(1, $secondPortfolio->projects);

        $this->assertTrue(
            $firstPortfolio->projects->contains($firstProject)
        );

        $this->assertFalse(
            $firstPortfolio->projects->contains($secondProject)
        );

        $this->assertTrue(
            $secondPortfolio->projects->contains($secondProject)
        );

        $this->assertFalse(
            $secondPortfolio->projects->contains($firstProject)
        );
    }
}
