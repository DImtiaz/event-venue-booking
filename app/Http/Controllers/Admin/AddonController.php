<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddonRequest;
use App\Models\Addon;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AddonController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/addons/index', [
            'addons' => Addon::query()->withCount('bookings')->orderBy('name')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/addons/form', ['addon' => null]);
    }

    public function store(AddonRequest $request): RedirectResponse
    {
        $addon = Addon::create($request->validated());

        $this->toast(__('Add-on ":name" created.', ['name' => $addon->name]));

        return to_route('admin.addons.index');
    }

    public function edit(Addon $addon): Response
    {
        return Inertia::render('admin/addons/form', ['addon' => $addon]);
    }

    public function update(AddonRequest $request, Addon $addon): RedirectResponse
    {
        $addon->update($request->validated());

        $this->toast(__('Add-on ":name" updated.', ['name' => $addon->name]));

        return to_route('admin.addons.index');
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        if ($addon->bookings()->exists()) {
            $this->toast(__('This add-on is used by bookings. Deactivate it instead.'), 'error');

            return back();
        }

        $addon->delete();

        $this->toast(__('Add-on ":name" deleted.', ['name' => $addon->name]));

        return to_route('admin.addons.index');
    }
}
