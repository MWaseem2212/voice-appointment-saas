<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class WhatsAppTest extends Command
{
    protected $signature = 'whatsapp:test {to : WhatsApp number with country code, e.g. 923001234567}';

    protected $description = 'Send the pre-approved hello_world template to check your Meta WhatsApp setup';

    public function handle(WhatsAppService $whatsapp): int
    {
        $to = preg_replace('/\D+/', '', (string) $this->argument('to')) ?? '';

        $result = $whatsapp->post([
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => ['name' => 'hello_world', 'language' => ['code' => 'en_US']],
        ]);

        if ($result['ok']) {
            $this->info("Sent. Check WhatsApp on {$to}.");

            return self::SUCCESS;
        }

        $this->error((string) $result['error']);

        return self::FAILURE;
    }
}
