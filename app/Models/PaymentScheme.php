<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentScheme extends Model
{
    protected $fillable = ['organization_id', 'project_id', 'name', 'description', 'scheme_type', 'is_active', 'created_by'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function milestones(): HasMany { return $this->hasMany(PaymentSchemeMilestone::class); }
}