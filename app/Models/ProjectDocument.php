<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDocument extends Model
{
    protected $fillable = [
        'organization_id', 'project_id', 'document_type', 'document_name', 'file_path',
        'mime_type', 'file_size', 'is_sensitive', 'uploaded_by', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'is_sensitive' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
