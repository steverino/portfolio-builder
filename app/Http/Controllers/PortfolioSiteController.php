<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Support\PortfolioResumeStorage;

class PortfolioSiteController extends Controller
{
    public function __construct(
        private PortfolioResumeStorage $resumes
    ) {}

    public function home(string $portfolioSlug)
    {
        $portfolio = $this->publishedPortfolio($portfolioSlug);

        return view('home', $this->viewData($portfolio) + [
            'experiences' => $portfolio->experiences()
                ->where('is_visible', true)
                ->orderBy('sort_order')
                ->get(),

            'projects' => $portfolio->projects()
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->get(),

            'skills' => $portfolio->skills()
                ->orderBy('sort_order')
                ->get()
                ->groupBy('category'),

            'credentials' => $portfolio->credentials()
                ->orderBy('sort_order')
                ->get(),

            'posts' => $portfolio->posts()
                ->published()
                ->latest('published_at')
                ->take(3)
                ->get(),
        ]);
    }

    public function blog(string $portfolioSlug)
    {
        $portfolio = $this->publishedPortfolio($portfolioSlug);

        return view('blog.index', $this->viewData($portfolio) + [
            'posts' => $portfolio->posts()
                ->published()
                ->latest('published_at')
                ->simplePaginate(10),
        ]);
    }

    public function post(string $portfolioSlug, string $slug)
    {
        $portfolio = $this->publishedPortfolio($portfolioSlug);

        return view('blog.show', $this->viewData($portfolio) + [
            'post' => $portfolio->posts()
                ->published()
                ->where('slug', $slug)
                ->firstOrFail(),
        ]);
    }

    public function resume(string $portfolioSlug)
    {
        $portfolio = $this->publishedPortfolio($portfolioSlug);

        return $this->resumes->download($portfolio);
    }

    private function publishedPortfolio(string $slug): Portfolio
    {
        return Portfolio::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();
    }

    private function viewData(Portfolio $portfolio): array
    {
        return [
            'publicPortfolio' => $portfolio,

            'portfolioHomeUrl' => route(
                'portfolio.home',
                $portfolio->slug
            ),

            'portfolioBlogUrl' => route(
                'portfolio.blog',
                $portfolio->slug
            ),

            'portfolioResumeUrl' => route(
                'portfolio.resume',
                $portfolio->slug
            ),

            'hasResume' => $this->resumes
                ->existingPath($portfolio) !== null,

            's' => [
                'site_name' => $portfolio->display_name,
                'headline' => $portfolio->headline,
                'availability' => $portfolio->availability,
                'location' => $portfolio->location,
                'email' => $portfolio->contact_email,
                'linkedin' => $portfolio->linkedin_url,
                'github' => $portfolio->github_url,
                'about' => $portfolio->about,
            ],
        ];
    }
}
