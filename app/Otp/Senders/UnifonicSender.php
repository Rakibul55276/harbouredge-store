<?php

namespace App\Otp\Senders;

use Illuminate\Support\Facades\Http;

/**
 * SMS through Unifonic, authenticated with the application's AppSid.
 */
class UnifonicSender implements Sender
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected string $appSid,
        protected string $senderName,
    ) {}

    /**
     * Send the message.
     */
    public function send(string $to, string $message): bool
    {
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(10)
            ->post('https://el.cloud.unifonic.com/rest/SMS/messages', [
                'AppSid' => $this->appSid,
                'SenderID' => $this->senderName,
                'Body' => $message,
                'Recipient' => $to,
            ]);

        return $response->successful() && filter_var($response->json('success'), FILTER_VALIDATE_BOOLEAN);
    }
}
