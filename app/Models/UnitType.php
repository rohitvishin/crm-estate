<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitType extends Model
{
    protected $fillable = [
        'organization_id', 'project_id', 'name', 'code', 'property_type', 'configuration',
        'bedrooms', 'bathrooms', 'default_carpet_area', 'default_built_up_area',
        'default_saleable_area', 'default_base_price', 'status', 'description',
    ];

    protected function casts(): array
    {
        return [
            'default_carpet_area' => 'decimal:2',
            'default_built_up_area' => 'decimal:2',
            'default_saleable_area' => 'decimal:2',
            'default_base_price' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }
}
