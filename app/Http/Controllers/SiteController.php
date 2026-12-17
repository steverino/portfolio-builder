<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Support\DeploymentMode;

class SiteController extends Controller
{
    public function __construct(
        private DeploymentMode $deployment,
        private PortfolioSiteController $site
    ) {}

    public function home()
    {
        if (! $this->deployment->isStandalone()) {
            return view('landing');
        }

        return $this->site->home($this->standalone()->slug);
    }

    public function blog()
    {
        return $this->site->blog($this->standalone()->slug);
    }

    public function post(string $slug)
    {
        return $this->site->post($this->standalone()->slug, $slug);
    }

    public function resume()
    {
        return $this->site->resume($this->standalone()->slug);
    }

    private function standalone(): Portfolio
    {
        $portfolio = $this->deployment->standalonePortfolio();

        abort_unless($portfolio, 404);

        return $portfolio;
    }
}
