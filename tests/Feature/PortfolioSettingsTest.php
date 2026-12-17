<?php

namespace Tests\Feature;

use App\Models\User;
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
                'site_name' => 'Test Portfolio',
                'headline' => 'Linux Systems Administrator',
                'location' => 'Pittsburgh, Pennsylvania',
                'about' => 'This is a test portfolio.',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertDatabaseHas('settings', [
            'name' => 'site_name',
            'value' => 'Test Portfolio',
        ]);

        $this->assertDatabaseHas('settings', [
            'name' => 'headline',
            'value' => 'Linux Systems Administrator',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Test Portfolio')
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

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_guest_cannot_modify_settings(): void
    {
        $this->post('/admin/settings', [
            'site_name' => 'Unauthorized Change',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('settings', 0);
    }
}
