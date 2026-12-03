<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/users/index', [
            'users' => User::query()
                ->withCount('bookingsCreated')
                ->orderByDesc('is_active')
                ->orderBy('role')
                ->orderBy('name')
                ->get()
                ->map(fn (User $u): array => $this->present($u) + ['bookings_count' => $u->bookings_created_count]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/form', ['user' => null]);
    }

    public function store(UserRequest $request, SaveUser $save): RedirectResponse
    {
        $user = $save->handle($request->userData(), $request->user());

        $this->toast(__('User :name created.', ['name' => $user->name]));

        return to_route('admin.users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => $this->present($user),
            'is_self' => $request->user()?->id === $user->id,
        ]);
    }

    public function update(UserRequest $request, User $user, SaveUser $save): RedirectResponse
    {
        $save->handle($request->userData(), $request->user(), $user);

        $this->toast(__('User :name updated.', ['name' => $user->name]));

        return to_route('admin.users.index');
    }

    /** @return array{id: int, name: string, email: string, role: string, is_active: bool} */
    private function present(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role->value, 'is_active' => $u->is_active];
    }
}
