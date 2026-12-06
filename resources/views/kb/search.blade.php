@extends('layouts.app')

@section('title', 'نتائج البحث: '.$q)

@section('content')
    <div class="page-head">
        <h1>نتائج البحث عن «{{ $q }}»</h1>
        <p>{{ $articles->count() }} نتيجة</p>
    </div>

    <form action="{{ route('kb.search') }}" method="GET" class="kb-search kb-search--page">
        <input type="text" name="q" placeholder="ابحث في قاعدة المعرفة…" value="{{ $q }}">
        <button type="submit" class="btn btn-primary">بحث</button>
    </form>

    @if($articles->isEmpty())
        <div class="empty-state">
            <div class="empty-icon">🔍</div>
            <p>لم نعثر على مقالات تطابق «{{ $q }}».</p>
            <p>جرّب كلمات مختلفة، أو <a href="{{ route('portal.tickets.create') }}">افتح تذكرة دعم</a> وسيرد عليك فريقنا.</p>
        </div>
    @else
        <div class="kb-list">
            @foreach($articles as $article)
                <a href="{{ route('kb.article', $article->slug) }}" class="kb-list-item">
                    <div>
                        <strong>{{ $article->title }}</strong>
                        <p>{{ $article->excerpt }}</p>
                        <span class="badge badge-teal">{{ $article->category?->name }}</span>
                    </div>
                    <span class="kb-views">👁 {{ $article->views_count }} مشاهدة</span>
                </a>
            @endforeach
        </div>
    @endif

    <p style="margin-top: 24px;"><a href="{{ route('kb.index') }}">← العودة إلى قاعدة المعرفة</a></p>
@endsection
