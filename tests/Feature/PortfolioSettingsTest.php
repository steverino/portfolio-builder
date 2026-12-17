<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_access_settings(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->get('/admin/settings')
            ->assertOk();
    }

    public function test_guest_cannot_access_settings(): void
    {
        $this->get('/admin/settings')
            ->assertRedirect(route('login'));
    }

    public function test_user_can_save_portfolio_settings(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->post('/admin/settings', [
                'site_name' => 'Updated Portfolio',
                'headline' => 'Linux Systems Administrator',
                'location' => 'Pittsburgh, Pennsylvania',
                'about' => 'This is a test portfolio.',
                'email' => 'contact@example.com',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertDatabaseHas('portfolios', [
            'owner_id' => $user->id,
            'display_name' => 'Updated Portfolio',
            'headline' => 'Linux Systems Administrator',
            'location' => 'Pittsburgh, Pennsylvania',
            'about' => 'This is a test portfolio.',
            'contact_email' => 'contact@example.com',
        ]);

        $this->assertDatabaseCount('settings', 0);

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('Updated Portfolio')
            ->assertSee('Linux Systems Administrator')
            ->assertSee('This is a test portfolio.');
    }

    public function test_settings_require_a_site_name(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'site_name' => '',
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasErrors('site_name');

        $this->assertDatabaseHas('portfolios', [
            'owner_id' => $user->id,
            'display_name' => 'Test Portfolio',
        ]);
    }

    public function test_guest_cannot_modify_settings(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->post('/admin/settings', [
            'site_name' => 'Unauthorized Change',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('portfolios', [
            'owner_id' => $owner->id,
            'display_name' => 'Test Portfolio',
        ]);
    }

    public function test_portfolio_settings_are_isolated(): void
    {
        $firstOwner = $this->createPortfolioOwner();
        $secondOwner = $this->createPortfolioOwner();

        $this->actingAs($firstOwner)
            ->post('/admin/settings', [
                'site_name' => 'First Owner Profile',
                'headline' => 'Linux Administrator',
            ])
            ->assertRedirect('/admin/settings');

        $this->actingAs($secondOwner)
            ->post('/admin/settings', [
                'site_name' => 'Second Owner Profile',
                'headline' => 'Network Technician',
            ])
            ->assertRedirect('/admin/settings');

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('Second Owner Profile')
            ->assertDontSee('First Owner Profile');

        $this->actingAs($firstOwner)
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('First Owner Profile')
            ->assertDontSee('Second Owner Profile');
    }

    public function test_sensitive_portfolio_fields_cannot_be_overridden(): void
    {
        $owner = $this->createPortfolioOwner();
        $other = $this->createPortfolioOwner();

        $portfolio = $owner->portfolio;
        $originalSlug = $portfolio->slug;

        $this->actingAs($owner)
            ->post('/admin/settings', [
                'site_name' => 'Updated Name',
                'portfolio_id' => $other->portfolio->id,
                'owner_id' => $other->id,
                'slug' => 'unauthorized-slug',
                'status' => 'published',
                'resume_path' => 'unauthorized.pdf',
            ])
            ->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('portfolios', [
            'id' => $portfolio->id,
            'owner_id' => $owner->id,
            'display_name' => 'Updated Name',
            'slug' => $originalSlug,
            'status' => 'draft',
            'resume_path' => null,
        ]);

        $this->assertDatabaseHas('portfolios', [
            'id' => $other->portfolio->id,
            'display_name' => 'Test Portfolio',
        ]);
    }
}
