<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\TwoFactorConfirmedResponse as TwoFactorConfirmedResponseContract;
use Laravel\Fortify\Fortify;

class TwoFactorConfirmedResponse extends MessageResponse implements TwoFactorConfirmedResponseContract
{
    protected function status(): string
    {
        return Fortify::TWO_FACTOR_AUTHENTICATION_CONFIRMED;
    }

    protected function message(): string
    {
        return 'Two-factor authentication is on.';
    }
}
