<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ResumeManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $testPublicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testPublicPath = storage_path(
            'framework/testing/resume-'.Str::uuid()
        );

        File::ensureDirectoryExists(
            $this->testPublicPath.'/uploads'
        );

        $this->app->usePublicPath($this->testPublicPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testPublicPath);

        parent::tearDown();
    }

    public function test_user_can_upload_resume(): void
    {
        $user = $this->createPortfolioOwner();

        $content = "%PDF-1.4\nTest resume content\n%%EOF\n";

        $source = $this->testPublicPath.'/test-upload.pdf';

        File::put($source, $content);

        $file = new UploadedFile(
            $source,
            'test-resume.pdf',
            'application/pdf',
            null,
            true
        );

        $this->actingAs($user)
            ->post('/admin/settings', [
                'site_name' => 'Test Portfolio',
                'resume' => $file,
            ])
            ->assertRedirect('/admin/settings');

        $this->assertFileExists(
            public_path('uploads/resume.pdf')
        );

        $this->assertSame(
            $content,
            File::get(public_path('uploads/resume.pdf'))
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('Download resume (PDF)');
    }

    public function test_visitor_can_download_resume(): void
    {
        File::put(
            public_path('uploads/resume.pdf'),
            "%PDF-1.4\nTest resume content\n%%EOF\n"
        );

        $this->get('/resume')
            ->assertOk()
            ->assertDownload('Resume.pdf');
    }

    public function test_missing_resume_returns_not_found(): void
    {
        $this->get('/resume')
            ->assertNotFound();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Download resume (PDF)');
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        $user = $this->createPortfolioOwner();

        $existingContent = 'Existing test resume';

        File::put(
            public_path('uploads/resume.pdf'),
            $existingContent
        );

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
            $existingContent,
            File::get(public_path('uploads/resume.pdf'))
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

        $this->assertFileDoesNotExist(
            public_path('uploads/resume.pdf')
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

        $this->assertFileDoesNotExist(
            public_path('uploads/resume.pdf')
        );
    }
}
