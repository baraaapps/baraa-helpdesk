<?php

namespace App\Models;

use App\Support\ArabicSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KbArticle extends Model
{
    use HasFactory;

    protected $fillable = [
        'kb_category_id',
        'author_id',
        'title',
        'slug',
        'body',
        'excerpt',
        'is_published',
        'views_count',
        'helpful_count',
        'not_helpful_count',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'views_count' => 'integer',
            'helpful_count' => 'integer',
            'not_helpful_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (KbArticle $article) {
            if (empty($article->slug)) {
                $article->slug = ArabicSlug::unique($article->title, static::class);
            }
            if (empty($article->excerpt)) {
                $article->excerpt = mb_substr(trim(strip_tags($article->body ?? '')), 0, 160);
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KbCategory::class, 'kb_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(KbVote::class, 'kb_article_id');
    }

    /** نسبة الإفادة (0–100) من مجموع الأصوات. */
    public function helpfulPercent(): int
    {
        $total = $this->helpful_count + $this->not_helpful_count;

        return $total === 0 ? 0 : (int) round($this->helpful_count / $total * 100);
    }
}
