@extends('layouts.admin')

@section('title', 'لوحة تحكم الوكيل')

@section('content')
    <div class="page-head">
        <div>
            <h1>لوحة تحكم الوكيل</h1>
            <p>أهلاً {{ auth()->user()->name }} — هذه نظرة سريعة على التذاكر اليوم.</p>
        </div>
        <a href="{{ route('agent.tickets.create') }}" class="btn btn-primary">إنشاء تذكرة جديدة</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-num">{{ $openCount }}</div>
            <div class="stat-label">تذاكر مفتوحة</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">{{ $unassignedCount }}</div>
            <div class="stat-label">بدون وكيل</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">{{ $overdueCount }}</div>
            <div class="stat-label">متأخرة عن موعد SLA</div>
        </div>
        <div class="stat-card">
            <div class="stat-num">{{ $myCount }}</div>
            <div class="stat-label">تذاكري المفتوحة</div>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">تذاكري المفتوحة</h2>
        @forelse($myTickets as $ticket)
            <div class="ticket-row">
                <div>
                    <a href="{{ route('agent.tickets.show', $ticket) }}"><strong>{{ $ticket->number }}</strong> — {{ $ticket->subject }}</a>
                    <div class="ticket-meta">{{ $ticket->customer->name }} · {{ $ticket->category->name }} · {{ $ticket->created_at->format('Y-m-d H:i') }}</div>
                </div>
                <div>
                    <span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                    <span class="badge badge-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span>
                </div>
            </div>
        @empty
            <div class="empty-state">لا توجد تذاكر مفتوحة مُسندة إليك.</div>
        @endforelse
    </div>

    <div class="card">
        <h2 class="card-title">أحدث التذاكر</h2>
        @forelse($recentTickets as $ticket)
            <div class="ticket-row">
                <div>
                    <a href="{{ route('agent.tickets.show', $ticket) }}"><strong>{{ $ticket->number }}</strong> — {{ $ticket->subject }}</a>
                    <div class="ticket-meta">{{ $ticket->customer->name }} · {{ $ticket->agent?->name ?? 'بدون وكيل' }} · {{ $ticket->category->name }} · {{ $ticket->created_at->format('Y-m-d H:i') }}</div>
                </div>
                <div>
                    <span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                    <span class="badge badge-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span>
                </div>
            </div>
        @empty
            <div class="empty-state">لا توجد تذاكر بعد.</div>
        @endforelse
        <div style="margin-top:16px;">
            <a href="{{ route('agent.tickets.index') }}" class="btn btn-outline">عرض كل التذاكر</a>
        </div>
    </div>
@endsection
