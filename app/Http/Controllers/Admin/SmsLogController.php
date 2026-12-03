<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SmsType;
use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SmsLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(SmsType::class)],
        ]);

        $messages = SmsLog::query()
            ->with('booking:id,booking_no')
            ->when($filters['q'] ?? null, fn ($q, string $term) => $q->where(fn ($w) => $w
                ->where('phone', 'like', "%{$term}%")
                ->orWhere('message', 'like', "%{$term}%")))
            ->when($filters['type'] ?? null, fn ($q, string $type) => $q->where('type', $type))
            ->latest()
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (SmsLog $sms): array => [
                'id' => $sms->id,
                'phone' => $sms->phone,
                'type' => $sms->type->value,
                'locale' => $sms->locale,
                'message' => $sms->message,
                'driver' => $sms->driver,
                'booking' => $sms->booking ? ['id' => $sms->booking->id, 'booking_no' => $sms->booking->booking_no] : null,
                'sent_at' => $sms->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/sms-logs', [
            'messages' => $messages,
            'filters' => ['q' => $filters['q'] ?? '', 'type' => $filters['type'] ?? ''],
        ]);
    }
}
