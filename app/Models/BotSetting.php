<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BotSetting extends Model
{
    protected $fillable = ['key', 'value', 'description', 'type'];

    private const CACHE_TTL    = 3600;         // 1 ساعت
    private const CACHE_PREFIX = 'bot_setting:';

    // ─── Static Helpers ────────────────────────────────────────────────────

    /**
     * دریافت مقدار با Cache خودکار
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        return Cache::remember(
            self::CACHE_PREFIX . $key,
            self::CACHE_TTL,
            fn() => static::where('key', $key)->value('value') ?? $default
        );
    }
}
