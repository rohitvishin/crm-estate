<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingApplicant extends Model
{
    protected $fillable = [
        'organization_id',
        'booking_id',
        'customer_id',
        'applicant_type',
        'ownership_percentage',
    ];

    protected function casts(): array
    {
        return ['ownership_percentage' => 'decimal:4'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
