<?php

namespace App\Services\Payments;

use RuntimeException;

/**
 * A payment provider request failed; the message is safe to show to the member.
 */
class PaymentProviderException extends RuntimeException {}
