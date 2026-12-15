<?php

return [
    'api_key'    => env('GROQ_API_KEY'),
    'base_url'   => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),

    // Speech-to-text model (Whisper)
    'stt_model'  => env('GROQ_STT_MODEL', 'whisper-large-v3-turbo'),

    // Chat model, only used to convert Urdu script -> Roman Urdu
    'chat_model' => env('GROQ_CHAT_MODEL', 'openai/gpt-oss-120b'),
];
