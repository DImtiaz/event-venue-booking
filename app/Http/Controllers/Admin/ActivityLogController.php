<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:30'],
            'user' => ['nullable', 'integer'],
        ]);

        $entries = ActivityLog::query()
            ->with('user:id,name')
            ->when($filters['q'] ?? null, fn ($q, string $term) => $q->where('description', 'like', "%{$term}%"))
            ->when($filters['action'] ?? null, fn ($q, string $action) => $q->where('action', $action))
            ->when($filters['user'] ?? null, fn ($q, int|string $id) => $q->where('user_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'user' => $log->user?->name,
                'subject' => class_basename((string) $log->subject_type) ?: null,
                // Booking entries link to the booking.
                'booking_id' => $log->subject_type === (new Booking)->getMorphClass() ? $log->subject_id : null,
                'properties' => $log->properties,
                'at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/activity-log', [
            'entries' => $entries,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'action' => $filters['action'] ?? '',
                'user' => isset($filters['user']) ? (string) $filters['user'] : '',
            ],
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
