@extends('layouts.auth')

@section('title', 'إنشاء حساب')

@section('content')
    <form action="{{ route('register.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label class="form-label" for="name">الاسم الكامل</label>
            <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required autofocus placeholder="مثال: محمد أحمد">
            @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="email">البريد الإلكتروني</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required placeholder="name@example.com">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="password">كلمة المرور</label>
            <input type="password" name="password" id="password" class="form-control" required placeholder="8 أحرف على الأقل">
            @error('password')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="password_confirmation">تأكيد كلمة المرور</label>
            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required placeholder="أعد كتابة كلمة المرور">
        </div>
        <button type="submit" class="btn btn-primary btn-block">إنشاء الحساب</button>
    </form>

    <div class="auth-footer">
        لديك حساب بالفعل؟ <a href="{{ route('login') }}">تسجيل الدخول</a>
    </div>
@endsection
