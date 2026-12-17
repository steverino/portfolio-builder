<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Support\PortfolioResumeStorage;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public const FIELDS = [
        'site_name' => [
            'column' => 'display_name',
            'label' => 'Your name',
            'rules' => 'required|string|max:100',
        ],
        'headline' => [
            'column' => 'headline',
            'label' => 'Headline (one sentence under your name)',
            'rules' => 'nullable|string|max:250',
            'type' => 'textarea',
            'rows' => 3,
        ],
        'availability' => [
            'column' => 'availability',
            'label' => 'Availability line',
            'rules' => 'nullable|string|max:200',
        ],
        'location' => [
            'column' => 'location',
            'label' => 'Location',
            'rules' => 'nullable|string|max:100',
        ],
        'email' => [
            'column' => 'contact_email',
            'label' => 'Public contact email',
            'rules' => 'nullable|email|max:150',
        ],
        'linkedin' => [
            'column' => 'linkedin_url',
            'label' => 'LinkedIn URL',
            'rules' => 'nullable|url|max:255',
        ],
        'github' => [
            'column' => 'github_url',
            'label' => 'GitHub URL',
            'rules' => 'nullable|url|max:255',
        ],
        'about' => [
            'column' => 'about',
            'label' => 'About you (Markdown)',
            'rules' => 'nullable|string|max:20000',
            'type' => 'textarea',
            'rows' => 14,
        ],
    ];

    public function edit(
        Request $request,
        PortfolioResumeStorage $resumes
    ) {
        $portfolio = $this->portfolio($request);

        $values = collect(self::FIELDS)
            ->map(fn ($field) => $portfolio->{$field['column']});

        return view('admin.settings', [
            'fields' => self::FIELDS,
            'values' => $values,
            'hasResume' => $resumes->existingPath($portfolio) !== null,
        ]);
    }

    public function update(
        Request $request,
        PortfolioResumeStorage $resumes
    ) {
        $portfolio = $this->portfolio($request);

        $rules = collect(self::FIELDS)
            ->map(fn ($field) => $field['rules'])
            ->all();

        $rules['resume'] = 'nullable|file|mimes:pdf|max:8192';

        $data = $request->validate($rules);

        $attributes = [];

        foreach (self::FIELDS as $name => $field) {
            $attributes[$field['column']] = $data[$name] ?? null;
        }

        $portfolio->update($attributes);

        if ($request->hasFile('resume')) {
            $resumes->store(
                $portfolio,
                $request->file('resume')
            );
        }

        return redirect()
            ->route('admin.settings')
            ->with('ok', 'Saved.');
    }

    protected function portfolio(Request $request): Portfolio
    {
        $portfolio = $request->attributes->get('portfolio');

        abort_unless($portfolio instanceof Portfolio, 403);

        return $portfolio;
    }

    public function resume(
        Request $request,
        PortfolioResumeStorage $resumes
    ) {
        return $resumes->download(
            $this->portfolio($request)
        );
    }
}
