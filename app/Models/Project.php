<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Project extends Model
{
    protected $fillable = [
        'organization_id', 'name', 'code', 'project_type', 'description', 'address', 'address_line_1',
        'address_line_2', 'city', 'state', 'pincode', 'country', 'latitude', 'longitude', 'rera_number',
        'rera_registration_date', 'rera_valid_until', 'status', 'launch_date', 'construction_start_date', 'completion_date',
        'expected_completion_date', 'actual_completion_date', 'possession_start_date', 'contact_name',
        'contact_email', 'contact_phone', 'cover_image_path', 'notes', 'default_payment_scheme_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'launch_date' => 'date',
            'completion_date' => 'date',
            'rera_registration_date' => 'date',
            'rera_valid_until' => 'date',
            'construction_start_date' => 'date',
            'expected_completion_date' => 'date',
            'actual_completion_date' => 'date',
            'possession_start_date' => 'date',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function towers(): HasMany
    {
        return $this->hasMany(Tower::class);
    }

    public function floors(): HasManyThrough
    {
        return $this->hasManyThrough(Floor::class, Tower::class);
    }

    public function unitTypes(): HasMany
    {
        return $this->hasMany(UnitType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectDocument::class);
    }

    public function paymentSchemes(): HasMany
    {
        return $this->hasMany(PaymentScheme::class);
    }

    public function defaultPaymentScheme(): BelongsTo
    {
        return $this->belongsTo(PaymentScheme::class, 'default_payment_scheme_id');
    }
}
