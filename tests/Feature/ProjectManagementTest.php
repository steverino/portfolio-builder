<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_project(): void
    {
        $user = $this->createStandaloneOwner();

        $this->actingAs($user)
            ->post('/admin/projects', [
                'title' => 'Linux Administration Lab',
                'summary' => 'A Linux training environment.',
                'tags' => 'Linux, RHEL, Proxmox',
                'is_published' => true,
                'sort_order' => 10,
            ])
            ->assertRedirect('/admin/projects');

        $this->assertDatabaseHas('projects', [
            'title' => 'Linux Administration Lab',
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Linux Administration Lab');
    }

    public function test_user_can_update_project(): void
    {
        $user = $this->createStandaloneOwner();

        $project = $user->portfolio->projects()->create([
            'title' => 'Original Project',
            'summary' => 'Original description.',
        ]);

        $this->actingAs($user)
            ->put("/admin/projects/{$project->id}", [
                'title' => 'Updated Project',
                'summary' => 'Updated description.',
                'is_published' => true,
            ])
            ->assertRedirect('/admin/projects');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'Updated Project',
            'summary' => 'Updated description.',
        ]);

        $this->get('/')
            ->assertSee('Updated Project')
            ->assertDontSee('Original Project');
    }

    public function test_user_can_delete_project(): void
    {
        $user = $this->createStandaloneOwner();

        $project = $user->portfolio->projects()->create([
            'title' => 'Temporary Project',
            'summary' => 'Project for deletion testing.',
        ]);

        $this->actingAs($user)
            ->delete("/admin/projects/{$project->id}")
            ->assertRedirect('/admin/projects');

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);

        $this->get('/')
            ->assertDontSee('Temporary Project');
    }

    public function test_unpublished_project_is_hidden_from_public_site(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->projects()->create([
            'title' => 'Public Project',
            'summary' => 'Visible to visitors.',
            'is_published' => true,
        ]);

        $user->portfolio->projects()->create([
            'title' => 'Private Project',
            'summary' => 'Hidden from visitors.',
            'is_published' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Public Project')
            ->assertDontSee('Private Project');
    }

    public function test_project_requires_title_and_summary(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/projects/create')
            ->post('/admin/projects', [])
            ->assertRedirect('/admin/projects/create')
            ->assertSessionHasErrors(['title', 'summary']);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_guest_cannot_create_project(): void
    {
        $this->post('/admin/projects', [
            'title' => 'Unauthorized Project',
            'summary' => 'Unauthorized submission.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('projects', 0);
    }
}
