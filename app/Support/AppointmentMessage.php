<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\Carbon;

/**
 * The WhatsApp message for one appointment, built from a fixed structure:
 * patient + clinic profile (name, doctor, address, instructions, arrive-before) + appointment (date, time, reason).
 *
 * - text()           normal message (works inside the 24 hour chat window)
 * - templateParams() the same data as numbered variables for a Meta approved template
 */
class AppointmentMessage
{
    public function __construct(private Appointment $appointment)
    {
    }

    public static function for(Appointment $appointment): self
    {
        return new self($appointment);
    }

    private function time(): Carbon
    {
        return Carbon::createFromFormat('H:i', $this->appointment->appointment_time);
    }

    private function dateText(): string
    {
        return $this->appointment->appointment_date->format('D, d M Y');
    }

    /** "9:45 AM", calculated by code (appointment time minus the clinic's arrive-before minutes), never by AI. */
    public function arriveBy(): ?string
    {
        $minutes = (int) ($this->appointment->clinic?->arrive_before_minutes ?? 0);

        return $minutes > 0 ? $this->time()->copy()->subMinutes($minutes)->format('h:i A') : null;
    }

    public function text(): string
    {
        $a      = $this->appointment;
        $clinic = $a->clinic;
        $lines  = [];

        $lines[] = "Assalam o Alaikum {$a->customer_name},";
        $lines[] = '';
        $lines[] = 'Your appointment at ' . ($clinic?->name ?? 'our clinic') . ' is confirmed.';
        $lines[] = '';

        if ($a->doctorName()) {
            $lines[] = 'Doctor: ' . $a->doctorName();
        }
        $lines[] = 'Date: ' . $this->dateText();
        $lines[] = 'Time: ' . $this->time()->format('h:i A');

        if ($this->arriveBy()) {
            $lines[] = 'Please arrive by: ' . $this->arriveBy() . ' (' . $clinic->arrive_before_minutes . ' minutes before)';
        }
        if (! empty($a->details)) {
            $lines[] = 'Reason: ' . trim(preg_replace('/\s+/u', ' ', $a->details));
        }

        if ($clinic?->instructions) {
            $lines[] = '';
            $lines[] = 'Note: ' . trim(preg_replace('/\s+/u', ' ', $clinic->instructions));
        }
        if ($clinic?->address) {
            $lines[] = 'Address: ' . trim(preg_replace('/\s+/u', ' ', $clinic->address));
        }
        if ($clinic?->maps_link) {
            $lines[] = 'Map: ' . $clinic->maps_link;
        }

        $lines[] = '';
        $lines[] = 'View your appointment: ' . $a->publicUrl();

        return implode("\n", $lines);
    }

    /**
     * Variables for the Meta template (see WHATSAPP_SETUP.md for the template text):
     * {{1}} patient  {{2}} clinic  {{3}} doctor  {{4}} date and time  {{5}} arrive by
     * {{6}} instructions  {{7}} address  {{8}} link
     *
     * @return array<int, string>
     */
    public function templateParams(): array
    {
        $a      = $this->appointment;
        $clinic = $a->clinic;

        return array_map([self::class, 'clean'], [
            $a->customer_name,
            $clinic?->name,
            $a->doctorName(),
            $this->dateText() . ' at ' . $this->time()->format('h:i A'),
            $this->arriveBy() ?? $this->time()->format('h:i A'),
            $clinic?->instructions,
            $clinic?->address,
            $a->publicUrl(),
        ]);
    }

    /** Meta rejects template variables that are empty, or contain new lines, tabs or many spaces. */
    public static function clean(?string $value): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        $value = mb_substr($value, 0, 500);

        return $value !== '' ? $value : '-';
    }
}
