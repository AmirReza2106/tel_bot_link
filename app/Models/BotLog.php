<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'telegram_id',
        'telegram_user_id',
        'event_type',
        'payload',
        'metadata',
        'message',
        'ip_address',
        'update_id',
        'created_at',
    ];

    protected $casts = [
        'payload'    => 'array',
        'metadata'   => 'array',
        'created_at' => 'datetime',
    ];

    // ─── Boot ─────────────────────────────────────────────────────────────────

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = now();
        });
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class, 'telegram_user_id');
    }

    // ─── Static Helper ────────────────────────────────────────────────────────

    /**
     * ثبت سریع لاگ
     */
    public static function record(
        int    $telegramId,
        string $eventType,
        ?int   $userId = null,
        array  $payload = [],
        array  $metadata = [],
        ?string $message = null,
        ?string $ip = null,
        ?int   $updateId = null
    ): self {
        return static::create([
            'telegram_id'      => $telegramId,
            'telegram_user_id' => $userId,
            'event_type'       => $eventType,
            'payload'          => empty($payload)  ? null : $payload,
            'metadata'         => empty($metadata) ? null : $metadata,
            'message'          => $message,
            'ip_address'       => $ip,
            'update_id'        => $updateId,
        ]);
    }
}
