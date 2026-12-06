@extends('layouts.admin')

@section('title', 'الإعدادات')

@section('content')
    <div class="page-head">
        <div>
            <h1>الإعدادات</h1>
            <p>إعدادات النظام العامة واتفاقية مستوى الخدمة (SLA) وساعات العمل.</p>
        </div>
    </div>

    <div class="card">
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            @foreach($keys as $key => $label)
                <div class="form-group">
                    <label class="form-label" for="setting-{{ $key }}">{{ $label }}</label>
                    <input type="text" name="{{ $key }}" id="setting-{{ $key }}" class="form-control"
                           value="{{ old($key, $settings[$key] ?? '') }}" dir="{{ str_contains($key, 'email') || str_contains($key, 'working') ? 'ltr' : 'rtl' }}" style="{{ str_contains($key, 'email') || str_contains($key, 'working') ? 'text-align:left;' : '' }}">
                </div>
            @endforeach
            <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
        </form>
    </div>
@endsection
