<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Finds a customer by exact phone so the booking form can auto-fill. */
class CustomerLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $phone = (string) $request->string('phone');

        if (preg_match(Customer::PHONE_REGEX, $phone) !== 1) {
            return response()->json(['customer' => null]);
        }

        $customer = Customer::query()
            ->withCount('bookings')
            ->where('phone', $phone)
            ->first();

        return response()->json([
            'customer' => $customer ? [
                ...$customer->only(['id', 'name', 'phone', 'alt_phone', 'address', 'nid']),
                'bookings_count' => $customer->bookings_count,
            ] : null,
        ]);
    }
}
