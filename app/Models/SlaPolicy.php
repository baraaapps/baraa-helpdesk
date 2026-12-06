<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    use HasFactory;

    protected $fillable = ['priority', 'first_response_minutes', 'resolution_minutes'];

    protected function casts(): array
    {
        return [
            'first_response_minutes' => 'integer',
            'resolution_minutes' => 'integer',
        ];
    }

    /** الأولويات المعتمدة بالترتيب من الأقل إلى الأعلى إلحاحاً. */
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /** القيم الافتراضية (بالدقائق) — مطابقة لقيم إعدادات settings. */
    public const DEFAULTS = [
        'low' => ['first_response' => 480, 'resolution' => 4320],
        'normal' => ['first_response' => 240, 'resolution' => 1440],
        'high' => ['first_response' => 60, 'resolution' => 480],
        'urgent' => ['first_response' => 30, 'resolution' => 240],
    ];

    public static function forPriority(string $priority): ?static
    {
        return static::query()->where('priority', $priority)->first();
    }
}
