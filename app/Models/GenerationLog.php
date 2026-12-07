<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GenerationLog extends Model
{
    protected $fillable = [
        'project_id',
        'project_version_id',
        'chunk_index',
        'scene_id',
        'kind',
        'model',
        'story_state',
        'request',
        'response',
        'input_tokens',
        'output_tokens',
        'estimated_usd',
    ];

    protected function casts(): array
    {
        return [
            'story_state' => 'array',
            'estimated_usd' => 'float',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
