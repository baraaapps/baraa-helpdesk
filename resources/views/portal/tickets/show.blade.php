@extends('layouts.app')

@section('title', $ticket->number.' — '.$ticket->subject)

@section('content')
    <p><a href="{{ route('portal.index') }}">← العودة إلى تذاكري</a></p>

    <div class="card">
        <div class="page-head" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
            <div>
                <h1>{{ $ticket->subject }}</h1>
                <p>
                    رقم التذكرة: <strong>{{ $ticket->number }}</strong>
                    · التصنيف: {{ $ticket->category?->name ?? '—' }}
                    · القسم: {{ $ticket->department?->name ?? '—' }}
                    · أنشئت {{ $ticket->created_at->format('Y-m-d H:i') }}
                </p>
            </div>
            <div>
                <span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                <span class="badge badge-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span>
            </div>
        </div>

        <div class="ticket-timeline">
            @foreach(['open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'waiting' => 'بانتظار العميل', 'resolved' => 'تم حلّها', 'closed' => 'مغلقة'] as $key => $label)
                <span class="timeline-step {{ $ticket->status === $key ? 'active' : '' }}">{{ $label }}</span>
                @if(!$loop->last)
                    <span class="timeline-sep">←</span>
                @endif
            @endforeach
        </div>
    </div>

    <h2 style="margin: 28px 0 14px;">المحادثة</h2>

    @if($replies->isEmpty())
        <div class="empty-state">
            <p>لا توجد ردود بعد — سيرد عليك فريق الدعم قريباً.</p>
        </div>
    @else
        <div class="thread">
            @foreach($replies as $reply)
                <div class="thread-item {{ $reply->user_id === auth()->id() ? 'thread-item--mine' : 'thread-item--staff' }}">
                    <div class="thread-head">
                        <strong>{{ $reply->user?->name ?? 'مستخدم محذوف' }}</strong>
                        @if($reply->user && ($reply->user->isAgent() || $reply->user->isAdmin()))
                            <span class="badge badge-teal">فريق الدعم</span>
                        @endif
                        <span class="thread-time">{{ $reply->created_at->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="thread-body">{{ $reply->body }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @if($ticket->status !== 'closed')
        <div class="card" style="margin-top: 24px;">
            <h3 class="card-title">إضافة رد</h3>
            <form action="{{ route('portal.tickets.reply', $ticket) }}" method="POST">
                @csrf
                <div class="form-group">
                    <textarea name="body" class="form-control" rows="4" required minlength="2"
                              placeholder="اكتب ردّك هنا…">{{ old('body') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">إرسال الرد</button>
            </form>
        </div>
    @endif

    @if(in_array($ticket->status, ['resolved', 'closed'], true) && $ticket->csat_rating === null)
        <div class="card" style="margin-top: 24px;">
            <h3 class="card-title">قيّم تجربتك مع الدعم</h3>
            <p class="card-subtitle">كيف كانت تجربتك في حل هذه التذكرة؟ تقييمك يساعدنا على التحسين.</p>
            <form action="{{ route('portal.tickets.rate', $ticket) }}" method="POST" style="margin-top: 14px;">
                @csrf
                <div class="form-group">
                    <label>التقييم *</label>
                    <div class="csat-stars">
                        @for($i = 1; $i <= 5; $i++)
                            <label class="csat-star">
                                <input type="radio" name="csat_rating" value="{{ $i }}" required>
                                <span>{{ $i }} ★</span>
                            </label>
                        @endfor
                    </div>
                </div>
                <div class="form-group">
                    <label for="csat_comment">تعليقك (اختياري)</label>
                    <textarea id="csat_comment" name="csat_comment" class="form-control" rows="3"
                              placeholder="أخبرنا برأيك…">{{ old('csat_comment') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">إرسال التقييم</button>
            </form>
        </div>
    @elseif($ticket->csat_rating !== null)
        <div class="alert alert-success" style="margin-top: 24px;">
            قيّمت هذه التذكرة بـ {{ $ticket->csat_rating }} من 5
            @if($ticket->csat_comment)
                — «{{ $ticket->csat_comment }}»
            @endif
            — شكراً لك!
        </div>
    @endif
@endsection
