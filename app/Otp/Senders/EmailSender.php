<?php

namespace App\Otp\Senders;

use Illuminate\Support\Facades\Mail;

/**
 * Sends the code by email, through the store's normal mail settings.
 */
class EmailSender implements Sender
{
    /**
     * Send the message.
     */
    public function send(string $to, string $message): bool
    {
        Mail::raw($message, function ($mail) use ($to) {
            $mail->to($to)->subject(trans('shop::app.harbouredge.otp.email-subject'));
        });

        return true;
    }
}
