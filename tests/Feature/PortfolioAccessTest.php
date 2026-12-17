<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_portfolio_cannot_access_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();

        $this->get('/admin/settings')
            ->assertForbidden();

        $this->get('/admin/projects')
            ->assertForbidden();
    }

    public function test_user_without_portfolio_cannot_create_content(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/admin/projects', [
                'title' => 'Unauthorized Project',
                'summary' => 'Unauthorized content.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_user_without_portfolio_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
