<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Clinic extends Model
{
    // Removed clinics are hidden, not erased: ledger and appointments stay safe and it can be restored.
    use SoftDeletes;

    public const TRIAL     = 'trial';
    public const ACTIVE    = 'active';
    public const SUSPENDED = 'suspended';

    protected $fillable = [
        'name', 'phone', 'address', 'doctors', 'arrive_before_minutes', 'instructions', 'maps_link',
        'whatsapp_enabled', 'whatsapp_blocked', 'credit_balance', 'rate_per_message', 'voice_rate', 'low_balance_threshold',
        'status', 'plan_name', 'valid_until', 'suspended_reason',
    ];

    protected $casts = [
        'whatsapp_enabled'      => 'boolean',
        'whatsapp_blocked'      => 'boolean',
        'credit_balance'        => 'decimal:2',
        'rate_per_message'      => 'decimal:2',
        'voice_rate'            => 'decimal:2',
        'low_balance_threshold' => 'decimal:2',
        'arrive_before_minutes' => 'integer',
        'valid_until'           => 'date',
    ];

    /** Rules for the clinic profile (signup, clinic settings and admin edit all use these). */
    public static function profileRules(): array
    {
        return [
            'name'                  => ['required', 'string', 'max:255'],
            'phone'                 => ['nullable', 'string', 'max:20'],
            'address'               => ['required', 'string', 'max:500'],
            'doctors'               => ['nullable', 'string', 'max:1000'],
            'arrive_before_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'instructions'          => ['nullable', 'string', 'max:500'],
            'maps_link'             => ['nullable', 'url', 'max:500'],
        ];
    }

    /**
     * The doctors of this clinic or hospital (optional). One name per line in the clinic information.
     *
     * @return array<int, string>
     */
    public function doctorList(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $this->doctors))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /* ---------------- account state (admin controls this) ---------------- */

    public function isSuspended(): bool
    {
        return $this->status === self::SUSPENDED;
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->copy()->endOfDay()->isPast();
    }

    /** Why this clinic cannot use the service right now (null = all fine). */
    public function accountProblem(): ?string
    {
        if ($this->trashed()) {
            return 'This clinic was removed.';
        }
        if ($this->isSuspended()) {
            return 'Account suspended' . ($this->suspended_reason ? ': ' . $this->suspended_reason : '.');
        }
        if ($this->isExpired()) {
            return 'Subscription expired on ' . $this->valid_until->format('d M Y') . '. Please contact support to renew.';
        }

        return null;
    }

    public function statusLabel(): string
    {
        if ($this->isSuspended()) {
            return 'Suspended';
        }
        if ($this->isExpired()) {
            return 'Expired';
        }

        return $this->status === self::TRIAL ? 'Trial' : 'Active';
    }

    /* ---------------- WhatsApp rules ----------------
     *
     * 1. The free trial never includes WhatsApp.
     * 2. After the clinic pays (status "active") WhatsApp becomes AVAILABLE, unless the admin blocked it.
     * 3. The clinic then CHOOSES whether it wants WhatsApp (whatsapp_enabled).
     * A clinic that does not use WhatsApp just creates and saves appointments: no WhatsApp buttons, no errors.
     */

    public function isTrial(): bool
    {
        return $this->status === self::TRIAL;
    }

    /** Paid plan (and nothing wrong with the account)? */
    public function isPaid(): bool
    {
        return $this->status === self::ACTIVE && $this->accountProblem() === null;
    }

    /** May this clinic use WhatsApp at all? (paid plan and not blocked by the admin) */
    public function whatsappAvailable(): bool
    {
        return $this->isPaid() && ! $this->whatsapp_blocked;
    }

    /** Is WhatsApp really in use for this clinic right now? */
    public function usesWhatsApp(): bool
    {
        return $this->whatsappAvailable() && $this->whatsapp_enabled;
    }

    /** One line that explains the WhatsApp state (for the settings page and the admin page). */
    public function whatsappNote(): string
    {
        if ($this->accountProblem() !== null) {
            return 'Not available: ' . $this->accountProblem();
        }
        if ($this->isTrial()) {
            return 'WhatsApp is not part of the free trial. It becomes available on a paid plan.';
        }
        if ($this->whatsapp_blocked) {
            return 'WhatsApp is switched off by support.';
        }

        return $this->whatsapp_enabled ? 'WhatsApp messages are ON.' : 'WhatsApp messages are OFF (you chose not to use them).';
    }

    /**
     * Start (or extend) a paid plan. Used after a real or demo payment.
     * The first payment also switches WhatsApp on (the clinic can switch it off in Clinic info).
     */
    public function activatePlan(string $planName, int $days): void
    {
        $from = ($this->status === self::ACTIVE && $this->valid_until && $this->valid_until->isFuture())
            ? $this->valid_until->copy()
            : now();

        $this->forceFill([
            'status'           => self::ACTIVE,
            'plan_name'        => $planName,
            'valid_until'      => $from->addDays($days)->toDateString(),
            'suspended_reason' => null,
        ]);

        if ($this->getOriginal('status') === self::TRIAL && ! $this->whatsapp_blocked) {
            $this->whatsapp_enabled = true;
        }

        $this->save();
    }

    /* ---------------- credit ---------------- */

    public function hasCreditForMessage(): bool
    {
        return (float) $this->rate_per_message > 0
            && (float) $this->credit_balance >= (float) $this->rate_per_message;
    }

    public function hasCreditForVoice(): bool
    {
        return (float) $this->voice_rate <= 0 || (float) $this->credit_balance >= (float) $this->voice_rate;
    }

    public function isLowOnCredit(): bool
    {
        return (float) $this->credit_balance <= (float) $this->low_balance_threshold;
    }

    public function messagesLeft(): int
    {
        $rate = (float) $this->rate_per_message;

        return ($rate > 0 && (float) $this->credit_balance > 0) ? (int) floor((float) $this->credit_balance / $rate) : 0;
    }

    /** Admin received an advance: add credit. */
    public function addCredit(float $amount, ?string $note = null): CreditTransaction
    {
        return $this->move($amount, CreditTransaction::TOPUP, $note);
    }

    /** Admin charges a manual fee (e.g. monthly fee). May take the balance below zero: the clinic then owes money. */
    public function adminCharge(float $amount, ?string $note = null): CreditTransaction
    {
        return $this->move(-abs($amount), CreditTransaction::CHARGE, $note);
    }

    /**
     * Takes money from the balance for something that is about to happen (a message, a voice appointment).
     * Returns the ledger row, or null when there is not enough credit.
     */
    public function charge(float $amount, string $type, ?string $note = null, ?int $appointmentId = null): ?CreditTransaction
    {
        return DB::transaction(function () use ($amount, $type, $note, $appointmentId) {
            $clinic = static::withTrashed()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($amount <= 0 || (float) $clinic->credit_balance < $amount) {
                $this->credit_balance = $clinic->credit_balance;

                return null;
            }

            $balance = round((float) $clinic->credit_balance - $amount, 2);
            $clinic->update(['credit_balance' => $balance]);
            $this->credit_balance = $balance;

            return $clinic->transactions()->create([
                'type'           => $type,
                'amount'         => -round($amount, 2),
                'balance_after'  => $balance,
                'appointment_id' => $appointmentId,
                'note'           => $note,
            ]);
        });
    }

    public function chargeForMessage(?Appointment $appointment = null): ?CreditTransaction
    {
        return $this->charge(
            (float) $this->rate_per_message,
            CreditTransaction::MESSAGE,
            $appointment ? 'WhatsApp message: ' . $appointment->customer_name : 'WhatsApp message',
            $appointment?->id
        );
    }

    /** The thing did not happen (message failed, voice parsing failed), so give the charge back. */
    public function refundCharge(CreditTransaction $charge, ?string $reason = null): CreditTransaction
    {
        return $this->move(abs((float) $charge->amount), CreditTransaction::REFUND,
            'Refund, not completed' . ($reason ? ': ' . Str::limit($reason, 120) : ''), $charge->appointment_id);
    }

    /** One place that changes the balance and writes the ledger row (locked, so two requests cannot clash). */
    private function move(float $amount, string $type, ?string $note, ?int $appointmentId = null): CreditTransaction
    {
        return DB::transaction(function () use ($amount, $type, $note, $appointmentId) {
            $clinic = static::withTrashed()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            $balance = round((float) $clinic->credit_balance + $amount, 2);
            $clinic->update(['credit_balance' => $balance]);
            $this->credit_balance = $balance;

            return $clinic->transactions()->create([
                'type'           => $type,
                'amount'         => round($amount, 2),
                'balance_after'  => $balance,
                'appointment_id' => $appointmentId,
                'note'           => $note,
            ]);
        });
    }
}
