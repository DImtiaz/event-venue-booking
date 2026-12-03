<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Auth;

/**
 * Logs create, update and delete of catalogue and customer records made by
 * a signed-in user. Seeders and jobs (no user) are not logged here.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (self $model) => $model->logActivity('created'));
        static::updated(function (self $model): void {
            $changed = array_keys(array_diff_key($model->getChanges(), array_flip(['updated_at'])));
            if ($changed !== []) {
                $model->logActivity('updated', ['fields' => $changed]);
            }
        });
        static::deleted(fn (self $model) => $model->logActivity('deleted'));
    }

    /** @param array<string, mixed> $properties */
    protected function logActivity(string $action, array $properties = []): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        ActivityLogger::record($user, $action, $this,
            ucfirst($action).' '.strtolower(class_basename($this)).' '.$this->getAttribute('name'), $properties);
    }
}
