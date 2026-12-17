<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortfolioResumeStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioPublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('portfolio_resumes');
    }

    public function test_draft_dashboard_shows_publication_controls(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->actingAs($owner)->get('/admin')
            ->assertOk()
            ->assertSee('Portfolio visibility')
            ->assertSee('Draft')
            ->assertSee('Publish portfolio')
            ->assertDontSee('View public portfolio');
    }

    public function test_owner_can_publish_standalone_portfolio(): void
    {
        $owner = $this->createPortfolioOwner();
        $portfolio = $owner->portfolio;

        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => $portfolio->slug,
        ]);

        $this->get('/')->assertNotFound();

        $this->actingAs($owner)
            ->post(route('admin.portfolio.publish'))
            ->assertRedirect('/admin')
            ->assertSessionHas('ok');

        $this->assertSame('published', $portfolio->fresh()->status);

        $this->get('/')
            ->assertOk()
            ->assertSee('Test Portfolio');

        $this->get('/admin')
            ->assertOk()
            ->assertViewHas('publicUrl', route('home'))
            ->assertSee('Published')
            ->assertSee('View public portfolio')
            ->assertSee('Unpublish portfolio');
    }

    public function test_unpublishing_hides_public_pages_and_resume_without_deleting_content(): void
    {
        $owner = $this->createStandaloneOwner();
        $portfolio = $owner->portfolio;

        $post = $portfolio->posts()->create([
            'title' => 'Example Article',
            'slug' => 'example-article',
            'body' => 'Example body.',
            'is_published' => true,
        ]);

        (new PortfolioResumeStorage)->store(
            $portfolio,
            UploadedFile::fake()->createWithContent('resume.pdf', 'Resume content')
        );

        $this->get('/blog/example-article')->assertOk();
        $this->get('/resume')->assertOk();

        $this->actingAs($owner)
            ->post(route('admin.portfolio.unpublish'))
            ->assertRedirect('/admin')
            ->assertSessionHas('ok');

        $this->assertSame('draft', $portfolio->fresh()->status);

        foreach ([
            '/',
            '/blog',
            '/blog/example-article',
            '/resume',
            "/p/{$portfolio->slug}",
            "/p/{$portfolio->slug}/blog/example-article",
            "/p/{$portfolio->slug}/resume",
        ] as $url) {
            $this->get($url)->assertNotFound();
        }

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'is_published' => true]);
        Storage::disk('portfolio_resumes')->assertExists($portfolio->resume_path);

        $this->get('/admin/settings/resume')
            ->assertOk()
            ->assertStreamedContent('Resume content');

        $this->post(route('admin.portfolio.publish'))->assertRedirect('/admin');
        $this->get('/blog/example-article')->assertOk();
        $this->get('/resume')->assertOk();
    }

    public function test_hosted_dashboard_links_to_the_owned_public_portfolio(): void
    {
        $owner = $this->createStandaloneOwner();
        $portfolio = $owner->portfolio;
        config(['portfolio.mode' => 'hosted']);

        $url = route('portfolio.home', $portfolio->slug);

        $this->actingAs($owner)->get('/admin')
            ->assertOk()
            ->assertViewHas('publicUrl', $url)
            ->assertSee($url);

        $this->get($url)->assertOk();

        config([
            'portfolio.mode' => 'standalone',
            'portfolio.standalone_slug' => 'another-portfolio',
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertViewHas('publicUrl', $url);
    }

    public function test_submitted_fields_cannot_change_another_portfolio(): void
    {
        $owner = $this->createPortfolioOwner();
        $other = $this->createPortfolioOwner();

        $fields = [
            'portfolio_id' => $other->portfolio->id,
            'owner_id' => $other->id,
            'slug' => $other->portfolio->slug,
            'status' => 'draft',
        ];

        $this->actingAs($owner)
            ->post(route('admin.portfolio.publish'), $fields)
            ->assertRedirect('/admin');

        $this->assertSame('published', $owner->portfolio->fresh()->status);
        $this->assertSame('draft', $other->portfolio->fresh()->status);

        $other->portfolio->status = 'published';
        $other->portfolio->save();

        $this->post(route('admin.portfolio.unpublish'), array_merge($fields, ['status' => 'published']))
            ->assertRedirect('/admin');

        $this->assertSame('draft', $owner->portfolio->fresh()->status);
        $this->assertSame('published', $other->portfolio->fresh()->status);
    }

    public function test_guests_cannot_change_publication_status(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->post(route('admin.portfolio.publish'))->assertRedirect(route('login'));
        $this->post(route('admin.portfolio.unpublish'))->assertRedirect(route('login'));

        $this->assertSame('draft', $owner->portfolio->fresh()->status);
    }

    public function test_users_without_portfolios_cannot_publish_or_unpublish(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.portfolio.publish'))->assertForbidden();
        $this->post(route('admin.portfolio.unpublish'))->assertForbidden();
    }

    public function test_publication_actions_do_not_accept_get_requests(): void
    {
        $owner = $this->createPortfolioOwner();

        $this->actingAs($owner)->get(route('admin.portfolio.publish'))->assertStatus(405);
        $this->get(route('admin.portfolio.unpublish'))->assertStatus(405);
        $this->assertSame('draft', $owner->portfolio->fresh()->status);
    }
}
