<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'براعة دعم') — براعة دعم</title>
    <link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}">
</head>
<body>
    <header class="topnav">
        <div class="topnav-inner">
            <a href="{{ url('/') }}" class="brand">
                <span class="brand-mark">ب</span>
                براعة دعم
            </a>
            <nav class="topnav-links">
                <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">الرئيسية</a>
                <a href="{{ url('/kb') }}" class="{{ request()->is('kb*') ? 'active' : '' }}">قاعدة المعرفة</a>
                @auth
                    @if(auth()->user()->isCustomer())
                        <a href="{{ url('/portal') }}" class="{{ request()->is('portal*') ? 'active' : '' }}">تذاكري</a>
                    @else
                        <a href="{{ url('/agent') }}" class="{{ request()->is('agent*') ? 'active' : '' }}">لوحة التحكم</a>
                    @endif
                @endauth
            </nav>
            <div class="topnav-actions">
                @auth
                    <a href="{{ url('/agent/notifications') }}" class="bell" title="التنبيهات">
                        🔔
                        @if(($unreadNotificationsCount ?? 0) > 0)
                            <span class="bell-count">{{ $unreadNotificationsCount }}</span>
                        @endif
                    </a>
                    <span class="user-chip">
                        <span class="avatar" style="background: {{ auth()->user()->avatar_color ?? '#14b8a6' }}">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                        {{ auth()->user()->name }}
                    </span>
                    <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">تسجيل الخروج</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-sm">تسجيل الدخول</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">إنشاء حساب</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success" style="margin-top:20px;">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" style="margin-top:20px;">{{ session('error') }}</div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="footer">
        <strong>براعة دعم</strong> — نظام الدعم الفني والتذاكر من شركة براعة للتقنية
    </footer>
</body>
</html>
