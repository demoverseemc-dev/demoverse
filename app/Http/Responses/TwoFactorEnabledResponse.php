<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\TwoFactorEnabledResponse as TwoFactorEnabledResponseContract;
use Laravel\Fortify\Fortify;

class TwoFactorEnabledResponse extends MessageResponse implements TwoFactorEnabledResponseContract
{
    protected function status(): string
    {
        return Fortify::TWO_FACTOR_AUTHENTICATION_ENABLED;
    }

    protected function message(): string
    {
        return 'Scan the QR code to finish enabling two-factor authentication.';
    }
}
