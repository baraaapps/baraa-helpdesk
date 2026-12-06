@extends('layouts.app')

@section('title', 'قاعدة المعرفة')

@section('content')
    <section class="hero" style="margin: 0 -20px; border-radius: 0 0 20px 20px;">
        <div class="container">
            <h1>قاعدة المعرفة</h1>
            <p>ابحث عن إجابة فورية في أدلة وشروحات براعة دعم.</p>
            <form action="{{ route('kb.search') }}" method="GET" class="kb-search">
                <input type="text" name="q" placeholder="ابحث عن حل لمشكلتك… مثال: تغيير كلمة المرور" value="{{ request('q') }}">
                <button type="submit" class="btn btn-primary">بحث</button>
            </form>
        </div>
    </section>

    <h2 style="margin: 32px 0 16px;">التصنيفات</h2>
    @if($categories->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">📚</div>
            <p>لا توجد تصنيفات في قاعدة المعرفة بعد.</p>
        </div>
    @else
        <div class="kb-grid">
            @foreach($categories as $category)
                <a href="{{ route('kb.category', $category->slug) }}" class="kb-card">
                    <h3>{{ $category->name }}</h3>
                    @if($category->description)
                        <p>{{ $category->description }}</p>
                    @endif
                    <span class="badge badge-teal">{{ $category->published_articles_count }} مقال</span>
                </a>
            @endforeach
        </div>
    @endif

    <h2 style="margin: 36px 0 16px;">المقالات الأكثر مشاهدة</h2>
    @if($popular->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">📄</div>
            <p>لا توجد مقالات منشورة بعد.</p>
        </div>
    @else
        <div class="kb-list">
            @foreach($popular as $article)
                <a href="{{ route('kb.article', $article->slug) }}" class="kb-list-item">
                    <div>
                        <strong>{{ $article->title }}</strong>
                        <p>{{ $article->excerpt }}</p>
                    </div>
                    <span class="kb-views">👁 {{ $article->views_count }} مشاهدة</span>
                </a>
            @endforeach
        </div>
    @endif
@endsection
