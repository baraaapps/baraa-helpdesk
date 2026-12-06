<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'لوحة التحكم') — براعة دعم</title>
    <link rel="stylesheet" href="{{ asset('css/helpdesk.css') }}">
</head>
<body>
    <div class="admin-shell">
        <aside class="sidebar">
            <a href="{{ url('/agent') }}" class="sidebar-brand">
                <span class="brand-mark">ب</span>
                <span>براعة دعم</span>
            </a>
            <nav class="sidebar-nav">
                <a href="{{ url('/agent') }}" class="{{ request()->is('agent') ? 'active' : '' }}">
                    <span class="nav-icon">📊</span><span class="nav-label">لوحة التحكم</span>
                </a>
                <a href="{{ url('/agent/tickets') }}" class="{{ request()->is('agent/tickets*') ? 'active' : '' }}">
                    <span class="nav-icon">🎫</span><span class="nav-label">التذاكر</span>
                </a>
                <a href="{{ url('/kb') }}" class="{{ request()->is('kb*') ? 'active' : '' }}">
                    <span class="nav-icon">📚</span><span class="nav-label">قاعدة المعرفة</span>
                </a>
                <a href="{{ url('/admin/users') }}" class="{{ request()->is('admin/users*') ? 'active' : '' }}">
                    <span class="nav-icon">👥</span><span class="nav-label">العملاء</span>
                </a>
                <a href="{{ url('/admin/departments') }}" class="{{ request()->is('admin/departments*') || request()->is('admin/categories*') ? 'active' : '' }}">
                    <span class="nav-icon">🏢</span><span class="nav-label">الوكلاء والأقسام</span>
                </a>
                <a href="{{ url('/agent/macros') }}" class="{{ request()->is('agent/macros*') ? 'active' : '' }}">
                    <span class="nav-icon">💬</span><span class="nav-label">الردود الجاهزة</span>
                </a>
                <a href="{{ url('/agent/reports') }}" class="{{ request()->is('agent/reports*') ? 'active' : '' }}">
                    <span class="nav-icon">📈</span><span class="nav-label">التقارير</span>
                </a>
                <a href="{{ url('/admin/settings') }}" class="{{ request()->is('admin/settings*') ? 'active' : '' }}">
                    <span class="nav-icon">⚙️</span><span class="nav-label">الإعدادات</span>
                </a>
                <a href="{{ url('/agent/notifications') }}" class="{{ request()->is('agent/notifications*') ? 'active' : '' }}">
                    <span class="nav-icon">🔔</span><span class="nav-label">التنبيهات</span>
                    @if(($unreadNotificationsCount ?? 0) > 0)
                        <span class="nav-badge">{{ $unreadNotificationsCount }}</span>
                    @endif
                </a>
                <a href="{{ url('/') }}">
                    <span class="nav-icon">🌐</span><span class="nav-label">عرض الموقع</span>
                </a>
            </nav>
            <div class="sidebar-user">
                <strong>{{ auth()->user()->name }}</strong>
                {{ auth()->user()->email }}
                <form action="{{ route('logout') }}" method="POST" style="margin-top:8px;">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm">تسجيل الخروج</button>
                </form>
            </div>
        </aside>

        <main class="admin-main">
            @if(session('success'))
                <div class="alert alert-success" style="margin-top:20px;">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" style="margin-top:20px;">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
