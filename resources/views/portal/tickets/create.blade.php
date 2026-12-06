@extends('layouts.app')

@section('title', 'إنشاء تذكرة جديدة')

@section('content')
    <div class="page-head">
        <h1>إنشاء تذكرة جديدة</h1>
        <p>صف مشكلتك بالتفصيل وسيرد عليك فريق الدعم في أقرب وقت.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul style="margin: 0; padding-right: 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($suggestions->isNotEmpty())
        <div class="card kb-suggest">
            <h3 class="card-title">💡 قد تجد إجابتك في هذه المقالات</h3>
            <p class="card-subtitle">بناءً على موضوع تذكرتك، هذه المقالات قد تحل مشكلتك فوراً:</p>
            <div class="kb-list" style="margin-top: 14px;">
                @foreach($suggestions as $article)
                    <a href="{{ route('kb.article', $article->slug) }}" target="_blank" class="kb-list-item">
                        <div>
                            <strong>{{ $article->title }}</strong>
                            <p>{{ $article->excerpt }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card">
        <form action="{{ route('portal.tickets.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="subject">الموضوع *</label>
                <input type="text" id="subject" name="subject" class="form-control"
                       value="{{ old('subject', $subject) }}" required maxlength="255"
                       placeholder="مثال: لا أستطيع تسجيل الدخول إلى حسابي">
                <small style="color: var(--muted);">
                    اكتب الموضوع ثم
                    <a href="#" onclick="event.preventDefault(); const s = document.getElementById('subject').value.trim(); if (s) { window.location.href = '{{ route('portal.tickets.create') }}?subject=' + encodeURIComponent(s); }">اضغط هنا لعرض مقالات مقترحة</a>
                    قبل إرسال التذكرة.
                </small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">التصنيف *</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">— اختر التصنيف —</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="priority">الأولوية *</label>
                    <select id="priority" name="priority" class="form-select" required>
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>منخفضة</option>
                        <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>عادية</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>عالية</option>
                        <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>عاجلة</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="body">تفاصيل المشكلة *</label>
                <textarea id="body" name="body" class="form-control" rows="7" required minlength="10"
                          placeholder="اشرح المشكلة بالتفصيل: متى بدأت؟ ما الخطوات التي جرّبتها؟ هل تظهر رسالة خطأ؟">{{ old('body') }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">إرسال التذكرة</button>
            <a href="{{ route('portal.index') }}" class="btn btn-ghost">إلغاء</a>
        </form>
    </div>
@endsection
