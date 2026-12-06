<?php

namespace App\Services;

use App\Models\KbArticle;
use App\Models\KbVote;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class KbService
{
    /**
     * بحث في المقالات المنشورة فقط (العنوان والنص)، مرتبة بالأكثر مشاهدة.
     */
    public function search(string $q): Collection
    {
        $q = trim($q);

        if ($q === '') {
            return new Collection;
        }

        return KbArticle::published()
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', '%'.$q.'%')
                    ->orWhere('body', 'like', '%'.$q.'%');
            })
            ->orderByDesc('views_count')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * اقتراح أهم 3 مقالات منشورة لتذكرة ما، بمطابقة الكلمات المفتاحية
     * في الموضوع والنص مع عناوين المقالات ونصوصها.
     */
    public function suggestForTicket(string $subject, string $body): Collection
    {
        $keywords = $this->keywords($subject.' '.$body);

        if (empty($keywords)) {
            return new Collection;
        }

        $articles = KbArticle::published()
            ->where(function ($query) use ($keywords) {
                foreach ($keywords as $word) {
                    $query->orWhere('title', 'like', '%'.$word.'%')
                        ->orWhere('body', 'like', '%'.$word.'%');
                }
            })
            ->get();

        $scored = $articles->map(function (KbArticle $article) use ($keywords) {
            $haystack = $article->title.' '.$article->body;
            $score = 0;
            foreach ($keywords as $word) {
                // مطابقة في العنوان أثقل من المطابقة في النص
                $score += mb_substr_count($article->title, $word) * 3;
                $score += mb_substr_count($haystack, $word);
            }

            return ['article' => $article, 'score' => $score];
        })->filter(fn ($row) => $row['score'] > 0)
            ->sortByDesc('score')
            ->values();

        return new Collection($scored->take(3)->pluck('article')->all());
    }

    /**
     * تصويت على مقال: صوت واحد لكل مستخدم مسجّل، أو لكل IP للضيف.
     * تكرار نفس التصويت لا يغيّر شيئاً؛ تغيير التصويت يقلب العدّادات.
     */
    public function vote(KbArticle $article, bool $helpful, $userId, $ip): KbVote
    {
        return DB::transaction(function () use ($article, $helpful, $userId, $ip) {
            $existing = KbVote::where('kb_article_id', $article->id)
                ->when($userId, fn ($q) => $q->where('user_id', $userId),
                    fn ($q) => $q->whereNull('user_id')->where('ip', $ip))
                ->first();

            if ($existing) {
                if ($existing->helpful === $helpful) {
                    return $existing; // نفس التصويت — لا تغيير
                }

                // قلب التصويت: أنقص من العدّاد القديم وزد في الجديد
                if ($existing->helpful) {
                    $article->decrement('helpful_count');
                    $article->increment('not_helpful_count');
                } else {
                    $article->decrement('not_helpful_count');
                    $article->increment('helpful_count');
                }

                $existing->update(['helpful' => $helpful]);

                return $existing->fresh();
            }

            $vote = KbVote::create([
                'kb_article_id' => $article->id,
                'user_id' => $userId,
                'ip' => $ip,
                'helpful' => $helpful,
            ]);

            $helpful ? $article->increment('helpful_count') : $article->increment('not_helpful_count');

            return $vote;
        });
    }

    /** استخراج الكلمات المفتاحية (≥ 3 أحرف، بدون كلمات التوقف الشائعة). */
    protected function keywords(string $text): array
    {
        $stopwords = [
            'التي', 'الذي', 'الذين', 'هذا', 'هذه', 'ذلك', 'تلك', 'هناك', 'عند', 'عندي',
            'أريد', 'اريد', 'أحتاج', 'احتاج', 'لدي', 'لدينا', 'كيف', 'ماذا', 'لماذا',
            'متى', 'أين', 'هل', 'من', 'إلى', 'على', 'في', 'مع', 'بعد', 'قبل', 'عندما',
            'لكن', 'لأن', 'كما', 'ثم', 'أو', 'و', 'لا', 'ما', 'قد', 'تم', 'يتم',
            'مشكلة', 'مشكلتي', 'لدي', 'عندي', 'من', 'فضلك', 'شكرا', 'شكراً',
        ];

        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? '';
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $keywords = [];
        foreach ($words as $word) {
            $word = trim($word);
            if (mb_strlen($word) < 3 || in_array($word, $stopwords, true)) {
                continue;
            }
            $keywords[$word] = true;
        }

        return array_keys($keywords);
    }
}
