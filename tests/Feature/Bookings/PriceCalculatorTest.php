<?php

use App\Enums\AddonPriceType;
use App\Enums\ShiftOption;
use App\Models\Addon;
use App\Models\Hall;
use App\Models\Package;
use App\Services\BookingPriceCalculator;

function priceHall(int $rent = 40000): Hall
{
    return new Hall(['name' => 'Banquet', 'base_rent' => $rent]);
}

function priceAddon(int $id, int $price, AddonPriceType $type = AddonPriceType::Fixed): Addon
{
    return (new Addon(['name' => "Addon {$id}", 'price' => $price, 'price_type' => $type]))->forceFill(['id' => $id]);
}

beforeEach(fn () => $this->calc = new BookingPriceCalculator);

test('hall rent is charged per shift', function () {
    expect($this->calc->calculate(priceHall(), ShiftOption::Dinner, null, 100)['total'])->toBe(40000)
        ->and($this->calc->calculate(priceHall(), ShiftOption::FullDay, null, 100)['total'])->toBe(80000);
});

test('package is priced per guest', function () {
    $package = new Package(['name' => 'Wedding', 'price_per_guest' => 1200]);

    $result = $this->calc->calculate(priceHall(), ShiftOption::Lunch, $package, 250);

    expect($result['package']['amount'])->toBe(300000)
        ->and($result['total'])->toBe(340000);
});

test('fixed add-ons use quantity and per-guest add-ons use guest count', function () {
    $result = $this->calc->calculate(priceHall(), ShiftOption::Dinner, null, 200, [
        ['addon' => priceAddon(1, 8000), 'quantity' => 2],
        ['addon' => priceAddon(2, 30, AddonPriceType::PerGuest), 'quantity' => 5],
    ]);

    expect(array_column($result['addons'], 'amount'))->toBe([16000, 6000])
        ->and($result['addons'][1]['quantity'])->toBe(200)
        ->and($result['subtotal'])->toBe(62000);
});

test('VAT is charged on the subtotal and rounded to whole taka', function () {
    $result = $this->calc->calculate(priceHall(33333), ShiftOption::Dinner, null, 10, [], 7.5);

    expect($result['vat_amount'])->toBe(2500)
        ->and($result['total'])->toBe(35833);
});

test('discount comes off after VAT', function () {
    $result = $this->calc->calculate(priceHall(100000), ShiftOption::Dinner, null, 10, [], 5, 10000);

    expect($result['vat_amount'])->toBe(5000)
        ->and($result['discount'])->toBe(10000)
        ->and($result['total'])->toBe(95000);
});

test('discount can never make the total negative', function () {
    $result = $this->calc->calculate(priceHall(1000), ShiftOption::Dinner, null, 10, [], 0, 5000);

    expect($result['discount'])->toBe(1000)
        ->and($result['total'])->toBe(0);
});
