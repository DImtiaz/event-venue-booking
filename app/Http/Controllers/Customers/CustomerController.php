<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\CustomerRequest;
use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Customer::class);

        $q = trim((string) $request->string('q'));

        $customers = Customer::query()
            ->withCount('bookings')
            ->withMax('bookings', 'event_date')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('alt_phone', 'like', "%{$q}%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Customer $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'address' => $c->address,
                'bookings_count' => $c->bookings_count,
                'last_event_date' => $c->bookings_max_event_date,
            ]);

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'filters' => ['q' => $q],
        ]);
    }

    public function show(Customer $customer): Response
    {
        $this->authorize('view', $customer);

        $bookings = $customer->bookings()
            ->with('hall:id,name')
            ->withSum('payments', 'amount')
            ->orderByDesc('event_date')
            ->get()
            ->map(fn (Booking $b): array => [
                'id' => $b->id,
                'booking_no' => $b->booking_no,
                'event_date' => $b->event_date->toDateString(),
                'shift' => $b->shift->value,
                'event_type' => $b->event_type->value,
                'hall' => $b->hall->name,
                'status' => $b->status->value,
                'total' => $b->total,
                'due' => $b->dueAmount(),
                'can_edit' => $b->status->holdsSlot(),
            ]);

        return Inertia::render('customers/show', [
            'customer' => $customer->only(['id', 'name', 'phone', 'alt_phone', 'address', 'nid', 'notes']),
            'bookings' => $bookings,
            'canDelete' => request()->user()?->can('delete', $customer) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Customer::class);

        return Inertia::render('customers/form', ['customer' => null]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());

        $this->toast(__('Customer :name added.', ['name' => $customer->name]));

        return to_route('customers.show', $customer);
    }

    public function edit(Customer $customer): Response
    {
        $this->authorize('update', $customer);

        return Inertia::render('customers/form', [
            'customer' => $customer->only(['id', 'name', 'phone', 'alt_phone', 'address', 'nid', 'notes']),
        ]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);

        $customer->update($request->validated());

        $this->toast(__('Customer :name updated.', ['name' => $customer->name]));

        return to_route('customers.show', $customer);
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->bookings()->active()->exists()) {
            $this->toast(__('This customer has active bookings and cannot be deleted.'), 'error');

            return back();
        }

        $customer->delete();

        $this->toast(__('Customer :name deleted.', ['name' => $customer->name]));

        return to_route('customers.index');
    }
}
