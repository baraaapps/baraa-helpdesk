@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <nav class="kb-breadcrumb">
        <a href="{{ route('kb.index') }}">قاعدة المعرفة</a>
        <span>←</span>
        <a href="{{ route('kb.category', $article->category->slug) }}">{{ $article->category->name }}</a>
    </nav>

    <article class="card kb-article">
        <h1>{{ $article->title }}</h1>
        <p class="kb-meta">
            👁 {{ $article->views_count }} مشاهدة
            · آخر تحديث {{ $article->updated_at->format('Y-m-d') }}
            @if($article->author)
                · بواسطة {{ $article->author->name }}
            @endif
        </p>

        <div class="kb-body">
            {!! $article->body !!}
        </div>

        <hr>

        <div class="kb-vote">
            <p><strong>هل كان هذا المقال مفيداً؟</strong></p>
            <div class="kb-vote-actions">
                <form action="{{ route('kb.vote', $article) }}" method="POST">
                    @csrf
                    <input type="hidden" name="helpful" value="1">
                    <button type="submit" class="btn btn-primary">👍 نعم، مفيد ({{ $article->helpful_count }})</button>
                </form>
                <form action="{{ route('kb.vote', $article) }}" method="POST">
                    @csrf
                    <input type="hidden" name="helpful" value="0">
                    <button type="submit" class="btn btn-ghost">👎 لا، غير مفيد ({{ $article->not_helpful_count }})</button>
                </form>
            </div>
            @if(($article->helpful_count + $article->not_helpful_count) > 0)
                <p class="kb-vote-stats">{{ $article->helpfulPercent() }}% من القرّاء وجدوا هذا المقال مفيداً.</p>
            @endif
        </div>
    </article>

    @if($related->isNotEmpty())
        <h2 style="margin: 32px 0 16px;">مقالات ذات صلة</h2>
        <div class="kb-list">
            @foreach($related as $rel)
                <a href="{{ route('kb.article', $rel->slug) }}" class="kb-list-item">
                    <div>
                        <strong>{{ $rel->title }}</strong>
                        <p>{{ $rel->excerpt }}</p>
                    </div>
                    <span class="kb-views">👁 {{ $rel->views_count }} مشاهدة</span>
                </a>
            @endforeach
        </div>
    @endif
@endsection
