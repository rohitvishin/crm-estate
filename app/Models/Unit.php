<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'tower_id', 'floor_id', 'unit_type_id', 'unit_number', 'carpet_area', 'built_up_area', 'saleable_area', 'base_price', 'status', 'description'];

    protected function casts(): array
    {
        return ['carpet_area' => 'decimal:2', 'built_up_area' => 'decimal:2', 'saleable_area' => 'decimal:2', 'base_price' => 'decimal:2'];
    }
}