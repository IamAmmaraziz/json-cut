<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'title',
        'script',
        'audio_path',
        'audio_duration_s',
        'timing_mode',
        'style_preset',
        'status',
        'status_error',
    ];

    protected function casts(): array
    {
        return [
            'audio_duration_s' => 'float',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ProjectVersion::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(GenerationLog::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(RenderReport::class);
    }

    public function latestVersion(): ?ProjectVersion
    {
        return $this->versions()->orderByDesc('number')->first();
    }
}
