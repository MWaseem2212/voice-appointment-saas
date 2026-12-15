<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TranscribeController extends Controller
{
    public function transcribe(Request $request): JsonResponse
    {
        $request->validate([
            'audio' => ['required', 'file', 'max:15360'], // 15 MB
            'mode'  => ['nullable', 'in:auto,en,ur,roman'],
        ]);

        $key = config('groq.api_key');
        if (! $key) {
            return response()->json(['error' => 'GROQ_API_KEY is missing in the .env file.'], 500);
        }

        $file = $request->file('audio');
        $mode = $request->input('mode', 'auto');

        // 1) Speech -> text (Whisper)
        $payload = [
            'model'           => config('groq.stt_model'),
            'response_format' => 'json',
            'temperature'     => 0,
        ];

        if ($mode === 'en') {
            $payload['language'] = 'en';
        } elseif (in_array($mode, ['ur', 'roman'], true)) {
            $payload['language'] = 'ur';
        }
        // auto => no language sent, Whisper detects it by itself

        try {
            $stt = Http::withToken($key)
                ->timeout(90)
                ->attach('file', file_get_contents($file->getRealPath()), 'audio.' . $this->extension($file->getClientMimeType()))
                ->post(config('groq.base_url') . '/audio/transcriptions', $payload);
        } catch (ConnectionException $e) {
            return response()->json(['error' => 'Could not reach Groq. Check your internet connection.'], 502);
        }

        if ($stt->failed()) {
            return response()->json([
                'error' => 'Transcription failed: ' . ($stt->json('error.message') ?? 'unknown error'),
            ], 502);
        }

        $text = trim((string) $stt->json('text'));
        if ($text === '') {
            return response()->json(['error' => 'No speech detected. Please try again.'], 422);
        }

        $original = $text;

        // 2) Urdu script -> Roman Urdu (only if the text really is in Arabic/Urdu script)
        if ($mode === 'roman' && preg_match('/\p{Arabic}/u', $text)) {
            $roman = $this->toRomanUrdu($key, $text);
            if ($roman !== null) {
                $text = $roman;
            }
        }

        return response()->json(['text' => $text, 'original' => $original]);
    }

    // Used by live typing: converts one Urdu-script phrase to Roman Urdu
    public function romanize(Request $request): JsonResponse
    {
        $request->validate(['text' => ['required', 'string', 'max:3000']]);

        $key = config('groq.api_key');
        if (! $key) {
            return response()->json(['error' => 'GROQ_API_KEY is missing in the .env file.'], 500);
        }

        $text = trim((string) $request->input('text'));

        if (! preg_match('/\p{Arabic}/u', $text)) {
            return response()->json(['text' => $text]);
        }

        return response()->json(['text' => $this->toRomanUrdu($key, $text) ?? $text]);
    }

    private function toRomanUrdu(string $key, string $text): ?string
    {
        try {
            $res = Http::withToken($key)
                ->timeout(60)
                ->post(config('groq.base_url') . '/chat/completions', [
                    'model'            => config('groq.chat_model'),
                    'temperature'      => 0,
                    'reasoning_effort' => 'low',
                    'messages'         => [
                        [
                            'role'    => 'system',
                            'content' => 'You convert Urdu text written in Urdu script into Roman Urdu '
                                . '(Urdu written with English letters, the way people type it in chat, '
                                . 'for example "kal subah meeting hai"). Keep English words unchanged. '
                                . 'Do not translate. Output ONLY the converted text, nothing else.',
                        ],
                        ['role' => 'user', 'content' => $text],
                    ],
                ]);
        } catch (ConnectionException $e) {
            return null;
        }

        if ($res->failed()) {
            return null;
        }

        $out = trim((string) $res->json('choices.0.message.content'));

        return $out !== '' ? $out : null;
    }

    private function extension(?string $mime): string
    {
        $mime = strtolower((string) $mime);

        return match (true) {
            str_contains($mime, 'mp4'), str_contains($mime, 'aac'), str_contains($mime, 'm4a') => 'mp4',
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'wav') => 'wav',
            str_contains($mime, 'mpeg'), str_contains($mime, 'mp3') => 'mp3',
            default => 'webm',
        };
    }
}
