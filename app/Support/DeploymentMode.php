<?php

namespace App\Support;

use App\Models\Portfolio;

class DeploymentMode
{
    public function isStandalone(): bool
    {
        return config('portfolio.mode') === 'standalone';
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
