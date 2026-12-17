<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->get('/admin')
            ->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createPortfolioOwner();

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_invalid_password(): void
    {
        $user = $this->createPortfolioOwner();

        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_user_can_logout(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->get('/admin')
            ->assertRedirect(route('login'));
    }
}
