<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\TwoFactorDisabledResponse as TwoFactorDisabledResponseContract;
use Laravel\Fortify\Fortify;

class TwoFactorDisabledResponse extends MessageResponse implements TwoFactorDisabledResponseContract
{
    protected function status(): string
    {
        return Fortify::TWO_FACTOR_AUTHENTICATION_DISABLED;
    }

    protected function message(): string
    {
        return 'Two-factor authentication turned off.';
    }
}
