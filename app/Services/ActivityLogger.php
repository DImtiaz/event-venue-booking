<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** One place that writes the activity log. A null user means the system (a scheduled job). */
class ActivityLogger
{
    /** @param array<string, mixed> $properties */
    public static function record(?User $by, string $action, ?Model $subject, string $description, array $properties = []): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $by?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties ?: null,
        ]);
    }
}
