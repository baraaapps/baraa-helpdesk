<?php

namespace App\Http\Controllers;

use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Services\KbService;
use Illuminate\Http\Request;

class KbController extends Controller
{
    public function __construct(protected KbService $kb) {}

    /** الصفحة الرئيسية لقاعدة المعرفة: التصنيفات + المقالات الأكثر مشاهدة. */
    public function index()
    {
        $categories = KbCategory::withCount(['publishedArticles'])
            ->orderBy('sort_order')
            ->get();

        $popular = KbArticle::published()
            ->orderByDesc('views_count')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('kb.index', compact('categories', 'popular'));
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return redirect()->route('kb.index');
        }

        $articles = $this->kb->search($q);

        return view('kb.search', compact('articles', 'q'));
    }

    public function category(string $slug)
    {
        $category = KbCategory::where('slug', $slug)->firstOrFail();

        $articles = $category->publishedArticles()
            ->orderByDesc('views_count')
            ->orderByDesc('id')
            ->paginate(12);

        return view('kb.category', compact('category', 'articles'));
    }

    public function article(string $slug)
    {
        $article = KbArticle::published()->where('slug', $slug)->firstOrFail();

        $article->increment('views_count');

        $related = KbArticle::published()
            ->where('kb_category_id', $article->kb_category_id)
            ->where('id', '!=', $article->id)
            ->orderByDesc('views_count')
            ->limit(4)
            ->get();

        return view('kb.article', compact('article', 'related'));
    }

    public function vote(Request $request, KbArticle $article)
    {
        $request->validate([
            'helpful' => ['required', 'in:1,0,true,false'],
        ]);

        $helpful = filter_var($request->input('helpful'), FILTER_VALIDATE_BOOLEAN);

        $this->kb->vote(
            $article,
            $helpful,
            $request->user()?->id,
            $request->ip()
        );

        return redirect()
            ->route('kb.article', $article->slug)
            ->with('success', 'شكراً لك! تم تسجيل تقييمك للمقال.');
    }
}
