<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadSource extends Model
{
    protected $fillable = ['organization_id', 'name', 'status'];

    public function walkIns(): HasMany
    {
        return $this->hasMany(WalkIn::class, 'lead_source_id');
    }
}
