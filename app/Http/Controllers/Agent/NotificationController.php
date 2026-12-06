<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** قائمة تنبيهات المستخدم الحالي — غير المقروءة أولاً ثم الأحدث. */
    public function index()
    {
        $notifications = Notification::query()
            ->forUser(auth()->id())
            ->orderBy('is_read')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('agent.notifications.index', compact('notifications'));
    }

    /** تعليم تنبيه واحد كمقروء (تنبيهات المستخدم الحالي فقط). */
    public function read(Request $request, int $id): RedirectResponse
    {
        $notification = Notification::query()
            ->forUser(auth()->id())
            ->findOrFail($id);

        $notification->markAsRead();

        return redirect()->back()->with('success', 'تم تعليم التنبيه كمقروء.');
    }

    /** تعليم كل تنبيهات المستخدم الحالي كمقروءة. */
    public function readAll(Request $request): RedirectResponse
    {
        Notification::query()
            ->forUser(auth()->id())
            ->unread()
            ->update(['is_read' => true]);

        return redirect()->back()->with('success', 'تم تعليم كل التنبيهات كمقروءة.');
    }
}
