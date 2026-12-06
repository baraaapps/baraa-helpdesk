@extends('layouts.admin')

@section('title', 'التنبيهات')

@section('content')
    <div class="page-head">
        <div>
            <h1>التنبيهات</h1>
            <p>تنبيهاتك داخل التطبيق: تذاكر جديدة، إسنادات، وتجاوزات SLA.</p>
        </div>
        @if($notifications->where('is_read', false)->count() > 0)
            <form action="{{ route('agent.notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-ghost">تعليم الكل كمقروء</button>
            </form>
        @endif
    </div>

    <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>التنبيه</th>
                        <th>النوع</th>
                        <th>التاريخ</th>
                        <th>الحالة</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $notification)
                        <tr class="{{ $notification->is_read ? '' : 'notification-unread' }}">
                            <td>
                                <strong>{{ $notification->title }}</strong>
                                @if($notification->body)
                                    <div style="color: var(--muted); font-size: 13.5px;">{{ $notification->body }}</div>
                                @endif
                                @if($notification->link)
                                    <a href="{{ $notification->link }}">عرض ←</a>
                                @endif
                            </td>
                            <td>
                                @if($notification->type === 'sla_breach')
                                    <span class="badge badge-danger">تجاوز SLA</span>
                                @elseif($notification->type === 'ticket_assigned')
                                    <span class="badge badge-teal">إسناد تذكرة</span>
                                @elseif($notification->type === 'ticket_created')
                                    <span class="badge badge-normal">تذكرة جديدة</span>
                                @else
                                    <span class="badge badge-normal">{{ $notification->type }}</span>
                                @endif
                            </td>
                            <td>{{ $notification->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @if($notification->is_read)
                                    <span class="badge badge-resolved">مقروء</span>
                                @else
                                    <span class="badge badge-urgent">غير مقروء</span>
                                @endif
                            </td>
                            <td>
                                @if(! $notification->is_read)
                                    <form action="{{ route('agent.notifications.read', $notification->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">تعليم كمقروء</button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center; color: var(--muted); padding: 32px;">لا توجد تنبيهات بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($notifications->hasPages())
        <div style="margin-top:16px;">{{ $notifications->links() }}</div>
    @endif
@endsection
