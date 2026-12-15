<?php

namespace App\Http\Controllers;

use App\Services\VoiceParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoiceController extends Controller
{
    /**
     * Spoken text in, appointment fields out (for the editable preview).
     * One voice appointment costs the clinic its voice_rate (the Groq cost), refunded if it fails.
     */
    public function parse(Request $request, VoiceParser $parser): JsonResponse
    {
        $request->validate(['text' => ['required', 'string', 'max:3000']]);

        $clinic = $request->user()->clinic;

        if ($problem = $clinic->accountProblem()) {
            return response()->json(['error' => $problem], 403);
        }

        $charge = null;
        if ((float) $clinic->voice_rate > 0) {
            $charge = $clinic->charge((float) $clinic->voice_rate, 'voice', 'Voice appointment');

            if (! $charge) {
                return response()->json([
                    'error' => 'Credit finished (balance Rs ' . number_format((float) $clinic->credit_balance, 2)
                        . '). Voice needs Rs ' . number_format((float) $clinic->voice_rate, 2)
                        . '. You can still type the details yourself, or ask support to top up your credit.',
                ], 402);
            }
        }

        $result = $parser->parse((string) $request->input('text'), $clinic->doctorList());

        if (! $result['ok']) {
            if ($charge) {
                $clinic->refundCharge($charge, $result['error']);
            }

            return response()->json(['error' => $result['error']], 502);
        }

        return response()->json([
            'fields'   => $result['fields'],
            'missing'  => $result['missing'],
            'warnings' => $result['warnings'],
            'charged'  => $charge ? (float) $clinic->voice_rate : 0,
            'balance'  => (float) $clinic->credit_balance,
        ]);
    }
}
