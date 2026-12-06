@extends('layouts.app')

@section('title', 'الرئيسية')

@section('content')
    <section class="hero" style="margin: 0 -20px; border-radius: 0 0 20px 20px;">
        <div class="container">
            <h1>كيف نقدر نساعدك؟</h1>
            <p>ابحث في قاعدة المعرفة عن إجابة فورية، أو افتح تذكرة دعم وسيرد عليك فريقنا في أقرب وقت.</p>

            <form action="{{ url('/kb/search') }}" method="GET" class="kb-search">
                <input type="text" name="q" placeholder="ابحث عن حل لمشكلتك… مثال: تغيير كلمة المرور" value="{{ request('q') }}">
                <button type="submit" class="btn btn-primary">بحث</button>
            </form>

            <div class="hero-actions">
                @auth
                    @if(auth()->user()->isCustomer())
                        <a href="{{ url('/portal/tickets/create') }}" class="btn btn-primary">✉️ إنشاء تذكرة جديدة</a>
                        <a href="{{ url('/portal') }}" class="btn btn-outline">تذاكري</a>
                    @else
                        <a href="{{ url('/agent') }}" class="btn btn-primary">لوحة التحكم</a>
                    @endif
                @else
                    <a href="{{ route('register') }}" class="btn btn-primary">✉️ إنشاء تذكرة</a>
                    <a href="{{ route('login') }}" class="btn btn-outline">تسجيل الدخول</a>
                @endauth
            </div>
        </div>
    </section>

    <section class="features">
        <div class="feature-card">
            <div class="feature-icon">📚</div>
            <h3>قاعدة المعرفة</h3>
            <p>أدلة وشروحات مبسطة لأكثر الأسئلة شيوعاً، متاحة على مدار الساعة.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🎫</div>
            <h3>تذاكر الدعم</h3>
            <p>افتح تذكرة وتابع حالتها والردود عليها لحظة بلحظة من حسابك.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">⏱️</div>
            <h3>اتفاقية مستوى الخدمة</h3>
            <p>نلتزم بأوقات استجابة وحل واضحة حسب أولوية طلبك.</p>
        </div>
    </section>

    <section class="card" style="text-align:center;">
        <h2 class="card-title">تحتاج مساعدة عاجلة؟</h2>
        <p class="card-subtitle">فريق الدعم متاح من الأحد إلى الخميس، 9 صباحاً حتى 6 مساءً.</p>
        <p style="margin-top:14px;">
            <a href="{{ url('/kb') }}" class="btn btn-ghost">تصفح قاعدة المعرفة</a>
        </p>
    </section>
@endsection
