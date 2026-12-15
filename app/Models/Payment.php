<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const PENDING = 'pending';
    public const PAID    = 'paid';
    public const FAILED  = 'failed';

    protected $fillable = [
        'clinic_id', 'provider', 'provider_ref', 'kind', 'plan_key', 'amount', 'currency',
        'credit', 'days', 'status', 'paid_at',
    ];

    protected $casts = [
        'amount'  => 'decimal:2',
        'credit'  => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class)->withTrashed();
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }
}
