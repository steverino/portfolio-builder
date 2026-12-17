<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicationController extends Controller
{
    public function publish(Request $request): RedirectResponse
    {
        return $this->changeStatus($request, 'published');
    }

    public function unpublish(Request $request): RedirectResponse
    {
        return $this->changeStatus($request, 'draft');
    }

    private function changeStatus(Request $request, string $status): RedirectResponse
    {
        $portfolio = $request->attributes->get('portfolio');

        abort_unless($portfolio instanceof Portfolio, 403);

        $portfolio->status = $status;
        $portfolio->saveOrFail();

        return redirect()->route('admin.dashboard')->with(
            'ok',
            $status === 'published'
                ? 'Your portfolio is published.'
                : 'Your portfolio is unpublished. Your content has been retained.'
        );
    }
}
