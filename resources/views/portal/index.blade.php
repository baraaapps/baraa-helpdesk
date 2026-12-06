@extends('layouts.app')

@section('title', 'تذاكري')

@section('content')
    <div class="page-head" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1>تذاكري</h1>
            <p>تابع حالة تذاكرك وردود فريق الدعم عليها.</p>
        </div>
        <a href="{{ route('portal.tickets.create') }}" class="btn btn-primary">✉️ إنشاء تذكرة جديدة</a>
    </div>

    @if($tickets->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">🎫</div>
            <p>ليس لديك تذاكر بعد.</p>
            <a href="{{ route('portal.tickets.create') }}" class="btn btn-primary">إنشاء أول تذكرة</a>
        </div>
    @else
        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>الرقم</th>
                            <th>الموضوع</th>
                            <th>التصنيف</th>
                            <th>الأولوية</th>
                            <th>الحالة</th>
                            <th>آخر تحديث</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                            <tr>
                                <td><a href="{{ route('portal.tickets.show', $ticket) }}"><strong>{{ $ticket->number }}</strong></a></td>
                                <td><a href="{{ route('portal.tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                                <td>{{ $ticket->category?->name ?? '—' }}</td>
                                <td><span class="badge badge-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></td>
                                <td><span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                                <td>{{ $ticket->updated_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div style="margin-top: 20px;">{{ $tickets->links() }}</div>
    @endif
@endsection
