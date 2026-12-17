<?php

namespace App\Support;

use App\Models\Portfolio;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PortfolioResumeStorage
{
    public function store(
        Portfolio $portfolio,
        UploadedFile $file
    ): void {
        $disk = Storage::disk('portfolio_resumes');

        $previousPath = $portfolio->resume_path;

        $path = $disk->putFileAs(
            (string) $portfolio->id,
            $file,
            Str::uuid().'.pdf'
        );

        if (! $path) {
            throw new RuntimeException(
                'Unable to store resume.'
            );
        }

        try {
            $portfolio->resume_path = $path;
            $portfolio->saveOrFail();
        } catch (Throwable $exception) {
            $disk->delete($path);
            $portfolio->resume_path = $previousPath;

            throw $exception;
        }

        if (
            $previousPath !== $path &&
            $this->isOwnedPath($portfolio, $previousPath)
        ) {
            $disk->delete($previousPath);
        }
    }

    public function existingPath(Portfolio $portfolio): ?string
    {
        $path = $portfolio->resume_path;

        if (! $this->isOwnedPath($portfolio, $path)) {
            return null;
        }

        return Storage::disk('portfolio_resumes')->exists($path)
            ? $path
            : null;
    }

    private function isOwnedPath(
        Portfolio $portfolio,
        ?string $path
    ): bool {
        if (! $path) {
            return false;
        }

        return preg_match(
            '~\A'.(int) $portfolio->id.
            '/[a-f0-9-]{36}\.pdf\z~',
            $path
        ) === 1;
    }

    public function download(Portfolio $portfolio): StreamedResponse
    {
        $path = $this->existingPath($portfolio);

        abort_unless($path, 404);

        return Storage::disk('portfolio_resumes')->download(
            $path,
            'Resume.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
