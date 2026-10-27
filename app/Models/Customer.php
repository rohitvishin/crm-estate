<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'organization_id', 'first_name', 'last_name', 'email', 'phone', 'alternate_phone', 'date_of_birth', 'pan_number',
        'address', 'city', 'state', 'pincode', 'send_demand_email', 'send_demand_mobile', 'office_mobile', 'resident_mobile',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'send_demand_email' => 'boolean', 'send_demand_mobile' => 'boolean'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CustomerDocument::class);
    }

    public function bookingApplicants(): HasMany
    {
        return $this->hasMany(BookingApplicant::class);
    }
}