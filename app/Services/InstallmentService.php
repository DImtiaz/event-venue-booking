<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Replaces a booking's planned installment schedule. */
class InstallmentService
{
    /** @param list<array{due_date: string, amount: int, note?: string|null}> $rows */
    public function replace(Booking $booking, array $rows): void
    {
        $planned = array_sum(array_column($rows, 'amount'));

        if ($planned > $booking->total) {
            throw ValidationException::withMessages([
                'installments' => __('The plan adds up to more than the booking total of :total.', ['total' => '৳'.number_format($booking->total)]),
            ]);
        }

        usort($rows, fn (array $a, array $b): int => strcmp($a['due_date'], $b['due_date']));

        DB::transaction(function () use ($booking, $rows): void {
            $booking->installments()->delete();

            foreach ($rows as $row) {
                $booking->installments()->create([
                    'due_date' => $row['due_date'],
                    'amount' => $row['amount'],
                    'note' => $row['note'] ?? null,
                ]);
            }
        });
    }
}
