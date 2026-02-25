<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TelegramUser extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'telegram_id',
        'username',
        'first_name',
        'last_name',
        'language_code',
        'phone_number',
        'phone_verified_at',
        'state',
        'is_blocked',
        'last_interaction_at',
        'failed_attempts',
    ];

    protected $casts = [
        'telegram_id'         => 'integer',
        'is_blocked'          => 'boolean',
        'phone_verified_at'   => 'datetime',
        'last_interaction_at' => 'datetime',
        'failed_attempts'     => 'integer',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function logs(): HasMany
    {
        return $this->hasMany(BotLog::class, 'telegram_user_id');
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_blocked', false)->whereNull('deleted_at');
    }

    public function scopeAwaitingPhone($query)
    {
        return $query->where('state', 'awaiting_phone');
    }

    // ─── Accessors ───────────────────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function isBlocked(): bool
    {
        return $this->is_blocked === true;
    }

    public function hasPhone(): bool
    {
        return !empty($this->phone_number) && $this->phone_verified_at !== null;
    }

    public function markPhoneVerified(string $phone): void
    {
        $this->update([
            'phone_number'      => $phone,
            'phone_verified_at' => now(),
            'state'             => 'active',
            'failed_attempts'   => 0,
        ]);
    }

    /**
     * افزایش تعداد تلاش‌های ناموفق
     * بعد از ۵ بار → بلاک اتوماتیک
     */
    public function incrementFailedAttempts(): void
    {
        $this->increment('failed_attempts');

        if ($this->failed_attempts >= 5) {
            $this->update(['is_blocked' => true, 'state' => 'blocked']);
        }
    }

    public function touchInteraction(): void
    {
        $this->update(['last_interaction_at' => now()]);
    }
}
