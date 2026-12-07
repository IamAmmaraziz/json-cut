<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenderReport extends Model
{
    protected $fillable = [
        'project_id',
        'project_version_id',
        'profile',
        'status',
        'output_path',
        'report',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'report' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProjectVersion::class, 'project_version_id');
    }
}
