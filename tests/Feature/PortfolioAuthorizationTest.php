<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PortfolioAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_own_portfolio(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->assertTrue(
            Gate::forUser($owner)
                ->allows('manage', $owner->portfolio)
        );
    }

    public function test_owner_cannot_manage_another_portfolio(): void
    {
        $firstOwner = $this->createPortfolioOwner();
        $secondOwner = $this->createPortfolioOwner();

        $this->assertFalse(
            Gate::forUser($firstOwner)
                ->allows('manage', $secondOwner->portfolio)
        );

        $this->assertFalse(
            Gate::forUser($secondOwner)
                ->allows('manage', $firstOwner->portfolio)
        );
    }

    public function test_user_without_portfolio_cannot_manage_portfolio(): void
    {
        $owner = $this->createPortfolioOwner();
        $otherUser = User::factory()->create();

        $this->assertFalse(
            Gate::forUser($otherUser)
                ->allows('manage', $owner->portfolio)
        );
    }

    public function test_guest_cannot_manage_portfolio(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->assertFalse(
            Gate::allows('manage', $owner->portfolio)
        );
    }
}
