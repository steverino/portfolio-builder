<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experience extends Model
{
    protected $guarded = [];

    protected $casts = ['is_visible' => 'boolean'];

    public function getBulletsAttribute(): array
    {
        return preg_split('/\R/', trim((string) $this->highlights), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }
}
