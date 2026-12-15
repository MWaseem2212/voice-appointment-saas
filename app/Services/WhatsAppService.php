<?php

namespace App\Services;

use App\Models\Appointment;
use App\Support\AppointmentMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Sends the appointment message to the patient, charging the clinic's prepaid credit.
     *
     *  1. no clinic / account problem / WhatsApp switched off / not enough credit  => nothing sent, nothing charged
     *  2. the price of one message is taken from the clinic credit BEFORE sending
     *  3. sent => the charge stays, failed => the charge is refunded automatically
     *
     * @return array{ok: bool, error: ?string}
     */
    public function sendAppointment(Appointment $appointment): array
    {
        $clinic = $appointment->clinic;

        if (! $clinic) {
            return $this->stop($appointment, 'failed', 'This appointment has no clinic.');
        }

        if ($problem = $clinic->accountProblem()) {
            return $this->stop($appointment, 'skipped', $problem);
        }

        if (! $clinic->usesWhatsApp()) {
            return $this->stop($appointment, 'skipped', $clinic->whatsappNote());
        }

        $charge = $clinic->chargeForMessage($appointment);

        if (! $charge) {
            return $this->stop($appointment, 'blocked', sprintf(
                'Credit finished (balance Rs %s, one message costs Rs %s). Please ask support to top up your credit.',
                number_format((float) $clinic->credit_balance, 2),
                number_format((float) $clinic->rate_per_message, 2)
            ));
        }

        $primary = $this->post($this->buildPayload($appointment, $appointment->phone));

        if (! $primary['ok']) {
            $clinic->refundCharge($charge, $primary['error']);
        }

        $notes  = [];
        $notify = preg_replace('/\D+/', '', (string) config('whatsapp.notify_number')) ?? '';

        // optional owner copy: paid by the company, not charged to the clinic
        if ($primary['ok'] && $notify !== '' && $notify !== $appointment->phone) {
            $copy = $this->post($this->buildPayload($appointment, $notify));
            if (! $copy['ok']) {
                $notes[] = 'Copy to notify number failed: ' . $copy['error'];
            }
        }

        $appointment->update([
            'whatsapp_status'  => $primary['ok'] ? 'sent' : 'failed',
            'whatsapp_error'   => $primary['ok']
                ? (implode(' ', $notes) ?: null)
                : trim(($primary['error'] ?? '') . ' ' . implode(' ', $notes)),
            'whatsapp_sent_at' => $primary['ok'] ? now() : null,
        ]);

        return $primary;
    }

    /** Message was not sent: remember why on the appointment. */
    private function stop(Appointment $appointment, string $status, string $reason): array
    {
        $appointment->update([
            'whatsapp_status'  => $status,
            'whatsapp_error'   => $reason,
            'whatsapp_sent_at' => null,
        ]);

        return ['ok' => false, 'error' => $reason];
    }

    /**
     * Low level call to the Meta Cloud API.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function post(array $payload): array
    {
        $token = config('whatsapp.token');
        $id    = config('whatsapp.phone_number_id');

        if (! $token || ! $id) {
            return [
                'ok'    => false,
                'error' => 'WHATSAPP_TOKEN or WHATSAPP_PHONE_NUMBER_ID is missing in .env (after editing .env run: php artisan config:clear).',
            ];
        }

        $url = 'https://graph.facebook.com/' . config('whatsapp.graph_version') . '/' . $id . '/messages';

        try {
            $res = Http::withToken($token)->acceptJson()->timeout(30)->post($url, $payload);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'error' => 'Could not reach WhatsApp (graph.facebook.com). Check your internet connection.'];
        }

        if ($res->successful()) {
            return ['ok' => true, 'error' => null];
        }

        $code = (int) $res->json('error.code');
        $msg  = (string) $res->json('error.message');

        Log::warning('WhatsApp send failed', ['status' => $res->status(), 'body' => $res->json()]);

        return ['ok' => false, 'error' => $this->friendlyError($code, $msg)];
    }

    private function buildPayload(Appointment $a, string $to): array
    {
        $message = AppointmentMessage::for($a);

        if (config('whatsapp.mode') === 'template') {
            return [
                'messaging_product' => 'whatsapp',
                'to'                => $to,
                'type'              => 'template',
                'template'          => [
                    'name'       => config('whatsapp.template_name'),
                    'language'   => ['code' => config('whatsapp.template_lang')],
                    'components' => [[
                        'type'       => 'body',
                        'parameters' => array_map(
                            fn (string $text) => ['type' => 'text', 'text' => $text],
                            $message->templateParams()
                        ),
                    ]],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $to,
            'type'              => 'text',
            'text'              => ['preview_url' => true, 'body' => $message->text()],
        ];
    }

    private function friendlyError(int $code, string $msg): string
    {
        if ($code === 190) {
            return 'Access token expired or invalid. The temporary token lasts about 24 hours: generate a new one (or a permanent System User token) and update WHATSAPP_TOKEN.';
        }
        if ($code === 131030) {
            return 'This number is not in the allowed recipient list. Add and verify it in Meta > WhatsApp > API Setup > To > Manage phone number list.';
        }
        if ($code === 131047) {
            return 'The 24-hour chat window is closed. Send "hi" from this WhatsApp number to the test number first, or use template mode.';
        }
        if (in_array($code, [132000, 132001, 132005, 132007, 132012, 132015, 132016], true)) {
            return 'Template problem: ' . $msg;
        }
        if ($code === 100) {
            return 'Invalid request: ' . $msg;
        }

        return 'WhatsApp error' . ($code ? " ({$code})" : '') . ': ' . ($msg !== '' ? $msg : 'unknown error');
    }
}
