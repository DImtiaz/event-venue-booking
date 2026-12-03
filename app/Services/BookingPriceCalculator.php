<?php

namespace App\Services;

use App\Enums\AddonPriceType;
use App\Enums\ShiftOption;
use App\Models\Addon;
use App\Models\Hall;
use App\Models\Package;

/**
 * @phpstan-type AddonLine array{addon_id: int, name: string, price_type: string, unit_price: int, quantity: int, amount: int}
 * @phpstan-type PriceBreakdown array{
 *     hall: array{name: string, rent_per_shift: int, shifts: int, amount: int},
 *     package: array{name: string, price_per_guest: int, guests: int, amount: int}|null,
 *     addons: list<AddonLine>,
 *     subtotal: int,
 *     vat_percent: float,
 *     vat_amount: int,
 *     discount: int,
 *     total: int
 * }
 *
 * The single place booking prices are worked out.
 *
 * total = hall rent × shifts + package price × guests + add-ons + VAT − discount
 *
 * VAT is charged on the subtotal (before discount). All amounts are whole BDT.
 */
class BookingPriceCalculator
{
    /**
     * @param  list<array{addon: Addon, quantity: int}>  $addons
     * @return PriceBreakdown
     */
    public function calculate(
        Hall $hall,
        ShiftOption $shift,
        ?Package $package,
        int $guests,
        array $addons = [],
        float $vatPercent = 0,
        int $discount = 0,
    ): array {
        $hallAmount = $hall->base_rent * $shift->shiftCount();

        $packageLine = $package === null ? null : [
            'name' => $package->name,
            'price_per_guest' => $package->price_per_guest,
            'guests' => $guests,
            'amount' => $package->price_per_guest * $guests,
        ];

        $addonLines = [];
        foreach ($addons as ['addon' => $addon, 'quantity' => $quantity]) {
            $units = $addon->price_type === AddonPriceType::PerGuest ? $guests : max(1, $quantity);

            $addonLines[] = [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'price_type' => $addon->price_type->value,
                'unit_price' => $addon->price,
                'quantity' => $units,
                'amount' => $addon->price * $units,
            ];
        }

        $subtotal = $hallAmount
            + ($packageLine['amount'] ?? 0)
            + array_sum(array_column($addonLines, 'amount'));

        $vatAmount = (int) round($subtotal * $vatPercent / 100);
        $discount = min(max(0, $discount), $subtotal + $vatAmount);

        return [
            'hall' => [
                'name' => $hall->name,
                'rent_per_shift' => $hall->base_rent,
                'shifts' => $shift->shiftCount(),
                'amount' => $hallAmount,
            ],
            'package' => $packageLine,
            'addons' => $addonLines,
            'subtotal' => $subtotal,
            'vat_percent' => $vatPercent,
            'vat_amount' => $vatAmount,
            'discount' => $discount,
            'total' => $subtotal + $vatAmount - $discount,
        ];
    }
}
