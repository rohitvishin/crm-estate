<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'tower_id', 'floor_id', 'unit_type_id', 'unit_number', 'carpet_area', 'built_up_area', 'saleable_area', 'base_price', 'status', 'description'];

    protected function casts(): array
    {
        return ['carpet_area' => 'decimal:2', 'built_up_area' => 'decimal:2', 'saleable_area' => 'decimal:2', 'base_price' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tower(): BelongsTo
    {
        return $this->belongsTo(Tower::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function unitType(): BelongsTo
    {
        return $this->belongsTo(UnitType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
