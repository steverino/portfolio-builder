<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_skill(): void
    {
        $user = $this->createStandaloneOwner();

        $this->actingAs($user)
            ->post('/admin/skills', [
                'category' => 'Linux Administration',
                'name' => 'Red Hat Enterprise Linux',
                'sort_order' => 10,
            ])
            ->assertRedirect('/admin/skills');

        $this->assertDatabaseHas('skills', [
            'category' => 'Linux Administration',
            'name' => 'Red Hat Enterprise Linux',
            'sort_order' => 10,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Linux Administration')
            ->assertSee('Red Hat Enterprise Linux');
    }

    public function test_user_can_update_skill(): void
    {
        $user = $this->createStandaloneOwner();

        $skill = $user->portfolio->skills()->create([
            'category' => 'Networking',
            'name' => 'DNS',
            'sort_order' => 10,
        ]);

        $this->actingAs($user)
            ->put("/admin/skills/{$skill->id}", [
                'category' => 'Networking',
                'name' => 'DNS and DHCP',
                'sort_order' => 20,
            ])
            ->assertRedirect('/admin/skills');

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'name' => 'DNS and DHCP',
            'sort_order' => 20,
        ]);

        $this->get('/')
            ->assertSee('DNS and DHCP');
    }

    public function test_user_can_delete_skill(): void
    {
        $user = $this->createStandaloneOwner();

        $skill = $user->portfolio->skills()->create([
            'category' => 'Testing',
            'name' => 'Temporary Skill',
        ]);

        $this->actingAs($user)
            ->delete("/admin/skills/{$skill->id}")
            ->assertRedirect('/admin/skills');

        $this->assertDatabaseMissing('skills', [
            'id' => $skill->id,
        ]);

        $this->get('/')
            ->assertDontSee('Temporary Skill');
    }

    public function test_skills_are_grouped_and_sorted(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->skills()->create([
            'category' => 'Linux Administration',
            'name' => 'Logical Volume Management',
            'sort_order' => 20,
        ]);

        $user->portfolio->skills()->create([
            'category' => 'Networking',
            'name' => 'TCP/IP',
            'sort_order' => 30,
        ]);

        $user->portfolio->skills()->create([
            'category' => 'Linux Administration',
            'name' => 'Red Hat Enterprise Linux',
            'sort_order' => 10,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'Linux Administration',
                'Red Hat Enterprise Linux, Logical Volume Management',
                'Networking',
                'TCP/IP',
            ]);
    }

    public function test_skill_requires_category_and_name(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/skills/create')
            ->post('/admin/skills', [])
            ->assertRedirect('/admin/skills/create')
            ->assertSessionHasErrors(['category', 'name']);

        $this->assertDatabaseCount('skills', 0);
    }

    public function test_guest_cannot_create_skill(): void
    {
        $this->post('/admin/skills', [
            'category' => 'Testing',
            'name' => 'Unauthorized Skill',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('skills', 0);
    }
}
