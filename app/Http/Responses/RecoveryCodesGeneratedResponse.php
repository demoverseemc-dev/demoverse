<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RecoveryCodesGeneratedResponse as RecoveryCodesGeneratedResponseContract;
use Laravel\Fortify\Fortify;

class RecoveryCodesGeneratedResponse extends MessageResponse implements RecoveryCodesGeneratedResponseContract
{
    protected function status(): string
    {
        return Fortify::RECOVERY_CODES_GENERATED;
    }

    protected function message(): string
    {
        return 'New recovery codes generated.';
    }
}
