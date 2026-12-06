@extends('layouts.app')

@section('title', $category->name.' — قاعدة المعرفة')

@section('content')
    <div class="page-head">
        <h1>{{ $category->name }}</h1>
        @if($category->description)
            <p>{{ $category->description }}</p>
        @endif
    </div>

    @if($articles->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">📄</div>
            <p>لا توجد مقالات منشورة في هذا التصنيف بعد.</p>
        </div>
    @else
        <div class="kb-list">
            @foreach($articles as $article)
                <a href="{{ route('kb.article', $article->slug) }}" class="kb-list-item">
                    <div>
                        <strong>{{ $article->title }}</strong>
                        <p>{{ $article->excerpt }}</p>
                    </div>
                    <span class="kb-views">👁 {{ $article->views_count }} مشاهدة</span>
                </a>
            @endforeach
        </div>

        <div style="margin-top: 20px;">{{ $articles->links() }}</div>
    @endif

    <p style="margin-top: 24px;"><a href="{{ route('kb.index') }}">← العودة إلى قاعدة المعرفة</a></p>
@endsection
