<?php

namespace App\Otp\Senders;

/**
 * Delivers a one-time code message to a phone number or email address.
 */
interface Sender
{
    /**
     * Send the message. Returns true when the provider accepted it.
     */
    public function send(string $to, string $message): bool;
}
