<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public const FIELDS = [
        'site_name' => ['label' => 'Your name', 'rules' => 'required|max:100'],
        'headline' => ['label' => 'Headline (one sentence under your name)', 'rules' => 'nullable|max:250', 'type' => 'textarea', 'rows' => 3],
        'availability' => ['label' => 'Availability line (e.g. Open to new opportunities)', 'rules' => 'nullable|max:200'],
        'location' => ['label' => 'Location', 'rules' => 'nullable|max:100'],
        'email' => ['label' => 'Public contact email', 'rules' => 'nullable|email|max:150'],
        'linkedin' => ['label' => 'LinkedIn URL', 'rules' => 'nullable|url|max:255'],
        'github' => ['label' => 'GitHub URL', 'rules' => 'nullable|url|max:255'],
        'about' => ['label' => 'About you (Markdown)', 'rules' => 'nullable|max:20000', 'type' => 'textarea', 'rows' => 14],
    ];

    public function edit()
    {
        return view('admin.settings', [
            'fields' => self::FIELDS,
            'values' => Setting::pluck('value', 'name'),
            'hasResume' => is_file(public_path('uploads/resume.pdf')),
        ]);
    }

    public function update(Request $request)
    {
        $rules = collect(self::FIELDS)->map(fn ($f) => $f['rules'])->all();
        $rules['resume'] = 'nullable|file|mimes:pdf|max:8192';
        $data = $request->validate($rules);

        foreach (array_keys(self::FIELDS) as $name) {
            Setting::updateOrCreate(['name' => $name], ['value' => $data[$name] ?? null]);
        }

        if ($request->hasFile('resume')) {
            $request->file('resume')->move(public_path('uploads'), 'resume.pdf');
        }

        return redirect()->route('admin.settings')->with('ok', 'Saved.');
    }
}
