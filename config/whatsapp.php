<?php

return [
    // Meta WhatsApp Cloud API
    'token'           => env('WHATSAPP_TOKEN'),
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    'graph_version'   => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),

    // text     = normal message with the link (works inside the 24h chat window)
    // template = approved template message (works any time, needs Meta approval)
    'mode'            => env('WHATSAPP_MODE', 'text'),
    'template_name'   => env('WHATSAPP_TEMPLATE_NAME'),
    'template_lang'   => env('WHATSAPP_TEMPLATE_LANG', 'en'),

    // 0300... numbers become 92300...
    'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '92'),

    // optional: also send a copy of every appointment to this number (owner / admin)
    'notify_number'   => env('WHATSAPP_NOTIFY_NUMBER'),

    // public https address of this app, used to build the link inside the message
    'public_url'      => env('WHATSAPP_PUBLIC_URL'),
];
