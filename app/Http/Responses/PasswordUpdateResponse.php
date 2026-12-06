<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\PasswordUpdateResponse as PasswordUpdateResponseContract;
use Laravel\Fortify\Fortify;

class PasswordUpdateResponse extends MessageResponse implements PasswordUpdateResponseContract
{
    protected function status(): string
    {
        return Fortify::PASSWORD_UPDATED;
    }

    protected function message(): string
    {
        return 'Password updated.';
    }
}
