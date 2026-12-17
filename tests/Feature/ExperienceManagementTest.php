<?php

namespace Tests\Feature;

use App\Models\Experience;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExperienceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_experience(): void
    {
        $user = $this->createStandaloneOwner();

        $this->actingAs($user)
            ->post('/admin/experiences', [
                'title' => 'IT Support Specialist',
                'company' => 'Example Company',
                'location' => 'Pittsburgh, Pennsylvania',
                'start_label' => 'January 2024',
                'end_label' => 'December 2025',
                'highlights' => "Resolved technical issues.\nMaintained computer systems.",
                'is_visible' => true,
                'sort_order' => 10,
            ])
            ->assertRedirect('/admin/experiences');

        $this->assertDatabaseHas('experiences', [
            'title' => 'IT Support Specialist',
            'company' => 'Example Company',
            'is_visible' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('IT Support Specialist')
            ->assertSee('Example Company')
            ->assertSee('Pittsburgh, Pennsylvania')
            ->assertSee('January 2024 to December 2025')
            ->assertSee('Resolved technical issues.')
            ->assertSee('Maintained computer systems.');
    }

    public function test_user_can_update_experience(): void
    {
        $user = $this->createStandaloneOwner();

        $experience = $user->portfolio->experiences()->create([
            'title' => 'Original Position',
            'company' => 'Example Company',
            'start_label' => 'January 2024',
        ]);

        $this->actingAs($user)
            ->put("/admin/experiences/{$experience->id}", [
                'title' => 'Updated Position',
                'company' => 'Example Company',
                'start_label' => 'January 2024',
                'is_visible' => true,
            ])
            ->assertRedirect('/admin/experiences');

        $this->assertDatabaseHas('experiences', [
            'id' => $experience->id,
            'title' => 'Updated Position',
        ]);

        $this->get('/')
            ->assertSee('Updated Position')
            ->assertDontSee('Original Position');
    }

    public function test_user_can_delete_experience(): void
    {
        $user = $this->createStandaloneOwner();

        $experience = $user->portfolio->experiences()->create([
            'title' => 'Temporary Position',
            'company' => 'Example Company',
            'start_label' => 'January 2024',
        ]);

        $this->actingAs($user)
            ->delete("/admin/experiences/{$experience->id}")
            ->assertRedirect('/admin/experiences');

        $this->assertDatabaseMissing('experiences', [
            'id' => $experience->id,
        ]);

        $this->get('/')
            ->assertDontSee('Temporary Position');
    }

    public function test_hidden_experience_is_not_displayed(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->experiences()->create([
            'title' => 'Public Position',
            'company' => 'Example Company',
            'start_label' => 'January 2024',
            'is_visible' => true,
        ]);

        $user->portfolio->experiences()->create([
            'title' => 'Hidden Position',
            'company' => 'Example Company',
            'start_label' => 'January 2023',
            'is_visible' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Public Position')
            ->assertDontSee('Hidden Position');
    }

    public function test_current_position_displays_present(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->experiences()->create([
            'title' => 'Current Position',
            'company' => 'Example Company',
            'start_label' => 'January 2026',
            'end_label' => null,
            'is_visible' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('January 2026 to Present');
    }

    public function test_experience_requires_mandatory_fields(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/experiences/create')
            ->post('/admin/experiences', [])
            ->assertRedirect('/admin/experiences/create')
            ->assertSessionHasErrors([
                'title',
                'company',
                'start_label',
            ]);

        $this->assertDatabaseCount('experiences', 0);
    }

    public function test_guest_cannot_create_experience(): void
    {
        $this->post('/admin/experiences', [
            'title' => 'Unauthorized Position',
            'company' => 'Example Company',
            'start_label' => 'January 2026',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('experiences', 0);
    }
}
