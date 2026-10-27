<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['organization_id', 'name', 'code', 'project_type', 'description', 'address', 'city', 'state', 'pincode', 'status', 'launch_date', 'completion_date'];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function paymentSchemes(): HasMany
    {
        return $this->hasMany(PaymentScheme::class);
    }
}