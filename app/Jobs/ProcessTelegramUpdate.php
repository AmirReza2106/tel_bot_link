<?php

namespace App\Jobs;

use App\Models\BotLog;
use App\Models\BotSetting;
use App\Models\TelegramUser;
use App\Services\PhoneValidatorService;
use App\Services\TelegramMessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Keyboard\Keyboard;
use Throwable;

class ProcessTelegramUpdate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly array  $update,
        private readonly string $ipAddress
    ) {}

    // ─── Main Handler ────────────────────────────────────────────────────────

    public function handle(TelegramMessageService $telegram): void
    {
        $message  = $this->update['message'] ?? null;
        $updateId = $this->update['update_id'] ?? null;

        if (!$message) {
            return;
        }

        $chatId = $message['chat']['id'];
        $from   = $message['from'] ?? [];

        // ─── Idempotency: جلوگیری از پردازش تکراری ──────────────────────
        if ($updateId && !$this->acquireProcessingLock($updateId)) {
            return;
        }

        // ─── Rate Limiting ───────────────────────────────────────────────
        if ($this->isRateLimited($chatId)) {
            $telegram->sendMessage($chatId, '⚠️ درخواست‌های زیادی ارسال کردید. لطفاً چند دقیقه صبر کنید.');
            return;
        }

        // ─── دریافت یا ساخت کاربر ────────────────────────────────────────
        $user = $this->findOrCreateUser($from, $chatId);

        $user->touchInteraction();

        // ─── مسیریابی بر اساس نوع پیام ──────────────────────────────────
        if (isset($message['contact'])) {
            $this->handleContact($telegram, $user, $message, $updateId);
        } elseif (isset($message['text'])) {
            $this->handleText($telegram, $user, $message, $updateId);
        } else {
            BotLog::record($chatId, 'unknown_message', $user->id, [], [], 'Unsupported message type', $this->ipAddress, $updateId);
            $telegram->sendMessage($chatId, '❓ این نوع پیام پشتیبانی نمی‌شود.');
        }
    }

    // ─── Text Handler ────────────────────────────────────────────────────────

    private function handleText(
        TelegramMessageService $telegram,
        TelegramUser           $user,
        array                  $message,
        ?int                   $updateId
    ): void {
        $text   = trim($message['text'] ?? '');
        $chatId = $message['chat']['id'];

        // اگر کاربر دکمه دستی را زده باشد
        if ($text === '✍️ شماره را دستی وارد کنم') {
            $user->update(['state' => 'awaiting_manual_phone']);
            $telegram->sendMessage($chatId, "⚠️ لطفاً فقط شماره موبایل خودتان را وارد کنید.");
            return;
        }

        // اگر کاربر در حالت منتظر تایپ شماره باشد و متن شبیه شماره باشد
        if ($user->state === 'awaiting_manual_phone') {
            if (PhoneValidatorService::validate($text)) {
                $this->handleManualPhone($telegram, $user, $text, $updateId);
                return;
            }

            // اگر شبیه شماره بود ولی نامعتبر
            if (preg_match('/^[\d\s\+\-\(\)]{8,15}$/', $text)) {
                $telegram->sendMessage($chatId, "شماره وارد شده نامعتبر است.");
                return;
            }
        }

        // اگر کاربر فقط شماره‌ای تایپ کرد (بدون حالت قبلی)
        if (preg_match('/^[\d\s\+\-\(\)]{8,15}$/', $text)) {
            $user->update(['state' => 'awaiting_manual_phone']);
            $telegram->sendMessage($chatId, "⚠️ شماره وارد شده نامعتبر است.\nاز دکمه های زیر برای وارد کردن شماره موبایل خود استفاده کنید: ");
            $telegram->sendPhoneRequest($chatId, null);
            return;
        }

        match (true) {
            str_starts_with($text, '/start') => $this->handleStart($telegram, $user, $chatId, $updateId),
            default                          => $this->handleUnknown($telegram, $user, $chatId, $updateId),
        };
    }

    // ─── Start Handler ───────────────────────────────────────────────────────

    private function handleStart(
        TelegramMessageService $telegram,
        TelegramUser           $user,
        int                    $chatId,
        ?int                   $updateId
    ): void {
        $welcomeText = BotSetting::getValue(
            'welcome_message',
            "سلام {name} عزیز! 👋\n\nلطفاً یکی از روش‌های زیر را انتخاب کنید:"
        );

        $welcomeText = str_replace(
            ['{name}', '\n'],
            [$user->first_name ?? 'کاربر', "\n"],
            $welcomeText
        );

        $telegram->sendPhoneRequest($chatId, $welcomeText);

        $user->update(['state' => 'awaiting_phone']);
    }

    // ─── Manual Phone Handler ────────────────────────────────────────────────

    private function handleManualPhone(
        TelegramMessageService $telegram,
        TelegramUser           $user,
        string                 $phoneText,
        ?int                   $updateId
    ): void {
        $chatId = $user->telegram_id;

        $validation = PhoneValidatorService::validateWithMessage($phoneText);

        if (!$validation['valid']) {
            $telegram->sendMessage($chatId, "❌ {$validation['error']}\n\nلطفاً شماره درست وارد کنید یا از دکمه استفاده کنید.");
            return;
        }

        $normalizedPhone = $validation['normalized'];

        // چک تکراری
        $duplicate = TelegramUser::where('phone_number', $normalizedPhone)
            ->where('telegram_id', '!=', $chatId)  // فقط با کاربر دیگه چک می‌کنیم
            ->exists();

        if ($duplicate) {
            $telegram->sendMessage($chatId, '⚠️ این شماره موبایل قبلاً توسط شخص دیگری ثبت شده است.');
            return;
        }

        $previousPhone = $user->phone_number;

        if ($previousPhone === $normalizedPhone) {
            $telegram->sendResponseMessage($chatId, $user->first_name ?? 'کاربر');
            $telegram->removeKeyboard($chatId, '✅ لینک دوباره برای شما ارسال شد.');
            return;
        }

        // ذخیره امن
        DB::transaction(function () use ($user, $normalizedPhone) {
            $user->markPhoneVerified($normalizedPhone);
        });

        BotLog::record(
            $chatId, 'phone_received', $user->id,
            ['phone_prefix' => substr($normalizedPhone, 0, 4) . '*******', 'source' => 'manual'],
            [], 'Phone saved successfully (manual)', $this->ipAddress, $updateId
        );

        // پاسخ نهایی
        $result = $telegram->sendResponseMessage($chatId, $user->first_name ?? 'کاربر');
        $eventType = ($result['ok'] ?? false) ? 'message_sent' : 'message_failed';

        BotLog::record(
            $chatId, $eventType, $user->id,
            [], ['api_ok' => $result['ok'] ?? false, 'source' => 'manual'],
            null, $this->ipAddress, $updateId
        );

        // برگشت به حالت فعال
        $user->update(['state' => 'active']);
    }

    // ─── Contact Handler (بدون تغییر) ────────────────────────────────────────

    private function handleContact(
        TelegramMessageService $telegram,
        TelegramUser           $user,
        array                  $message,
        ?int                   $updateId
    ): void {
        $contact = $message['contact'];
        $chatId  = $message['chat']['id'];
        $phone   = $contact['phone_number'] ?? '';

        $contactUserId = $contact['user_id'] ?? null;
        if ($contactUserId && (int)$contactUserId !== (int)$user->telegram_id) {
            $telegram->sendMessage($chatId, '⚠️ لطفاً شماره موبایل خودتان را به اشتراک بگذارید.');
            return;
        }

        $validation = PhoneValidatorService::validateWithMessage($phone);

        if (!$validation['valid']) {
            $telegram->sendMessage($chatId, "❌ {$validation['error']}\n\nلطفاً مجدداً تلاش کنید.");
            return;
        }

        $normalizedPhone = $validation['normalized'];

        $duplicate = TelegramUser::where('phone_number', $normalizedPhone)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($duplicate) {
            $telegram->sendResponseMessage($chatId, $user->first_name ?? 'کاربر');
            return;
        }

        DB::transaction(function () use ($user, $normalizedPhone) {
            $user->markPhoneVerified($normalizedPhone);
        });

        BotLog::record(
            $chatId, 'phone_received', $user->id,
            ['phone_prefix' => substr($normalizedPhone, 0, 4) . '*******', 'source' => 'contact'],
            [], 'Phone saved successfully', $this->ipAddress, $updateId
        );

        $result = $telegram->sendResponseMessage($chatId, $user->first_name ?? 'کاربر');
        $eventType = ($result['ok'] ?? false) ? 'message_sent' : 'message_failed';

        BotLog::record(
            $chatId, $eventType, $user->id,
            [], ['api_ok' => $result['ok'] ?? false, 'source' => 'contact'],
            null, $this->ipAddress, $updateId
        );

        $user->update(['state' => 'active']);
    }

    // ─── Unknown Handler ─────────────────────────────────────────────────────

    private function handleUnknown(
        TelegramMessageService $telegram,
        TelegramUser           $user,
        int                    $chatId,
        ?int                   $updateId
    ): void {
        BotLog::record($chatId, 'unknown_message', $user->id, [], [], null, $this->ipAddress, $updateId);

        if ($user->state === 'awaiting_phone' || $user->state === 'awaiting_manual_phone') {
            $telegram->sendMessage($chatId, '📱 لطفاً شماره موبایل را با یکی از روش‌های زیر وارد کنید.');
            $telegram->sendPhoneRequest($chatId, null);
            return;
        }

        $telegram->sendMessage($chatId, "برای شروع دوباره /start را ارسال کنید.");
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function findOrCreateUser(array $from, int $chatId): TelegramUser
    {
        return TelegramUser::firstOrCreate(
            ['telegram_id' => $chatId],
            [
                'username'      => isset($from['username'])   ? substr($from['username'], 0, 100)   : null,
                'first_name'    => isset($from['first_name']) ? substr($from['first_name'], 0, 100) : null,
                'last_name'     => isset($from['last_name'])  ? substr($from['last_name'], 0, 100)  : null,
                'language_code' => $from['language_code'] ?? null,
                'state'         => 'new',
            ]
        );
    }

    private function isRateLimited(int $chatId): bool
    {
        $key      = "rate_limit:tg:{$chatId}";
        $max      = config('telegram.rate_limit.max_attempts', 10);
        $ttl      = config('telegram.rate_limit.decay_seconds', 60);
        $attempts = (int) Cache::get($key, 0);

        if ($attempts >= $max) {
            return true;
        }

        Cache::put($key, $attempts + 1, $ttl);
        return false;
    }

    private function acquireProcessingLock(int $updateId): bool
    {
        $key = "tg_processed:{$updateId}";

        if (Cache::has($key)) {
            return false;
        }

        Cache::put($key, true, 86400); // 24 ساعت
        return true;
    }

    public function failed(Throwable $exception): void
    {
        $chatId = $this->update['message']['chat']['id'] ?? null;

        Log::error('ProcessTelegramUpdate Failed', [
            'update_id' => $this->update['update_id'] ?? null,
            'chat_id'   => $chatId,
            'error'     => $exception->getMessage(),
            'trace'     => $exception->getTraceAsString(),
        ]);

        if ($chatId) {
            BotLog::record($chatId, 'error', null, [], ['error' => $exception->getMessage()], 'Job failed');
        }
    }
}
