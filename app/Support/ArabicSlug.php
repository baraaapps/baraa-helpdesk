<?php

namespace App\Support;

/**
 * توليد سلاج يحافظ على الحروف العربية (والأرقام والواصلات)،
 * بدل Str::slug الذي يحذف الحروف العربية بالكامل.
 */
class ArabicSlug
{
    public static function make(string $text): string
    {
        $text = trim(mb_strtolower($text));

        // المسافات والمسافات البيضاء ← واصلة واحدة
        $text = preg_replace('/\s+/u', '-', $text) ?? '';

        // إبقاء الحروف (عربية وغيرها) والأرقام والواصلات فقط
        $text = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $text) ?? '';

        // دمج الواصلات المتكررة وإزالة الواصلات من الطرفين
        $text = preg_replace('/-+/u', '-', $text) ?? '';

        return trim($text, '-');
    }

    /** سلاج فريد داخل جدول معيّن؛ يضيف ‎-2، ‎-3… عند التعارض. */
    public static function unique(string $text, string $modelClass, ?int $ignoreId = null): string
    {
        $base = static::make($text);
        if ($base === '') {
            $base = 'article';
        }

        $slug = $base;
        $i = 2;
        while (static::slugExists($slug, $modelClass, $ignoreId)) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    protected static function slugExists(string $slug, string $modelClass, ?int $ignoreId): bool
    {
        $query = $modelClass::where('slug', $slug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
