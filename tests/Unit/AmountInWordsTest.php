<?php

use App\Support\AmountInWords;

test('amounts are written in words with lakh and crore', function (int $amount, string $words) {
    expect(AmountInWords::taka($amount))->toBe($words);
})->with([
    [0, 'Zero Taka Only'],
    [7, 'Seven Taka Only'],
    [15, 'Fifteen Taka Only'],
    [40, 'Forty Taka Only'],
    [99, 'Ninety-Nine Taka Only'],
    [105, 'One Hundred Five Taka Only'],
    [50000, 'Fifty Thousand Taka Only'],
    [125000, 'One Lakh Twenty-Five Thousand Taka Only'],
    [407800, 'Four Lakh Seven Thousand Eight Hundred Taka Only'],
    [12345678, 'One Crore Twenty-Three Lakh Forty-Five Thousand Six Hundred Seventy-Eight Taka Only'],
    [1500000000, 'One Hundred Fifty Crore Taka Only'],
]);
