<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentScheme extends Model
{
    protected $fillable = [
        'organization_id',
        'project_id',
        'name',
        'description',
        'scheme_type',
        'is_active',
        'is_default',
        'version',
        'is_current',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'is_current' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(PaymentSchemeMilestone::class)->orderBy('sequence_number');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
