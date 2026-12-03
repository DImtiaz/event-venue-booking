<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\InstallmentsRequest;
use App\Models\Booking;
use App\Services\InstallmentService;
use Illuminate\Http\RedirectResponse;

class InstallmentController extends Controller
{
    public function update(InstallmentsRequest $request, Booking $booking, InstallmentService $installments): RedirectResponse
    {
        $this->authorize('update', $booking);

        $installments->replace($booking, $request->rows());
        $this->toast(__('Installment plan saved.'));

        return to_route('bookings.show', $booking);
    }
}
