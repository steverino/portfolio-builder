<?php

namespace App\Http\Controllers;

use App\Models\Credential;
use App\Models\Experience;
use App\Models\Post;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Skill;

class SiteController extends Controller
{
    public function home()
    {
        return view('home', [
            's' => Setting::pluck('value', 'name'),
            'experiences' => Experience::where('is_visible', true)->orderBy('sort_order')->get(),
            'projects' => Project::where('is_published', true)->orderBy('sort_order')->get(),
            'skills' => Skill::orderBy('sort_order')->get()->groupBy('category'),
            'credentials' => Credential::orderBy('sort_order')->get(),
            'posts' => Post::published()->latest('published_at')->take(3)->get(),
            'hasResume' => is_file(public_path('uploads/resume.pdf')),
        ]);
    }

    public function blog()
    {
        return view('blog.index', [
            's' => Setting::pluck('value', 'name'),
            'posts' => Post::published()->latest('published_at')->simplePaginate(10),
        ]);
    }

    public function post(string $slug)
    {
        return view('blog.show', [
            's' => Setting::pluck('value', 'name'),
            'post' => Post::published()->where('slug', $slug)->firstOrFail(),
        ]);
    }

    public function resume()
    {
        $path = public_path('uploads/resume.pdf');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'Resume.pdf');
    }
}
