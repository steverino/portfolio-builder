<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Portfolio extends Model
{
    protected $fillable = [
        'slug',
        'display_name',
        'headline',
        'about',
        'location',
        'availability',
        'contact_email',
        'linkedin_url',
        'github_url',
        'template',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
