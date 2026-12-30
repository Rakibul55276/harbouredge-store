<?php

namespace App\Otp;

use RuntimeException;

/**
 * A code could not be sent or was not accepted; the message is ready to show the customer.
 */
class OtpException extends RuntimeException {}
