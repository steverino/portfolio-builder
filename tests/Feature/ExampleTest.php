<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_loads(): void
    {
        config(['portfolio.mode' => 'hosted']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Portfolio Builder');
    }

    public function test_admin_login_page_loads(): void
    {
        $this->get('/admin/login')
            ->assertOk();
    }

    public function test_admin_requires_authentication(): void
    {
        $this->get('/admin')
            ->assertRedirect(route('login'));
    }
}
