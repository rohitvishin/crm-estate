<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentSchemeMilestone extends Model
{
    protected $fillable = ['organization_id', 'payment_scheme_id', 'name', 'sequence_number', 'calculation_type', 'percentage', 'fixed_amount', 'due_days', 'construction_milestone_id', 'tax_rate'];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:4',
            'fixed_amount' => 'decimal:2',
            'tax_rate' => 'decimal:4',
        ];
    }

    public function paymentScheme(): BelongsTo
    {
        return $this->belongsTo(PaymentScheme::class);
    }

    public function bookingPaymentSchedules(): HasMany
    {
        return $this->hasMany(BookingPaymentSchedule::class);
    }
}
