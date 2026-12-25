<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WalkIn extends Model
{
    use SoftDeletes;

    protected $table = 'leads';

    protected $fillable = [
        'organization_id',
        'project_id',
        'tower_id',
        'unit_id',
        'customer_id',
        'lead_source_id',
        'assigned_to',
        'sourcing_manager_id',
        'name',
        'email',
        'phone',
        'normalized_phone',
        'alternate_phone',
        'budget_min',
        'budget_max',
        'preferred_configuration',
        'status',
        'converted_at',
        'serial_number',
        'submission_token',
        'is_walk_in',
        'visit_date',
        'enquired_at',
        'residential_contact',
        'office_contact',
        'residential_address',
        'pin_code',
        'office_address',
        'location_preferred',
        'interested_in',
        'reason_for_purchase',
        'channel_partner_id',
        'channel_partner_agent_name',
        'channel_partner_firm_name',
        'channel_partner_contact_number',
        'channel_partner_email',
        'channel_partner_address',
        'channel_partner_rera_number',
        'created_by',
        'updated_by',
        'converted_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
            'converted_at' => 'datetime',
        ];
    }

    public function getBudgetLabelAttribute(): string
    {
        foreach (config('walk_ins.budget_ranges', []) as $range) {
            if ($this->budget_min === $range['min'] && $this->budget_max === $range['max']) {
                return $range['label'];
            }
        }

        return '—';
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
    public function tower(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tower::class);
    }
    public function unit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Unit::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function discoverySource(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function sourcingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sourcing_manager_id');
    }
    public function channelPartner(): BelongsTo
    {
        return $this->belongsTo(ChannelPartner::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function converter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by');
    }
}
