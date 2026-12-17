<?php

namespace Tests\Feature;

use App\Support\PortfolioResumeStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResumeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('portfolio_resumes');
    }

    public function test_user_can_upload_resume(): void
    {
        $user = $this->createPortfolioOwner();

        $content = "%PDF-1.4\nTest resume content\n%%EOF\n";

        $this->actingAs($user)
            ->post('/admin/settings', [
                'site_name' => 'Test Portfolio',
                'resume' => UploadedFile::fake()
                    ->createWithContent('resume.pdf', $content),
            ])
            ->assertRedirect('/admin/settings');

        $portfolio = $user->portfolio()->firstOrFail();

        $disk = Storage::disk('portfolio_resumes');

        $disk->assertExists($portfolio->resume_path);

        $this->assertSame(
            $content,
            $disk->get($portfolio->resume_path)
        );

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('A resume is saved');

        $portfolio->status = 'published';
        $portfolio->save();

        $this->get("/p/{$portfolio->slug}")
            ->assertOk()
            ->assertSee('Download resume (PDF)');
    }

    public function test_visitor_can_download_published_resume(): void
    {
        $portfolio = $this->createPortfolioOwner()->portfolio;

        $content = "%PDF-1.4\nPublic resume\n%%EOF\n";

        (new PortfolioResumeStorage)->store(
            $portfolio,
            UploadedFile::fake()
                ->createWithContent('resume.pdf', $content)
        );

        $portfolio->status = 'published';
        $portfolio->save();

        $this->get("/p/{$portfolio->slug}/resume")
            ->assertOk()
            ->assertDownload('Resume.pdf')
            ->assertStreamedContent($content);
    }

    public function test_missing_resume_returns_not_found(): void
    {
        $portfolio = $this->createPortfolioOwner()->portfolio;

        $portfolio->status = 'published';
        $portfolio->save();

        $this->get("/p/{$portfolio->slug}/resume")
            ->assertNotFound();

        $this->get("/p/{$portfolio->slug}")
            ->assertOk()
            ->assertDontSee('Download resume (PDF)');
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        $user = $this->createPortfolioOwner();
        $portfolio = $user->portfolio;

        $content = 'Existing test resume';

        (new PortfolioResumeStorage)->store(
            $portfolio,
            UploadedFile::fake()
                ->createWithContent('original.pdf', $content)
        );

        $originalPath = $portfolio->resume_path;

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'site_name' => 'Test Portfolio',
                'resume' => UploadedFile::fake()->create(
                    'invalid.txt',
                    10,
                    'text/plain'
                ),
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasErrors('resume');

        $this->assertSame(
            $originalPath,
            $portfolio->fresh()->resume_path
        );

        $this->assertSame(
            $content,
            Storage::disk('portfolio_resumes')
                ->get($originalPath)
        );
    }

    public function test_oversized_resume_is_rejected(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/settings')
            ->post('/admin/settings', [
                'site_name' => 'Test Portfolio',
                'resume' => UploadedFile::fake()->create(
                    'large.pdf',
                    8193,
                    'application/pdf'
                ),
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHasErrors('resume');

        $this->assertNull(
            $user->portfolio()->firstOrFail()->resume_path
        );

        $this->assertSame(
            [],
            Storage::disk('portfolio_resumes')->allFiles()
        );
    }

    public function test_guest_cannot_upload_resume(): void
    {
        $this->post('/admin/settings', [
            'site_name' => 'Unauthorized Portfolio',
            'resume' => UploadedFile::fake()->create(
                'unauthorized.pdf',
                100,
                'application/pdf'
            ),
        ])->assertRedirect(route('login'));

        $this->assertSame(
            [],
            Storage::disk('portfolio_resumes')->allFiles()
        );
    }

    public function test_draft_resume_is_private_but_owner_can_download(): void
    {
        $owner = $this->createPortfolioOwner();
        $portfolio = $owner->portfolio;

        $content = 'Private draft resume';

        (new PortfolioResumeStorage)->store(
            $portfolio,
            UploadedFile::fake()
                ->createWithContent('resume.pdf', $content)
        );

        $this->get("/p/{$portfolio->slug}/resume")
            ->assertNotFound();

        $this->actingAs($owner)
            ->get('/admin/settings/resume')
            ->assertOk()
            ->assertDownload('Resume.pdf')
            ->assertStreamedContent($content);
    }

    public function test_users_cannot_overwrite_each_others_resumes(): void
    {
        $firstOwner = $this->createPortfolioOwner();
        $secondOwner = $this->createPortfolioOwner();

        $first = $firstOwner->portfolio;
        $second = $secondOwner->portfolio;

        (new PortfolioResumeStorage)->store(
            $first,
            UploadedFile::fake()
                ->createWithContent('resume.pdf', 'First resume')
        );

        $firstPath = $first->resume_path;

        $this->actingAs($secondOwner)
            ->post('/admin/settings', [
                'site_name' => 'Second Portfolio',
                'portfolio_id' => $first->id,
                'resume_path' => $firstPath,
                'resume' => UploadedFile::fake()
                    ->createWithContent('resume.pdf', 'Second resume'),
            ])
            ->assertRedirect('/admin/settings');

        $second->refresh();

        $this->assertSame(
            $firstPath,
            $first->fresh()->resume_path
        );

        $this->assertNotEquals(
            $firstPath,
            $second->resume_path
        );

        $disk = Storage::disk('portfolio_resumes');

        $this->assertSame(
            'First resume',
            $disk->get($firstPath)
        );

        $this->assertSame(
            'Second resume',
            $disk->get($second->resume_path)
        );

        $this->get('/admin/settings/resume')
            ->assertOk()
            ->assertStreamedContent('Second resume');

        $this->actingAs($firstOwner)
            ->get('/admin/settings/resume')
            ->assertOk()
            ->assertStreamedContent('First resume');
    }

    public function test_guest_cannot_download_private_resume(): void
    {
        $this->get('/admin/settings/resume')
            ->assertRedirect(route('login'));
    }
}
