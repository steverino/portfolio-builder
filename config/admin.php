<?php

use App\Models\{Credential, Experience, Post, Project, Skill};

// Each entry drives the generic admin screens (list, create, edit, delete).
// Add a field here and it shows up in the admin form automatically
// (after adding the matching database column).
return [
    'resources' => [
        'experiences' => [
            'label' => 'Experience',
            'model' => Experience::class,
            'order' => 'sort_order',
            'list' => ['title', 'company', 'start_label'],
            'fields' => [
                'title' => ['label' => 'Job title', 'rules' => 'required|max:150'],
                'company' => ['label' => 'Company', 'rules' => 'required|max:150'],
                'location' => ['label' => 'Location', 'rules' => 'nullable|max:150'],
                'start_label' => ['label' => 'Start (e.g. April 2024)', 'rules' => 'required|max:50'],
                'end_label' => ['label' => 'End (leave blank for Present)', 'rules' => 'nullable|max:50'],
                'highlights' => ['label' => 'Highlights (one per line)', 'type' => 'textarea', 'rules' => 'nullable|max:5000'],
                'is_visible' => ['label' => 'Show on site', 'type' => 'checkbox', 'rules' => 'nullable|boolean', 'default' => true],
                'sort_order' => ['label' => 'Order (lowest first)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'default' => 0],
            ],
        ],
        'projects' => [
            'label' => 'Projects',
            'model' => Project::class,
            'order' => 'sort_order',
            'list' => ['title', 'tags'],
            'fields' => [
                'title' => ['label' => 'Title', 'rules' => 'required|max:150'],
                'summary' => ['label' => 'Summary (1-2 sentences)', 'type' => 'textarea', 'rules' => 'required|max:1000'],
                'details' => ['label' => 'Details (Markdown, optional)', 'type' => 'textarea', 'rules' => 'nullable|max:20000'],
                'url' => ['label' => 'Link (optional)', 'type' => 'url', 'rules' => 'nullable|url|max:255'],
                'tags' => ['label' => 'Tags (comma separated)', 'rules' => 'nullable|max:255'],
                'is_published' => ['label' => 'Show on site', 'type' => 'checkbox', 'rules' => 'nullable|boolean', 'default' => true],
                'sort_order' => ['label' => 'Order (lowest first)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'default' => 0],
            ],
        ],
        'skills' => [
            'label' => 'Skills',
            'model' => Skill::class,
            'order' => 'sort_order',
            'list' => ['category', 'name'],
            'fields' => [
                'category' => ['label' => 'Category', 'rules' => 'required|max:100'],
                'name' => ['label' => 'Skill', 'rules' => 'required|max:100'],
                'sort_order' => ['label' => 'Order (lowest first)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'default' => 0],
            ],
        ],
        'credentials' => [
            'label' => 'Certifications & education',
            'model' => Credential::class,
            'order' => 'sort_order',
            'list' => ['title', 'issuer', 'date_label'],
            'fields' => [
                'title' => ['label' => 'Title', 'rules' => 'required|max:200'],
                'issuer' => ['label' => 'Issued by', 'rules' => 'nullable|max:200'],
                'date_label' => ['label' => 'Date (e.g. June 2025)', 'rules' => 'nullable|max:100'],
                'url' => ['label' => 'Verification link (optional)', 'type' => 'url', 'rules' => 'nullable|url|max:255'],
                'sort_order' => ['label' => 'Order (lowest first)', 'type' => 'number', 'rules' => 'nullable|integer|min:0', 'default' => 0],
            ],
        ],
        'posts' => [
            'label' => 'Blog posts',
            'model' => Post::class,
            'order' => 'created_at:desc',
            'list' => ['title', 'is_published'],
            'fields' => [
                'title' => ['label' => 'Title', 'rules' => 'required|max:200'],
                'slug' => ['label' => 'URL slug (blank = automatic)', 'rules' => 'nullable|alpha_dash|max:160|unique:posts,slug,{id}'],
                'excerpt' => ['label' => 'Short summary', 'type' => 'textarea', 'rules' => 'nullable|max:500'],
                'body' => ['label' => 'Post (Markdown)', 'type' => 'textarea', 'rules' => 'required', 'rows' => 18],
                'is_published' => ['label' => 'Published', 'type' => 'checkbox', 'rules' => 'nullable|boolean'],
            ],
        ],
    ],
];
