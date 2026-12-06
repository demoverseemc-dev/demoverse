<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\ProfileInformationUpdatedResponse as ProfileInformationUpdatedResponseContract;
use Laravel\Fortify\Fortify;

class ProfileInformationUpdatedResponse extends MessageResponse implements ProfileInformationUpdatedResponseContract
{
    protected function status(): string
    {
        return Fortify::PROFILE_INFORMATION_UPDATED;
    }

    protected function message(): string
    {
        return 'Account details updated.';
    }
}
