<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function contentData(string $prefix): array
    {
        return [
            'experiences' => [
                'title' => "$prefix Position",
                'company' => 'Example Company',
                'start_label' => 'January 2026',
            ],
            'projects' => [
                'title' => "$prefix Project",
                'summary' => 'Example project.',
            ],
            'skills' => [
                'category' => 'Linux',
                'name' => "$prefix Skill",
            ],
            'credentials' => [
                'title' => "$prefix Credential",
            ],
            'posts' => [
                'title' => "$prefix Article",
                'slug' => strtolower($prefix).'-article',
                'body' => 'Example article.',
            ],
        ];
    }

    public function test_content_lists_only_show_owned_records(): void
    {
        $owner = $this->createPortfolioOwner();
        $other = $this->createPortfolioOwner();

        $this->actingAs($owner);

        foreach ($this->contentData('Owner') as $resource => $data) {
            $ownRecord = $owner->portfolio
                ->$resource()
                ->create($data);

            $other->portfolio
                ->$resource()
                ->create($this->contentData('Other')[$resource]);

            $this->get("/admin/{$resource}")
                ->assertOk()
                ->assertViewHas(
                    'rows',
                    fn ($rows) => $rows->count() === 1 &&
                        $rows->first()->is($ownRecord)
                );
        }
    }

    public function test_owner_cannot_access_or_modify_other_users_content(): void
    {
        $owner = $this->createPortfolioOwner();
        $other = $this->createPortfolioOwner();

        $this->actingAs($owner);

        foreach ($this->contentData('Other') as $resource => $data) {
            $record = $other->portfolio
                ->$resource()
                ->create($data);

            $before = $record->fresh()->getAttributes();

            $this->get(
                "/admin/{$resource}/{$record->id}/edit"
            )->assertNotFound();

            $this->put(
                "/admin/{$resource}/{$record->id}",
                $this->contentData('Modified')[$resource]
            )->assertNotFound();

            $this->delete(
                "/admin/{$resource}/{$record->id}"
            )->assertNotFound();

            $this->assertDatabaseHas($resource, [
                'id' => $record->id,
                'portfolio_id' => $other->portfolio->id,
            ]);

            $this->assertSame(
                $before,
                $record->fresh()->getAttributes()
            );
        }
    }

    public function test_submitted_portfolio_id_cannot_override_ownership(): void
    {
        $owner = $this->createPortfolioOwner();
        $other = $this->createPortfolioOwner();

        $this->actingAs($owner);

        foreach ($this->contentData('Original') as $resource => $data) {
            $this->post("/admin/{$resource}", $data + [
                'portfolio_id' => $other->portfolio->id,
            ])->assertRedirect("/admin/{$resource}");

            $record = $owner->portfolio
                ->$resource()
                ->firstOrFail();

            $this->assertEquals(
                $owner->portfolio->id,
                $record->portfolio_id
            );

            $this->put(
                "/admin/{$resource}/{$record->id}",
                $this->contentData('Updated')[$resource] + [
                    'portfolio_id' => $other->portfolio->id,
                ]
            )->assertRedirect("/admin/{$resource}");

            $this->assertEquals(
                $owner->portfolio->id,
                $record->fresh()->portfolio_id
            );

            $this->assertEquals(
                0,
                $other->portfolio->$resource()->count()
            );
        }
    }

    public function test_unassigned_project_cannot_be_managed(): void
    {
        $owner = $this->createPortfolioOwner();

        $project = Project::create([
            'title' => 'Unassigned Project',
            'summary' => 'Legacy content.',
        ]);

        $this->actingAs($owner)
            ->get("/admin/projects/{$project->id}/edit")
            ->assertNotFound();

        $this->put("/admin/projects/{$project->id}", [
            'title' => 'Unauthorized Change',
            'summary' => 'Modified content.',
        ])->assertNotFound();

        $this->delete("/admin/projects/{$project->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'Unassigned Project',
            'portfolio_id' => null,
        ]);
    }
}
