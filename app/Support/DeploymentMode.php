<?php

namespace App\Support;

use App\Models\Portfolio;

class DeploymentMode
{
    public function isStandalone(): bool
    {
        return config('portfolio.mode') === 'standalone';
    }

    public function publicUrl(Portfolio $portfolio): string
    {
        if ($this->isStandalone() &&
            config('portfolio.standalone_slug') === $portfolio->slug) {
            return route('home');
        }

        return route('portfolio.home', $portfolio->slug);
    }

    public function standalonePortfolio(): ?Portfolio
    {
        if (! $this->isStandalone()) {
            return null;
        }

        $slug = config('portfolio.standalone_slug');

        if (! is_string($slug) || trim($slug) === '') {
            return null;
        }

        return Portfolio::where('slug', $slug)
            ->where('status', 'published')
            ->first();
    }
}
