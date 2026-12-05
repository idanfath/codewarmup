<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationTargetType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendNotificationRequest;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Sending notifications from the admin area, with the ones sent before. */
class NotificationController extends Controller
{
    public function index(): Response
    {
        $sent = Notification::query()
            ->whereNotNull('created_by')
            ->with('sender:id,name')
            ->withCount(['recipients', 'recipients as read_count' => fn ($query) => $query->whereNotNull('read_at')])
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (Notification $notification): array => [
                'id' => $notification->id,
                'title' => $notification->title,
                'body' => $notification->body,
                'target' => $notification->target_type,
                'actionUrl' => $notification->action_url,
                'actionLabel' => $notification->action_label,
                'sender' => $notification->sender?->name,
                'recipients' => $notification->recipients_count,
                'read' => $notification->read_count,
                'sentAt' => $notification->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/notifications', [
            'sent' => $sent,
            'userCount' => User::query()->where('role', UserRole::User)->count(),
        ]);
    }

    public function store(SendNotificationRequest $request, NotificationService $notifications): RedirectResponse
    {
        $recipientIds = null;

        if ($request->validated('target') === 'users') {
            $emails = $request->emails();
            $users = User::query()->whereIn('email', $emails)->pluck('id', 'email');
            $missing = array_values(array_diff($emails, $users->keys()->all()));

            if ($missing !== []) {
                throw ValidationException::withMessages(['emails' => 'Tidak ada akun dengan email: '.implode(', ', array_slice($missing, 0, 5)).(count($missing) > 5 ? ', …' : '')]);
            }

            $recipientIds = $users->values()->all();
        }

        $notifications->send(
            title: $request->validated('title'),
            targetType: $recipientIds === null ? NotificationTargetType::Role : NotificationTargetType::Users,
            createdBy: $request->user()->id,
            body: $request->validated('body'),
            recipientIds: $recipientIds,
            role: $recipientIds === null ? UserRole::User->value : null,
            action_url: $request->validated('action_url'),
            action_label: $request->validated('action_label'),
        );

        return back()->with('success', 'Notifikasi terkirim.');
    }
}
