<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPortfolioIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedPortfolio(
        string $name
    ): Portfolio {
        $owner = $this->createPortfolioOwner();
        $portfolio = $owner->portfolio;

        $portfolio->display_name = $name;
        $portfolio->status = 'published';
        $portfolio->save();

        return $portfolio;
    }

    public function test_published_portfolio_displays_only_owned_content(): void
    {
        $first = $this->createPublishedPortfolio('FirstProfile');
        $second = $this->createPublishedPortfolio('SecondProfile');

        foreach ([$first, $second] as $portfolio) {
            $name = $portfolio->display_name;

            $portfolio->experiences()->create([
                'title' => "$name Position",
                'company' => 'Example Company',
                'start_label' => 'January 2026',
                'is_visible' => true,
            ]);

            $portfolio->projects()->create([
                'title' => "$name Project",
                'summary' => 'Example project.',
                'is_published' => true,
            ]);

            $portfolio->skills()->create([
                'category' => 'Linux',
                'name' => "$name Skill",
            ]);

            $portfolio->credentials()->create([
                'title' => "$name Credential",
            ]);

            $portfolio->posts()->create([
                'title' => "$name Article",
                'body' => 'Article content.',
                'is_published' => true,
            ]);
        }

        $this->get("/p/{$first->slug}")
            ->assertOk()
            ->assertSee('FirstProfile')
            ->assertSee('FirstProfile Position')
            ->assertSee('FirstProfile Project')
            ->assertSee('FirstProfile Skill')
            ->assertSee('FirstProfile Credential')
            ->assertSee('FirstProfile Article')
            ->assertDontSee('SecondProfile');

        $this->get("/p/{$second->slug}")
            ->assertOk()
            ->assertSee('SecondProfile')
            ->assertDontSee('FirstProfile');
    }

    public function test_draft_portfolio_is_not_public(): void
    {
        $owner = $this->createPortfolioOwner();
        $portfolio = $owner->portfolio;

        $post = $portfolio->posts()->create([
            'title' => 'Published Article',
            'body' => 'Article content.',
            'is_published' => true,
        ]);

        $this->get("/p/{$portfolio->slug}")
            ->assertNotFound();

        $this->get("/p/{$portfolio->slug}/blog")
            ->assertNotFound();

        $this->get(
            "/p/{$portfolio->slug}/blog/{$post->slug}"
        )->assertNotFound();
    }

    public function test_unknown_portfolio_returns_not_found(): void
    {
        $this->get('/p/nonexistent-portfolio')
            ->assertNotFound();

        $this->get('/p/nonexistent-portfolio/blog')
            ->assertNotFound();
    }

    public function test_portfolio_hides_unpublished_content(): void
    {
        $portfolio = $this->createPublishedPortfolio('TestProfile');

        $portfolio->projects()->create([
            'title' => 'Hidden Project',
            'summary' => 'Private project.',
            'is_published' => false,
        ]);

        $portfolio->experiences()->create([
            'title' => 'Hidden Position',
            'company' => 'Example Company',
            'start_label' => 'January 2026',
            'is_visible' => false,
        ]);

        $post = $portfolio->posts()->create([
            'title' => 'Hidden Article',
            'body' => 'Private article.',
            'is_published' => false,
        ]);

        $this->get("/p/{$portfolio->slug}")
            ->assertOk()
            ->assertDontSee('Hidden Project')
            ->assertDontSee('Hidden Position')
            ->assertDontSee('Hidden Article');

        $this->get("/p/{$portfolio->slug}/blog")
            ->assertOk()
            ->assertDontSee('Hidden Article');

        $this->get(
            "/p/{$portfolio->slug}/blog/{$post->slug}"
        )->assertNotFound();
    }

    public function test_blog_routes_are_scoped_to_portfolio(): void
    {
        $first = $this->createPublishedPortfolio('FirstProfile');
        $second = $this->createPublishedPortfolio('SecondProfile');

        $firstPost = $first->posts()->create([
            'title' => 'First Owner Article',
            'body' => 'First article content.',
            'is_published' => true,
        ]);

        $secondPost = $second->posts()->create([
            'title' => 'Second Owner Article',
            'body' => 'Second article content.',
            'is_published' => true,
        ]);

        $this->get("/p/{$first->slug}/blog")
            ->assertOk()
            ->assertSee('First Owner Article')
            ->assertDontSee('Second Owner Article')
            ->assertSee(
                route('portfolio.blog.show', [
                    $first->slug,
                    $firstPost->slug,
                ])
            );

        $this->get(
            "/p/{$first->slug}/blog/{$firstPost->slug}"
        )
            ->assertOk()
            ->assertSee('First article content.')
            ->assertSee(route('portfolio.home', $first->slug))
            ->assertDontSee('Download resume (PDF)');

        $this->get(
            "/p/{$first->slug}/blog/{$secondPost->slug}"
        )->assertNotFound();
    }
}
