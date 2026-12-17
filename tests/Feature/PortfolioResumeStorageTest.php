<?php

namespace Tests\Feature;

use App\Support\PortfolioResumeStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioResumeStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolios_store_resumes_separately(): void
    {
        Storage::fake('portfolio_resumes');

        $first = $this->createPortfolioOwner()->portfolio;
        $second = $this->createPortfolioOwner()->portfolio;

        $service = new PortfolioResumeStorage;

        $service->store(
            $first,
            UploadedFile::fake()->createWithContent(
                'first.pdf',
                'First resume'
            )
        );

        $service->store(
            $second,
            UploadedFile::fake()->createWithContent(
                'second.pdf',
                'Second resume'
            )
        );

        $disk = Storage::disk('portfolio_resumes');

        $this->assertNotEquals(
            $first->resume_path,
            $second->resume_path
        );

        $this->assertSame(
            'First resume',
            $disk->get($first->resume_path)
        );

        $this->assertSame(
            'Second resume',
            $disk->get($second->resume_path)
        );

        $this->assertDatabaseHas('portfolios', [
            'id' => $first->id,
            'resume_path' => $first->resume_path,
        ]);

        $this->assertDatabaseHas('portfolios', [
            'id' => $second->id,
            'resume_path' => $second->resume_path,
        ]);
    }

    public function test_replacing_resume_removes_previous_file(): void
    {
        Storage::fake('portfolio_resumes');

        $portfolio = $this->createPortfolioOwner()->portfolio;

        $service = new PortfolioResumeStorage;

        $service->store(
            $portfolio,
            UploadedFile::fake()->createWithContent(
                'original.pdf',
                'Original resume'
            )
        );

        $oldPath = $portfolio->resume_path;

        $service->store(
            $portfolio,
            UploadedFile::fake()->createWithContent(
                'replacement.pdf',
                'Replacement resume'
            )
        );

        $disk = Storage::disk('portfolio_resumes');

        $disk->assertMissing($oldPath);
        $disk->assertExists($portfolio->resume_path);

        $this->assertSame(
            'Replacement resume',
            $disk->get($portfolio->resume_path)
        );
    }

    public function test_resume_path_cannot_reference_another_portfolio(): void
    {
        Storage::fake('portfolio_resumes');

        $first = $this->createPortfolioOwner()->portfolio;
        $second = $this->createPortfolioOwner()->portfolio;

        $service = new PortfolioResumeStorage;

        $service->store(
            $first,
            UploadedFile::fake()->createWithContent(
                'resume.pdf',
                'First owner resume'
            )
        );

        $second->resume_path = $first->resume_path;

        $this->assertNull(
            $service->existingPath($second)
        );

        $this->assertNotNull(
            $service->existingPath($first)
        );
    }

    public function test_missing_resume_returns_null(): void
    {
        Storage::fake('portfolio_resumes');

        $portfolio = $this->createPortfolioOwner()->portfolio;

        $this->assertNull(
            (new PortfolioResumeStorage)
                ->existingPath($portfolio)
        );
    }
}
