@extends('layouts.auth')

@section('title', 'تسجيل الدخول')

@section('content')
    <form action="{{ route('login.attempt') }}" method="POST">
        @csrf
        <div class="form-group">
            <label class="form-label" for="email">البريد الإلكتروني</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="name@example.com">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="password">كلمة المرور</label>
            <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:8px;">
            <input type="checkbox" name="remember" id="remember" value="1">
            <label for="remember" style="font-size:14px;">تذكرني</label>
        </div>
        <button type="submit" class="btn btn-primary btn-block">تسجيل الدخول</button>
    </form>

    <div class="auth-footer">
        ليس لديك حساب؟ <a href="{{ route('register') }}">إنشاء حساب جديد</a>
    </div>

    <div class="auth-demo">
        <strong>حسابات تجريبية:</strong><br>
        مدير: <code>admin@baraaapps.com</code> / <code>admin123</code><br>
        وكيل: <code>agent@baraaapps.com</code> / <code>agent123</code><br>
        عميل: <code>customer@baraaapps.com</code> / <code>customer123</code>
    </div>
@endsection
