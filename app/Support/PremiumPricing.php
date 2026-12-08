<?php

namespace App\Support;

use App\Enums\BillingInterval;

/**
 * Premium prices read from config/premium.php (amounts in centavos).
 */
class PremiumPricing
{
    public static function amount(BillingInterval $interval): int
    {
        return $interval->amount();
    }

    /**
     * How much a year costs less than twelve monthly payments, in centavos.
     */
    public static function yearlySavings(): int
    {
        return max(0, BillingInterval::Monthly->amount() * 12 - BillingInterval::Yearly->amount());
    }

    /**
     * "₱99" for whole pesos, "₱99.50" otherwise.
     */
    public static function format(int $centavos): string
    {
        $pesos = $centavos / 100;
        $decimals = $centavos % 100 === 0 ? 0 : 2;

        return '₱'.number_format($pesos, $decimals);
    }

    /**
     * Prices for the Premium page.
     *
     * @return array<string, array{amount: int, label: string, formatted: string, months: int, per_month: string}>
     */
    public static function table(): array
    {
        $table = [];

        foreach (BillingInterval::cases() as $interval) {
            $table[$interval->value] = [
                'amount' => $interval->amount(),
                'label' => $interval->label(),
                'formatted' => self::format($interval->amount()),
                'months' => $interval->months(),
                'per_month' => self::format((int) round($interval->amount() / max(1, $interval->months()))),
            ];
        }

        return $table;
    }
}
