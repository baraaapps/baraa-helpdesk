@extends('layouts.admin')

@section('title', 'التذاكر')

@section('content')
    <div class="page-head">
        <div>
            <h1>التذاكر</h1>
            <p>إدارة تذاكر الدعم والرد عليها وإسنادها.</p>
        </div>
        <a href="{{ route('agent.tickets.create') }}" class="btn btn-primary">إنشاء تذكرة جديدة</a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('agent.tickets.index') }}" class="filter-bar">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="ابحث برقم التذكرة أو الموضوع…">
            <select name="status" class="form-control">
                <option value="">كل الحالات</option>
                @foreach(\App\Models\Ticket::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" {{ ($filters['status'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="priority" class="form-control">
                <option value="">كل الأولويات</option>
                @foreach(\App\Models\Ticket::PRIORITY_LABELS as $value => $label)
                    <option value="{{ $value }}" {{ ($filters['priority'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category_id" class="form-control">
                <option value="">كل التصنيفات</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string)($filters['category_id'] ?? '') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="agent_id" class="form-control">
                <option value="">كل الوكلاء</option>
                <option value="unassigned" {{ ($filters['agent_id'] ?? '') === 'unassigned' ? 'selected' : '' }}>بدون وكيل</option>
                @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" {{ (string)($filters['agent_id'] ?? '') === (string)$agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">تصفية</button>
            <a href="{{ route('agent.tickets.index') }}" class="btn btn-outline">إعادة تعيين</a>
        </form>
    </div>

    <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الرقم</th>
                        <th>الموضوع</th>
                        <th>العميل</th>
                        <th>التصنيف</th>
                        <th>الوكيل</th>
                        <th>الأولوية</th>
                        <th>الحالة</th>
                        <th>موعد الحل</th>
                        <th>التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <td><a href="{{ route('agent.tickets.show', $ticket) }}"><strong>{{ $ticket->number }}</strong></a></td>
                            <td><a href="{{ route('agent.tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                            <td>{{ $ticket->customer->name }}</td>
                            <td>{{ $ticket->category->name }}</td>
                            <td>{{ $ticket->agent?->name ?? '—' }}</td>
                            <td><span class="badge badge-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></td>
                            <td><span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                            <td>
                                @if($ticket->resolution_due_at)
                                    {{ $ticket->resolution_due_at->format('Y-m-d H:i') }}
                                    @if($ticket->isOverdue())
                                        <span class="badge badge-danger">متأخرة</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $ticket->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="empty-state">لا توجد تذاكر مطابقة للفلاتر.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:16px;">
            {{ $tickets->links() }}
        </div>
    </div>
@endsection
