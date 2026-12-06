@extends('layouts.admin')

@section('title', $ticket->number.' — '.$ticket->subject)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $ticket->number }} — {{ $ticket->subject }}</h1>
            <p>
                {{ $ticket->customer->name }} · {{ $ticket->category->name }} · {{ $ticket->department->name }}
                · أُنشئت {{ $ticket->created_at->format('Y-m-d H:i') }}
                · المصدر: {{ $ticket->source }}
            </p>
        </div>
        <a href="{{ route('agent.tickets.index') }}" class="btn btn-outline">← كل التذاكر</a>
    </div>

    <div class="ticket-detail-grid">
        <div>
            {{-- سلسلة الردود --}}
            <div class="card">
                <h2 class="card-title">سلسلة الردود</h2>

                @forelse($ticket->replies as $reply)
                    <div class="reply-item {{ $reply->is_internal ? 'reply-internal' : '' }}">
                        <div class="reply-head">
                            <strong>{{ $reply->user->name }}</strong>
                            <span class="reply-role">
                                @if($reply->is_internal)
                                    📝 ملاحظة داخلية (لا تظهر للعميل)
                                @elseif($reply->user->isCustomer())
                                    👤 العميل
                                @else
                                    🎧 وكيل
                                @endif
                            </span>
                            <span class="reply-time">{{ $reply->created_at->format('Y-m-d H:i') }}</span>
                            @if($reply->is_first_response)
                                <span class="badge badge-teal">أول استجابة</span>
                            @endif
                        </div>
                        <div class="reply-body">{{ $reply->body }}</div>
                        @if($reply->attachments->count())
                            <div class="reply-attachments">
                                @foreach($reply->attachments as $attachment)
                                    <a href="{{ $attachment->url() }}" target="_blank" rel="noopener">📎 {{ $attachment->original_name }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="empty-state">لا توجد ردود بعد.</div>
                @endforelse

                @if($ticket->attachments->whereNull('reply_id')->count())
                    <div class="reply-attachments" style="margin-top:12px;">
                        @foreach($ticket->attachments->whereNull('reply_id') as $attachment)
                            <a href="{{ $attachment->url() }}" target="_blank" rel="noopener">📎 {{ $attachment->original_name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- نموذج الرد --}}
            <div class="card">
                <h2 class="card-title">إرسال رد للعميل</h2>
                <form action="{{ route('agent.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="macro-picker">رد جاهز (ماكرو)</label>
                        <select id="macro-picker" name="macro_id" class="form-control">
                            <option value="">— اختر رداً جاهزاً —</option>
                            @foreach($macros as $macro)
                                <option value="{{ $macro->id }}" data-body="{{ $macro->body }}">{{ $macro->title }}</option>
                            @endforeach
                        </select>
                        <div class="form-hint">اختيار رد جاهز يعبّئ نص الرد أدناه ويحتسب مرة استخدام للماكرو.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="reply-body">نص الرد</label>
                        <textarea id="reply-body" name="body" rows="5" class="form-control" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="attachment">مرفق (اختياري — حتى 5MB: jpg/png/webp/pdf/doc/docx/txt/zip)</label>
                        <input type="file" id="attachment" name="attachment" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">إرسال الرد</button>
                </form>
                <script>
                    document.getElementById('macro-picker').addEventListener('change', function () {
                        var opt = this.options[this.selectedIndex];
                        if (opt && opt.dataset.body) {
                            document.getElementById('reply-body').value = opt.dataset.body;
                        }
                    });
                </script>
            </div>

            {{-- ملاحظة داخلية --}}
            <div class="card">
                <h2 class="card-title">ملاحظة داخلية</h2>
                <form action="{{ route('agent.tickets.note', $ticket) }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <textarea name="body" rows="3" class="form-control" placeholder="ملاحظة للفريق فقط — لا يراها العميل" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline">حفظ الملاحظة</button>
                </form>
            </div>
        </div>

        <div>
            {{-- الحالة والإسناد --}}
            <div class="card">
                <h2 class="card-title">الحالة والإسناد</h2>
                <p>
                    <span class="badge badge-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                    <span class="badge badge-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span>
                </p>
                <form action="{{ route('agent.tickets.status', $ticket) }}" method="POST" class="form-group">
                    @csrf
                    <label class="form-label" for="status">تغيير الحالة</label>
                    <div style="display:flex; gap:8px;">
                        <select id="status" name="status" class="form-control">
                            @foreach($allowedStatuses as $status)
                                <option value="{{ $status }}">{{ \App\Models\Ticket::STATUS_LABELS[$status] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary">تحديث</button>
                    </div>
                    @if(empty($allowedStatuses))
                        <div class="form-hint">لا توجد انتقالات متاحة من هذه الحالة إلا إعادة الفتح عند الحل/الإغلاق.</div>
                    @endif
                </form>
                <form action="{{ route('agent.tickets.assign', $ticket) }}" method="POST" class="form-group">
                    @csrf
                    <label class="form-label" for="agent_id">إسناد إلى وكيل (قسم {{ $ticket->department->name }})</label>
                    <div style="display:flex; gap:8px;">
                        <select id="agent_id" name="agent_id" class="form-control">
                            @foreach($agents as $agent)
                                <option value="{{ $agent->id }}" {{ $ticket->agent_id === $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary">إسناد</button>
                    </div>
                </form>
                <p class="ticket-meta">الوكيل الحالي: {{ $ticket->agent?->name ?? 'بدون وكيل' }}</p>
            </div>

            {{-- مواعيد SLA --}}
            <div class="card">
                <h2 class="card-title">اتفاقية مستوى الخدمة (SLA)</h2>
                <p class="ticket-meta">موعد أول استجابة: {{ $ticket->first_response_due_at?->format('Y-m-d H:i') ?? '—' }}</p>
                <p class="ticket-meta">موعد الحل: {{ $ticket->resolution_due_at?->format('Y-m-d H:i') ?? '—' }}</p>
                <p class="ticket-meta">أول استجابة فعلية: {{ $ticket->first_response_at?->format('Y-m-d H:i') ?? 'لم تتم بعد' }}</p>
                @if($ticket->sla_first_response_breached)
                    <p><span class="badge badge-danger">تم تجاوز موعد أول استجابة</span></p>
                @endif
                @if($ticket->sla_resolution_breached)
                    <p><span class="badge badge-danger">تم تجاوز موعد الحل</span></p>
                @endif
                @if($ticket->isOverdue())
                    <p><span class="badge badge-danger">متأخرة</span></p>
                @endif
                @if($ticket->resolved_at)
                    <p class="ticket-meta">تم حلّها: {{ $ticket->resolved_at->format('Y-m-d H:i') }}</p>
                @endif
                @if($ticket->closed_at)
                    <p class="ticket-meta">أُغلقت: {{ $ticket->closed_at->format('Y-m-d H:i') }}</p>
                @endif
            </div>

            {{-- تقييم رضا العميل --}}
            @if($ticket->csat_rating)
                <div class="card">
                    <h2 class="card-title">تقييم رضا العميل (CSAT)</h2>
                    <p style="font-size:28px; color:var(--navy); font-weight:800;">
                        {{ str_repeat('★', $ticket->csat_rating) }}{{ str_repeat('☆', 5 - $ticket->csat_rating) }}
                        <span style="font-size:16px;">{{ $ticket->csat_rating }} / 5</span>
                    </p>
                    @if($ticket->csat_comment)
                        <p>{{ $ticket->csat_comment }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection
