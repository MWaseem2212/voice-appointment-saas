<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * "+92 300-1234567", "0300 1234567" or Urdu digits => "923001234567"
     * (digits only, with country code, the way WhatsApp wants it)
     */
    public static function normalize(string $raw): string
    {
        // Urdu / Arabic-Indic digits to normal digits
        $raw = strtr($raw, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            return config('whatsapp.default_country_code') . substr($digits, 1);
        }

        return $digits;
    }

    public static function isValid(string $normalized): bool
    {
        return (bool) preg_match('/^\d{10,15}$/', $normalized);
    }
}
