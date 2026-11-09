<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPaymentSchedule extends Model
{
    protected $fillable = [
        'organization_id',
        'booking_id',
        'payment_scheme_milestone_id',
        'installment_number',
        'description',
        'calculation_type',
        'percentage',
        'principal_amount',
        'tax_amount',
        'total_amount',
        'due_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:4',
            'principal_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
