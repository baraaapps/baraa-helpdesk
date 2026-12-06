<?php

namespace Tests\Unit;

use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\User;
use App\Services\KbService;
use App\Support\ArabicSlug;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KbServiceTest extends TestCase
{
    use RefreshDatabase;

    protected KbService $kb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kb = app(KbService::class);
    }

    protected function makeArticle(array $overrides = []): KbArticle
    {
        $category = KbCategory::first() ?? KbCategory::create([
            'name' => 'البدء السريع', 'slug' => 'البدء-السريع', 'sort_order' => 1,
        ]);

        return KbArticle::create(array_merge([
            'kb_category_id' => $category->id,
            'author_id' => null,
            'title' => 'كيف تغيّر كلمة المرور',
            'body' => '<p>شرح تغيير كلمة المرور من إعدادات الحساب.</p>',
            'is_published' => true,
            'views_count' => 0,
        ], $overrides));
    }

    public function test_arabic_slug_preserves_arabic_letters(): void
    {
        // التشكيل (الشدة) يُحذف من السلاج — مرغوب فيه
        $this->assertSame('كيف-تغير-كلمة-المرور', ArabicSlug::make('كيف تغيّر كلمة المرور'));
        $this->assertSame('دليل-2026-البدء', ArabicSlug::make('دليل 2026 البدء!'));
        $this->assertSame('hello-العالم', ArabicSlug::make('Hello العالم'));
        $this->assertSame('', ArabicSlug::make('!!!'));
    }

    public function test_article_slug_auto_generated_from_arabic_title(): void
    {
        $article = $this->makeArticle(['slug' => null, 'title' => 'استعادة حسابك إذا نسيت كلمة المرور']);

        $this->assertSame('استعادة-حسابك-إذا-نسيت-كلمة-المرور', $article->slug);
    }

    public function test_search_returns_published_only(): void
    {
        $this->makeArticle(['title' => 'تغيير كلمة المرور', 'body' => 'كلمة المرور']);
        $this->makeArticle(['title' => 'تغيير كلمة المرور السرية', 'body' => 'كلمة المرور', 'is_published' => false]);

        $results = $this->kb->search('كلمة المرور');

        $this->assertCount(1, $results);
        $this->assertSame('تغيير كلمة المرور', $results->first()->title);
    }

    public function test_search_orders_by_views_desc(): void
    {
        $this->makeArticle(['title' => 'حل مشكلة الدخول', 'body' => 'الدخول إلى الحساب', 'views_count' => 5]);
        $this->makeArticle(['title' => 'مشكلة الدخول المتكررة', 'body' => 'الدخول إلى الحساب', 'views_count' => 120]);
        $this->makeArticle(['title' => 'الدخول الآمن', 'body' => 'الدخول إلى الحساب', 'views_count' => 40]);

        $results = $this->kb->search('الدخول');

        $this->assertSame([120, 40, 5], $results->pluck('views_count')->all());
    }

    public function test_search_matches_body_and_returns_empty_for_blank_query(): void
    {
        $this->makeArticle(['title' => 'عنوان مختلف', 'body' => 'نص يحتوي كلمة فريدة زعفران']);

        $this->assertCount(1, $this->kb->search('زعفران'));
        $this->assertCount(0, $this->kb->search(''));
        $this->assertCount(0, $this->kb->search('   '));
        $this->assertCount(0, $this->kb->search('كلمة غير موجودة إطلاقاً'));
    }

    public function test_suggest_for_ticket_returns_top_three_published(): void
    {
        $this->makeArticle(['title' => 'تغيير كلمة المرور', 'body' => 'شرح كلمة المرور']);
        $this->makeArticle(['title' => 'استرداد مبلغ مدفوع', 'body' => 'طلب استرداد']);
        $this->makeArticle(['title' => 'كلمة المرور المنسية', 'body' => 'نسيت كلمة المرور', 'is_published' => false]);

        $suggestions = $this->kb->suggestForTicket('نسيت كلمة المرور ولا أستطيع الدخول', 'أحتاج تغيير كلمة المرور');

        $this->assertCount(1, $suggestions);
        $this->assertSame('تغيير كلمة المرور', $suggestions->first()->title);
    }

    public function test_vote_counts_once_per_user(): void
    {
        $article = $this->makeArticle();
        $user = User::factory()->create(['role' => 'customer']);

        $this->kb->vote($article, true, $user->id, '127.0.0.1');
        $this->kb->vote($article, true, $user->id, '127.0.0.1');
        $this->kb->vote($article, true, $user->id, '127.0.0.1');

        $article->refresh();
        $this->assertSame(1, $article->helpful_count);
        $this->assertSame(0, $article->not_helpful_count);
        $this->assertDatabaseCount('kb_votes', 1);
    }

    public function test_vote_counts_once_per_ip_for_guests(): void
    {
        $article = $this->makeArticle();

        $this->kb->vote($article, true, null, '197.1.2.3');
        $this->kb->vote($article, false, null, '197.1.2.3');

        $article->refresh();
        // تغيير التصويت يقلب العدّاد بدل إضافة صوت جديد
        $this->assertSame(0, $article->helpful_count);
        $this->assertSame(1, $article->not_helpful_count);
        $this->assertDatabaseCount('kb_votes', 1);
    }

    public function test_vote_flip_updates_counts_both_ways(): void
    {
        $article = $this->makeArticle();
        $user = User::factory()->create(['role' => 'customer']);

        $this->kb->vote($article, false, $user->id, '127.0.0.1');
        $article->refresh();
        $this->assertSame(0, $article->helpful_count);
        $this->assertSame(1, $article->not_helpful_count);

        $this->kb->vote($article, true, $user->id, '127.0.0.1');
        $article->refresh();
        $this->assertSame(1, $article->helpful_count);
        $this->assertSame(0, $article->not_helpful_count);
        $this->assertDatabaseCount('kb_votes', 1);
    }

    public function test_different_users_vote_independently(): void
    {
        $article = $this->makeArticle();
        $userA = User::factory()->create(['role' => 'customer']);
        $userB = User::factory()->create(['role' => 'customer']);

        $this->kb->vote($article, true, $userA->id, '127.0.0.1');
        $this->kb->vote($article, false, $userB->id, '127.0.0.2');

        $article->refresh();
        $this->assertSame(1, $article->helpful_count);
        $this->assertSame(1, $article->not_helpful_count);
        $this->assertDatabaseCount('kb_votes', 2);
    }
}
