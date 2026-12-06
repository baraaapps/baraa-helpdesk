@extends('layouts.admin')

@section('title', 'التقارير')

@section('content')
    <div class="page-head">
        <div>
            <h1>التقارير</h1>
            <p>مؤشرات أداء الدعم الفني: حجم التذاكر، زمن الاستجابة والحل، الالتزام باتفاقية مستوى الخدمة، ورضا العملاء.</p>
        </div>
    </div>

    @php
        $statusLabels = ['open' => 'مفتوحة', 'in_progress' => 'قيد المعالجة', 'waiting' => 'بانتظار العميل', 'on_hold' => 'معلّقة', 'resolved' => 'تم حلّها', 'closed' => 'مغلقة'];
        $priorityLabels = ['low' => 'منخفضة', 'normal' => 'عادية', 'high' => 'عالية', 'urgent' => 'عاجلة'];
    @endphp

    {{-- بطاقات المؤشرات --}}
    <div class="stats-grid" style="margin-bottom:24px;">
        <div class="stat-card"><div class="stat-num">{{ $total }}</div><div class="stat-label">إجمالي التذاكر</div></div>
        <div class="stat-card"><div class="stat-num">{{ $open }}</div><div class="stat-label">تذاكر مفتوحة</div></div>
        <div class="stat-card"><div class="stat-num">{{ $resolved }}</div><div class="stat-label">تذاكر محلولة/مغلقة</div></div>
        <div class="stat-card"><div class="stat-num">{{ $avgFirstResponse !== null ? number_format($avgFirstResponse, 0).' د' : '—' }}</div><div class="stat-label">متوسط أول استجابة</div></div>
        <div class="stat-card"><div class="stat-num">{{ $avgResolution !== null ? number_format($avgResolution, 0).' د' : '—' }}</div><div class="stat-label">متوسط زمن الحل</div></div>
        <div class="stat-card"><div class="stat-num">{{ number_format($slaCompliance, 0) }}%</div><div class="stat-label">الالتزام باتفاقية SLA</div></div>
        <div class="stat-card"><div class="stat-num">{{ $csatAverage !== null ? number_format($csatAverage, 2).' / 5' : '—' }}</div><div class="stat-label">متوسط رضا العملاء (CSAT)</div></div>
        <div class="stat-card"><div class="stat-num">{{ number_format($csatResponseRate, 0) }}%</div><div class="stat-label">نسبة الاستجابة لتقييم CSAT</div></div>
    </div>

    {{-- الاتجاه اليومي آخر 14 يوماً (أشرطة خادم بدون مكتبات JS) --}}
    <div class="card" style="margin-bottom:24px;">
        <h2 class="card-title">التذاكر المنشأة — آخر 14 يوماً</h2>
        <p class="card-subtitle">عدد التذاكر الجديدة في كل يوم.</p>
        <div class="report-bars">
            @php $maxTrend = max($trend) > 0 ? max($trend) : 1; @endphp
            @foreach($trend as $day => $count)
                <div class="report-bar-col">
                    <div class="report-bar-value">{{ $count }}</div>
                    <div class="report-bar" style="height: {{ max(4, round($count / $maxTrend * 120)) }}px;" title="{{ $day }}: {{ $count }} تذكرة"></div>
                    <div class="report-bar-label">{{ \Carbon\Carbon::parse($day)->format('m/d') }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:24px;" class="report-grid-2">
        {{-- حسب الحالة --}}
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:18px 20px 0;"><h2 class="card-title">التذاكر حسب الحالة</h2></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>الحالة</th><th>العدد</th><th>النسبة</th></tr></thead>
                <tbody>
                    @foreach($byStatus as $status => $count)
                        <tr>
                            <td><span class="badge badge-{{ $status }}">{{ $statusLabels[$status] ?? $status }}</span></td>
                            <td>{{ $count }}</td>
                            <td>{{ $total > 0 ? number_format($count / $total * 100, 1).'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>

        {{-- حسب الأولوية --}}
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:18px 20px 0;"><h2 class="card-title">التذاكر حسب الأولوية</h2></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>الأولوية</th><th>العدد</th><th>النسبة</th></tr></thead>
                <tbody>
                    @foreach($byPriority as $priority => $count)
                        <tr>
                            <td><span class="badge badge-{{ $priority }}">{{ $priorityLabels[$priority] ?? $priority }}</span></td>
                            <td>{{ $count }}</td>
                            <td>{{ $total > 0 ? number_format($count / $total * 100, 1).'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:24px;" class="report-grid-2">
        {{-- حسب التصنيف --}}
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:18px 20px 0;"><h2 class="card-title">التذاكر حسب التصنيف</h2></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>التصنيف</th><th>العدد</th></tr></thead>
                <tbody>
                    @forelse($byCategory as $name => $count)
                        <tr><td>{{ $name }}</td><td>{{ $count }}</td></tr>
                    @empty
                        <tr><td colspan="2">لا توجد تصنيفات بعد.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </div>

        {{-- توزيع CSAT --}}
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:18px 20px 0;"><h2 class="card-title">توزيع تقييمات رضا العملاء</h2></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>التقييم</th><th>العدد</th></tr></thead>
                <tbody>
                    @foreach($csatDistribution as $rating => $count)
                        <tr><td>{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }} ({{ $rating }})</td><td>{{ $count }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
    </div>

    {{-- التذاكر لكل وكيل --}}
    <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding:18px 20px 0;"><h2 class="card-title">التذاكر لكل وكيل</h2></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>الوكيل</th><th>الإجمالي</th><th>المفتوحة</th><th>المحلولة/المغلقة</th></tr></thead>
            <tbody>
                @foreach($perAgent as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['total'] }}</td>
                        <td>{{ $row['open'] }}</td>
                        <td>{{ $row['resolved'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </div>
@endsection
