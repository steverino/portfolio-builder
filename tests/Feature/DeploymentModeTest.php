<?php

namespace Tests\Feature;

use App\Support\DeploymentMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_hosted_mode_does_not_select_standalone_portfolio(): void
    {
        config(['portfolio.mode' => 'hosted']);

        $deployment = new DeploymentMode;

        $this->assertFalse($deployment->isStandalone());
        $this->assertNull($deployment->standalonePortfolio());
    }

    public function test_standalone_mode_selects_configured_published_portfolio(): void
    {
        $first = $this->createPortfolioOwner()->portfolio;
        $second = $this->createPortfolioOwner()->portfolio;

        $first->status = 'published';
        $first->save();

        $second->status = 'published';
        $second->save();

        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => $second->slug,
        ]);

        $deployment = new DeploymentMode;

        $this->assertTrue($deployment->isStandalone());

        $this->assertTrue(
            $deployment->standalonePortfolio()->is($second)
        );
    }

    public function test_standalone_mode_rejects_draft_portfolio(): void
    {
        $portfolio = $this->createPortfolioOwner()->portfolio;

        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => $portfolio->slug,
        ]);

        $this->assertNull(
            (new DeploymentMode)->standalonePortfolio()
        );
    }

    public function test_standalone_mode_requires_explicit_slug(): void
    {
        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => null,
        ]);

        $this->assertNull(
            (new DeploymentMode)->standalonePortfolio()
        );
    }

    public function test_unknown_standalone_slug_is_rejected(): void
    {
        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => 'nonexistent-portfolio',
        ]);

        $this->assertNull(
            (new DeploymentMode)->standalonePortfolio()
        );
    }
}
