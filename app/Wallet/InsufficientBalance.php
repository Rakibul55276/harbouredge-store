<?php

namespace App\Wallet;

use RuntimeException;

/**
 * Thrown when a customer's store credit does not cover the amount being spent.
 */
class InsufficientBalance extends RuntimeException {}
