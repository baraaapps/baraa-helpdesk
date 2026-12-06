<?php

namespace Tests\Feature;

use App\Models\KbArticle;
use App\Models\KbCategory;
use Database\Seeders\KbSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KbTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // مستخدمو W1 أولاً حتى تُزرع أصوات المقالات لمستخدمين حقيقيين مميزين
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(KbSeeder::class);
    }

    public function test_kb_index_returns_200_with_categories_and_popular(): void
    {
        $response = $this->get('/kb');

        $response->assertOk();
        $response->assertSee('قاعدة المعرفة');
        $response->assertSee('البدء السريع');
        $response->assertSee('الفوترة والاشتراكات');
        $response->assertSee('لا أستطيع تسجيل الدخول');
    }

    public function test_kb_search_returns_200_and_matches(): void
    {
        $response = $this->get('/kb/search?q='.urlencode('كلمة المرور'));

        $response->assertOk();
        $response->assertSee('تغيير كلمة المرور');
        $response->assertSee('استعادة حسابك');
    }

    public function test_kb_search_without_query_redirects_to_index(): void
    {
        $this->get('/kb/search')->assertRedirect(route('kb.index'));
    }

    public function test_kb_category_page_returns_200(): void
    {
        $response = $this->get('/kb/'.urlencode('الحساب-والأمان'));

        $response->assertOk();
        $response->assertSee('الحساب والأمان');
        $response->assertSee('تغيير كلمة المرور');
        $response->assertDontSee('كيف تغيّر خطة الاشتراك');
    }

    public function test_kb_category_unknown_slug_404(): void
    {
        $this->get('/kb/تصنيف-غير-موجود')->assertNotFound();
    }

    public function test_kb_article_page_returns_200_and_increments_views(): void
    {
        $article = KbArticle::where('slug', 'لا-أستطيع-تسجيل-الدخول-خطوات-الحل')->firstOrFail();
        $before = $article->views_count;

        $response = $this->get('/kb/article/'.$article->slug);

        $response->assertOk();
        $response->assertSee('لا أستطيع تسجيل الدخول');
        $response->assertSee('هل كان هذا المقال مفيداً؟');
        $this->assertSame($before + 1, $article->fresh()->views_count);
    }

    public function test_kb_article_unpublished_404(): void
    {
        $article = KbArticle::firstOrFail();
        $article->update(['is_published' => false]);

        $this->get('/kb/article/'.$article->slug)->assertNotFound();
    }

    public function test_kb_vote_once_per_user(): void
    {
        $article = KbArticle::where('slug', 'كيف-تغيّر-خطة-الاشتراك')->firstOrFail();
        $before = $article->helpful_count;

        $this->post(route('kb.vote', $article), ['helpful' => '1'])
            ->assertRedirect(route('kb.article', $article->slug));
        $this->post(route('kb.vote', $article), ['helpful' => '1'])
            ->assertRedirect(route('kb.article', $article->slug));

        $this->assertSame($before + 1, $article->fresh()->helpful_count);
    }

    public function test_kb_vote_requires_helpful_field(): void
    {
        $article = KbArticle::firstOrFail();

        $this->post(route('kb.vote', $article), [])->assertSessionHasErrors('helpful');
    }

    public function test_seeder_creates_four_categories_and_ten_articles(): void
    {
        $this->assertDatabaseCount('kb_categories', 4);
        $this->assertDatabaseCount('kb_articles', 10);
        $this->assertTrue(KbArticle::published()->count() === 10);
        $this->assertTrue(KbCategory::where('slug', 'البدء-السريع')->exists());
        $this->assertDatabaseCount('kb_votes', 10);
    }
}
