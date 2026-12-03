<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackageRequest;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/packages/index', [
            'packages' => Package::query()->withCount('bookings')->orderBy('name')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/packages/form', ['package' => null]);
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $package = Package::create($request->validated());

        $this->toast(__('Package ":name" created.', ['name' => $package->name]));

        return to_route('admin.packages.index');
    }

    public function edit(Package $package): Response
    {
        return Inertia::render('admin/packages/form', ['package' => $package]);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        $this->toast(__('Package ":name" updated.', ['name' => $package->name]));

        return to_route('admin.packages.index');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->bookings()->withTrashed()->exists()) {
            $this->toast(__('This package is used by bookings. Deactivate it instead.'), 'error');

            return back();
        }

        $package->delete();

        $this->toast(__('Package ":name" deleted.', ['name' => $package->name]));

        return to_route('admin.packages.index');
    }
}
