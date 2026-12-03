<?php

namespace App\Actions\Admin;

use App\Models\User;
use App\Services\ActivityLogger;

class SaveUser
{
    /** @param array{name: string, email: string, role: string, is_active?: bool, password?: string|null} $data */
    public function handle(array $data, User $by, ?User $user = null): User
    {
        $fields = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? true,
        ];

        if (! empty($data['password'])) {
            $fields['password'] = $data['password'];
        }

        if ($user === null) {
            // Staff accounts are made by the owner, so the address counts as verified.
            $user = User::forceCreate([...$fields, 'email_verified_at' => now(), 'locale' => 'en']);
            ActivityLogger::record($by, 'created', $user, "Created user {$user->name}");

            return $user;
        }

        $user->fill($fields)->save();
        $changed = array_keys(array_diff_key($user->getChanges(), array_flip(['updated_at', 'remember_token'])));

        if ($changed !== []) {
            $action = $user->wasChanged('is_active') && ! $user->is_active ? 'deactivated' : 'updated';
            ActivityLogger::record($by, $action, $user, ucfirst($action)." user {$user->name}", [
                'fields' => array_map(fn (string $f) => $f === 'password' ? 'password' : $f, $changed),
            ]);
        }

        return $user;
    }
}
