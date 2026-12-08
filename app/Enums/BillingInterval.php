<?php

namespace App\Enums;

enum BillingInterval: string
{
    use HasOptions;

    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return (string) config("premium.prices.{$this->value}.label", ucfirst($this->value));
    }

    /** Price in centavos, from config/premium.php. */
    public function amount(): int
    {
        return (int) config("premium.prices.{$this->value}.amount");
    }

    /** Length of one paid period in months. */
    public function months(): int
    {
        return (int) config("premium.prices.{$this->value}.months");
    }
}
