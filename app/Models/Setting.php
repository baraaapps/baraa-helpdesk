<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'settings.all';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * مثال التخزين المؤقت في القالب: كل الإعدادات تُقرأ مرة واحدة
     * وتُحفظ في الكاش، وأي حفظ أو حذف يلغيه فورًا فلا قيمة قديمة.
     */
    public static function allCached(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::query()->get()->mapWithKeys(fn ($row) => [$row->key => $row->value])->all(),
        );
    }

    /**
     * قراءة قيمة إعداد مع قيمة افتراضية عند غيابه.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allCached()[$key] ?? $default;
    }

    /**
     * حفظ/تحديث قيمة إعداد.
     */
    public static function set(string $key, mixed $value): static
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value],
        );
    }
}
