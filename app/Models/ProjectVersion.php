<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectVersion extends Model
{
    protected $fillable = [
        'project_id',
        'number',
        'document',
        'story_state',
        'approved_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'document' => 'array',
            'story_state' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
