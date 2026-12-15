<?php

namespace App\Services;

use App\Support\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Turns what the person said ("Ahmed, kal subah dus baje, dental checkup, 0300 1234567")
 * into a fixed structure, using Groq. Whatever the AI returns is checked and cleaned by this code,
 * so a wrong or missing value never goes anywhere without the person seeing it in the preview.
 */
class VoiceParser
{
    /**
     * @return array{ok: bool, error: ?string, fields: array<string, string>, missing: array<int, string>, warnings: array<int, string>}
     */
    public function parse(string $text, array $doctors = []): array
    {
        $key = config('groq.api_key');

        if (! $key) {
            return $this->fail('GROQ_API_KEY is missing in the .env file.');
        }

        $now = Carbon::now(config('saas.timezone'));

        $messages = [
            ['role' => 'system', 'content' => $this->systemPrompt($now, $doctors)],
            ['role' => 'user', 'content' => $text],
        ];

        $payload = [
            'model'            => config('groq.chat_model'),
            'temperature'      => 0,
            'reasoning_effort' => 'low',
            'response_format'  => ['type' => 'json_object'],
            'messages'         => $messages,
        ];

        try {
            $res = Http::withToken($key)->timeout(60)->post(config('groq.base_url') . '/chat/completions', $payload);

            // some models do not know these two options: try once more without them
            if ($res->status() === 400) {
                unset($payload['reasoning_effort'], $payload['response_format']);
                $res = Http::withToken($key)->timeout(60)->post(config('groq.base_url') . '/chat/completions', $payload);
            }
        } catch (ConnectionException $e) {
            return $this->fail('Could not reach Groq. Check your internet connection.');
        }

        if ($res->failed()) {
            return $this->fail('Could not understand the voice text: ' . ($res->json('error.message') ?? 'Groq error ' . $res->status()));
        }

        $data = $this->extractJson((string) $res->json('choices.0.message.content'));

        if ($data === null) {
            return $this->fail('Could not understand the voice text. Please try again or fill the details by typing.');
        }

        return $this->normalize($data, $now, $doctors);
    }

    private function systemPrompt(Carbon $now, array $doctors = []): string
    {
        $doctorRule = $doctors
            ? ' "doctor" is the doctor the patient wants, ONLY if the speaker names one: copy exactly one name from this list: ' . json_encode($doctors, JSON_UNESCAPED_UNICODE) . ', otherwise null.'
            : '';

        return 'You read a short spoken sentence (English, Urdu or Roman Urdu) that books a clinic appointment, '
            . 'and you return ONLY one JSON object with exactly these keys: '
            . 'patient_name, phone, date, time, reason' . ($doctors ? ', doctor' : '') . '. '
            . 'Rules: '
            . 'Today is ' . $now->format('l, Y-m-d') . ' (Pakistan time). '
            . '"date" is YYYY-MM-DD: work out words like aaj/today, kal/tomorrow, parson/day after tomorrow, weekday names (the next coming one). '
            . '"time" is 24 hour HH:MM: subah/morning is AM, dopahar/afternoon, shaam/evening and raat/night are PM; '
            . '"10 baje" with no part of day means 10:00. '
            . '"phone" is the digits exactly as spoken (turn spoken digit words into digits, keep the leading zero). '
            . '"patient_name" is the name of the patient only, no titles like "mr". '
            . '"reason" is a short phrase for why the patient is coming, or null. '
            . $doctorRule . ' '
            . 'Use null for anything that was not said. Never invent or guess a value. Output JSON only, no extra text.';
    }

    /** The model should return pure JSON, but sometimes wraps it in text or code fences. */
    private function extractJson(string $content): ?array
    {
        $content = trim($content);

        if (preg_match('/\{.*\}/s', $content, $m)) {
            $decoded = json_decode($m[0], true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function normalize(array $data, Carbon $now, array $doctors = []): array
    {
        $warnings = [];
        $missing  = [];

        $name = trim((string) ($data['patient_name'] ?? ''));
        if ($name === '') {
            $missing[] = 'customer_name';
        }

        $phone = PhoneNumber::normalize((string) ($data['phone'] ?? ''));
        if ($phone === '') {
            $missing[] = 'phone';
        } elseif (! PhoneNumber::isValid($phone)) {
            $missing[] = 'phone';
            $warnings[] = 'The phone number does not look complete (' . $phone . '). Please check it.';
        }

        $date = '';
        $raw  = trim((string) ($data['date'] ?? ''));
        if ($raw !== '') {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $raw, config('saas.timezone'));
                $date   = $parsed->format('Y-m-d');

                if ($parsed->endOfDay()->lt($now)) {
                    $warnings[] = 'The date (' . $parsed->format('d M Y') . ') is in the past. Please check it.';
                }
            } catch (\Throwable $e) {
                $date = '';
            }
        }
        if ($date === '') {
            $missing[] = 'appointment_date';
        }

        $time = '';
        $raw  = trim((string) ($data['time'] ?? ''));
        if (preg_match('/^(\d{1,2}):(\d{2})/', $raw, $m) && (int) $m[1] <= 23 && (int) $m[2] <= 59) {
            $time = sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }
        if ($time === '') {
            $missing[] = 'appointment_time';
        }

        $reason = trim((string) ($data['reason'] ?? ''));

        return [
            'ok'       => true,
            'error'    => null,
            'fields'   => [
                'customer_name'    => $name,
                'phone'            => $phone !== '' ? '+' . $phone : '',
                'appointment_date' => $date,
                'appointment_time' => $time,
                'details'          => $reason,
                'doctor_name'      => $this->matchDoctor((string) ($data['doctor'] ?? ''), $doctors),
            ],
            'missing'  => $missing,
            'warnings' => $warnings,
        ];
    }

    /** The AI should copy a name from the list. If it is spelled a little differently, find the closest one. Never invent a doctor. */
    private function matchDoctor(string $said, array $doctors): string
    {
        $said = trim(mb_strtolower($said));

        if ($said === '' || ! $doctors) {
            return '';
        }

        $strip = fn (string $s) => trim((string) preg_replace('/\b(dr|doctor)\b\.?/u', '', mb_strtolower($s)));

        foreach ($doctors as $doctor) {
            if (mb_strtolower($doctor) === $said) {
                return $doctor;
            }
        }

        $wanted = $strip($said);

        if ($wanted !== '') {
            foreach ($doctors as $doctor) {
                $name = $strip($doctor);

                if ($name !== '' && (str_contains($name, $wanted) || str_contains($wanted, $name))) {
                    return $doctor;
                }
            }
        }

        return '';
    }

    private function fail(string $error): array
    {
        return ['ok' => false, 'error' => $error, 'fields' => [], 'missing' => [], 'warnings' => []];
    }
}
