<?php

namespace App\Models;

use App\Support\ArabicSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KbCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (KbCategory $category) {
            if (empty($category->slug)) {
                $category->slug = ArabicSlug::unique($category->name, static::class);
            }
        });
    }

    public function articles(): HasMany
    {
        return $this->hasMany(KbArticle::class);
    }

    public function publishedArticles(): HasMany
    {
        return $this->hasMany(KbArticle::class)->published();
    }
}
