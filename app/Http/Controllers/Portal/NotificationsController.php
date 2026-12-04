<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function index(): View
    {
        $user = auth('portal')->user();

        $notifications = Notification::query()
            ->forUser($user)
            ->latest()
            ->paginate(20);

        $unread = Notification::query()
            ->forUser($user)
            ->unread()
            ->count();

        return view('portal.notifications.index', compact('user', 'notifications', 'unread'));
    }

    public function markAllRead(): RedirectResponse
    {
        $user = auth('portal')->user();

        Notification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', __('notifications.messages.all_read'));
    }
}
