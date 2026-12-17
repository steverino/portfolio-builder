<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortfolioSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => 'new-owner',
        ]);
    }

    public function test_setup_creates_owner_and_private_draft(): void
    {
        $this->artisan('portfolio:setup')
            ->expectsQuestion('Your name', 'New Owner')
            ->expectsQuestion('Login email', 'owner@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'Long-test-password')
            ->expectsQuestion('Confirm password', 'Long-test-password')
            ->assertSuccessful();

        $owner = User::where('email', 'owner@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('Long-test-password', $owner->password));
        $this->assertNotSame('Long-test-password', $owner->password);
        $this->assertDatabaseHas('portfolios', [
            'owner_id' => $owner->id,
            'slug' => 'new-owner',
            'display_name' => 'New Owner',
            'status' => 'draft',
            'contact_email' => null,
        ]);

        $this->get('/')->assertNotFound();
        $this->post('/admin/login', [
            'email' => 'owner@example.com',
            'password' => 'Long-test-password',
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertOk();

        $this->artisan('portfolio:setup')->assertFailed();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('portfolios', 1);
    }

    public function test_setup_rejects_hosted_mode(): void
    {
        config(['portfolio.mode' => 'hosted']);

        $this->artisan('portfolio:setup')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_requires_valid_configured_slug(): void
    {
        config(['portfolio.standalone_slug' => null]);
        $this->artisan('portfolio:setup')->assertFailed();

        config(['portfolio.standalone_slug' => 'Invalid Slug']);
        $this->artisan('portfolio:setup')->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_preserves_existing_user_without_portfolio(): void
    {
        $owner = User::factory()->create();
        $hash = $owner->password;

        $this->artisan('portfolio:setup')->assertFailed();

        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_setup_preserves_existing_portfolio(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->artisan('portfolio:setup')->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('portfolios', 1);
        $this->assertSame('Test Portfolio', $owner->portfolio()->firstOrFail()->display_name);
    }

    public function test_setup_refuses_unassigned_legacy_content(): void
    {
        $project = Project::create([
            'title' => 'Existing Project',
            'summary' => 'Existing content.',
        ]);

        $this->artisan('portfolio:setup')->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('portfolios', 0);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'portfolio_id' => null,
        ]);
    }

    public function test_setup_rejects_invalid_email(): void
    {
        $this->artisan('portfolio:setup')
            ->expectsQuestion('Your name', 'New Owner')
            ->expectsQuestion('Login email', 'invalid-email')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_setup_rejects_short_password(): void
    {
        $this->artisan('portfolio:setup')
            ->expectsQuestion('Your name', 'New Owner')
            ->expectsQuestion('Login email', 'owner@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_setup_rejects_mismatched_passwords(): void
    {
        $this->artisan('portfolio:setup')
            ->expectsQuestion('Your name', 'New Owner')
            ->expectsQuestion('Login email', 'owner@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'Long-test-password')
            ->expectsQuestion('Confirm password', 'Another-password')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('portfolios', 0);
    }
}
