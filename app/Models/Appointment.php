<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    protected $fillable = [
        'clinic_id',
        'doctor_name',
        'customer_name',
        'phone',
        'appointment_date',
        'appointment_time',
        'details',
        'public_token',
        'whatsapp_status',
        'whatsapp_error',
        'whatsapp_sent_at',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'whatsapp_sent_at' => 'datetime',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class)->withTrashed();
    }

    /**
     * The doctor for this appointment: the one that was chosen, or the clinic's only doctor.
     * A clinic with several doctors and no choice made: no doctor line at all (never a wrong name).
     */
    public function doctorName(): ?string
    {
        if (filled($this->doctor_name)) {
            return $this->doctor_name;
        }

        $list = $this->clinic?->doctorList() ?? [];

        return count($list) === 1 ? $list[0] : null;
    }

    // The link that goes inside the WhatsApp message
    public function publicUrl(): string
    {
        $base = rtrim((string) (config('whatsapp.public_url') ?: config('app.url')), '/');

        return $base . '/a/' . $this->public_token;
    }
}
