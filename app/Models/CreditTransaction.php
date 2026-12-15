<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditTransaction extends Model
{
    public const TOPUP   = 'topup';   // clinic paid in advance (admin adds credit)
    public const MESSAGE = 'message'; // one WhatsApp message
    public const VOICE   = 'voice';   // one voice appointment (Groq cost)
    public const CHARGE  = 'charge';  // manual charge by admin (e.g. monthly fee)
    public const REFUND  = 'refund';  // something failed, charge given back

    protected $fillable = ['clinic_id', 'type', 'amount', 'balance_after', 'appointment_id', 'note'];

    protected $casts = [
        'amount'        => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class)->withTrashed();
    }

    public function label(): string
    {
        return match ($this->type) {
            self::TOPUP   => 'Top-up',
            self::MESSAGE => 'WhatsApp message',
            self::VOICE   => 'Voice appointment',
            self::CHARGE  => 'Charge',
            self::REFUND  => 'Refund',
            default       => ucfirst($this->type),
        };
    }
}
