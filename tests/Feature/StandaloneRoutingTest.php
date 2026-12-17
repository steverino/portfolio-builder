<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Support\PortfolioResumeStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StandaloneRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('portfolio_resumes');
    }

    public function test_standalone_home_displays_only_selected_portfolio(): void
    {
        $first = $this->createStandaloneOwner()->portfolio;
        $second = $this->createPortfolioOwner()->portfolio;
        $second->status = 'published';
        $second->save();

        foreach ([$first, $second] as $index => $portfolio) {
            $portfolio->projects()->create([
                'title' => $index === 0 ? 'SelectedProject' : 'OtherProject',
                'summary' => 'Project summary.',
                'is_published' => true,
            ]);
        }

        Project::create([
            'title' => 'UnassignedProject',
            'summary' => 'Legacy project.',
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('SelectedProject')
            ->assertDontSee('OtherProject')
            ->assertDontSee('UnassignedProject');
    }

    public function test_standalone_blog_is_scoped_to_selected_portfolio(): void
    {
        $first = $this->createStandaloneOwner()->portfolio;
        $second = $this->createPortfolioOwner()->portfolio;
        $second->status = 'published';
        $second->save();

        $first->posts()->create([
            'title' => 'Selected Article',
            'slug' => 'selected-article',
            'body' => 'Selected article body.',
            'is_published' => true,
        ]);

        $second->posts()->create([
            'title' => 'Other Article',
            'slug' => 'other-article',
            'body' => 'Other article body.',
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('blog.show', 'selected-article'));

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Selected Article')
            ->assertDontSee('Other Article');

        $this->get('/blog/selected-article')
            ->assertOk()
            ->assertSee('Selected article body.');

        $this->get('/blog/other-article')->assertNotFound();
    }

    public function test_standalone_resume_uses_selected_portfolio(): void
    {
        $first = $this->createStandaloneOwner()->portfolio;
        $second = $this->createPortfolioOwner()->portfolio;

        $storage = new PortfolioResumeStorage();

        $storage->store(
            $first,
            UploadedFile::fake()->createWithContent('resume.pdf', 'Selected resume')
        );

        $storage->store(
            $second,
            UploadedFile::fake()->createWithContent('resume.pdf', 'Other resume')
        );

        $this->get('/')
            ->assertOk()
            ->assertSee(route('resume'));

        $this->get('/resume')
            ->assertOk()
            ->assertDownload('Resume.pdf')
            ->assertStreamedContent('Selected resume');
    }

    public function test_hosted_mode_disables_legacy_public_routes(): void
    {
        $portfolio = $this->createStandaloneOwner()->portfolio;
        $portfolio->display_name = 'SelectedProfile';
        $portfolio->save();

        config(['portfolio.mode' => 'hosted']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Portfolio Builder')
            ->assertDontSee('SelectedProfile');

        $this->get('/blog')->assertNotFound();
        $this->get('/blog/example')->assertNotFound();
        $this->get('/resume')->assertNotFound();

        $this->get("/p/{$portfolio->slug}")
            ->assertOk()
            ->assertSee('SelectedProfile');
    }

    public function test_standalone_mode_rejects_unpublished_portfolio(): void
    {
        $portfolio = $this->createStandaloneOwner()->portfolio;
        $portfolio->status = 'draft';
        $portfolio->save();

        $this->get('/')->assertNotFound();
        $this->get('/blog')->assertNotFound();
        $this->get('/resume')->assertNotFound();
    }

    public function test_standalone_mode_requires_valid_configured_slug(): void
    {
        $this->createStandaloneOwner();

        config(['portfolio.standalone_slug' => null]);
        $this->get('/')->assertNotFound();

        config(['portfolio.standalone_slug' => 'unknown-portfolio']);
        $this->get('/')->assertNotFound();
    }
}
