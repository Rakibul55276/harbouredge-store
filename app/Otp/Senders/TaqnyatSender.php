<?php

namespace App\Otp\Senders;

use Illuminate\Support\Facades\Http;

/**
 * SMS through Taqnyat (api.taqnyat.sa), authenticated with the account's bearer token.
 */
class TaqnyatSender implements Sender
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected string $token,
        protected string $senderName,
    ) {}

    /**
     * Send the message.
     */
    public function send(string $to, string $message): bool
    {
        return Http::withToken($this->token)
            ->acceptJson()
            ->timeout(10)
            ->post('https://api.taqnyat.sa/v1/messages', [
                'recipients' => [$to],
                'body' => $message,
                'sender' => $this->senderName,
            ])
            ->successful();
    }
}
