<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortfolioOwner
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $portfolio = $request->user()?->portfolio;

        abort_unless(
            $portfolio,
            403,
            'You do not own a portfolio.'
        );
        Gate::authorize('manage', $portfolio);
        $request->attributes->set('portfolio', $portfolio);

        return $next($request);
    }
}
