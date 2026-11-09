<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'organization_id',
        'project_id',
        'unit_id',
        'customer_id',
        'payment_scheme_id',
        'channel_partner_id',
        'booking_number',
        'booking_date',
        'booking_status',
        'base_price',
        'discount_amount',
        'additional_charges',
        'tax_amount',
        'agreement_value',
        'token_amount',
        'assigned_to',
        'funding_source',
        'booking_purpose',
        'payment_terms',
        'is_registered',
        'is_jodi_booking',
        'jodi_unit_id',
        'tds_amount',
        'gst_amount',
        'other_charges_gst',
        'stamp_duty_percentage',
        'stamp_duty_amount',
        'display_agreement_value',
        'idempotency_key',
        'active_unit_id',
        'active_jodi_unit_id',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'is_registered' => 'boolean',
            'is_jodi_booking' => 'boolean',
            'base_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'agreement_value' => 'decimal:2',
            'tds_amount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'other_charges_gst' => 'decimal:2',
            'stamp_duty_amount' => 'decimal:2',
            'display_agreement_value' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function paymentScheme(): BelongsTo
    {
        return $this->belongsTo(PaymentScheme::class);
    }

    public function channelPartner(): BelongsTo
    {
        return $this->belongsTo(ChannelPartner::class);
    }

    public function applicants(): HasMany
    {
        return $this->hasMany(BookingApplicant::class);
    }

    public function paymentSchedules(): HasMany
    {
        return $this->hasMany(BookingPaymentSchedule::class);
    }
}
