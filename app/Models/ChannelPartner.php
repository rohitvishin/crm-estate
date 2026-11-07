<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChannelPartner extends Model
{
    protected $fillable = ['organization_id', 'agent_name', 'firm_name', 'contact_number', 'email', 'address', 'broker_rera_number'];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function walkIns(): HasMany
    {
        return $this->hasMany(WalkIn::class);
    }
}
