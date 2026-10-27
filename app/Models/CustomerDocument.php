<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerDocument extends Model
{
    protected $fillable = ['organization_id', 'customer_id', 'document_type', 'document_number', 'file_path', 'verification_status', 'uploaded_by'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}