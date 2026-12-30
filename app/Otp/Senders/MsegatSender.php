<?php

namespace App\Otp\Senders;

use Illuminate\Support\Facades\Http;

/**
 * SMS through Msegat, authenticated with the account user name and API key.
 */
class MsegatSender implements Sender
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected string $username,
        protected string $apiKey,
        protected string $senderName,
    ) {}

    /**
     * Send the message.
     */
    public function send(string $to, string $message): bool
    {
        $response = Http::acceptJson()
            ->timeout(10)
            ->post('https://www.msegat.com/gw/sendsms.php', [
                'userName' => $this->username,
                'apiKey' => $this->apiKey,
                'numbers' => $to,
                'userSender' => $this->senderName,
                'msg' => $message,
                'msgEncoding' => 'UTF8',
            ]);

        return $response->successful() && in_array((string) $response->json('code'), ['1', 'M0000'], true);
    }
}
