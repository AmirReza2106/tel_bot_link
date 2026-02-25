<?php

namespace App\Services;

use App\Contracts\UserPhoneRepositoryInterface;
use App\Jobs\ProcessTelegramMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Telegram\Bot\Api;
use Telegram\Bot\Keyboard\Keyboard;
use Telegram\Bot\Objects\Update;

class TelegramService
{
    protected $telegram;
    protected $repository;

    public function __construct(Api $telegram, UserPhoneRepositoryInterface $repository)
    {
        $this->telegram = $telegram;
        $this->repository = $repository;
    }

    public function handleUpdate(Update $update): void
    {
        $message = $update->getMessage();
        if (!$message) return;

        $chatId = $message->getChat()->getId();
        $text = $message->getText() ?? '';

        if (str_starts_with($text, '/start')) {
//            if ($this->repository->exists($chatId)) {
//                $this->sendMessage($chatId, 'شما قبلاً شماره خود را ثبت کرده‌اید!');
//                return;
//            }
            $this->requestPhone($chatId);
            Log::channel('telegram')->info("درخواست شماره برای {$chatId}");
            return;
        }

        if ($message->has('contact')) {
            $phone = $message->getContact()->getPhoneNumber();


            $validator = Validator::make(['phone' => $phone], [
                'phone' => 'required|string|iranian_mobile|unique:user_phones,chat_id',  // uniqueness روی chat_id
            ]);

            if ($validator->fails()) {
                $this->sendMessage($chatId, $validator->errors()->first());
                die();
                $this->sendMessage($chatId, $validator->errors()->first());
                Log::channel('telegram')->warning("Validation شکست برای {$chatId}: {$phone}");
                return;
            }
            $this->sendMessage($chatId, $phone);
            die();

            $sanitizedPhone = preg_replace('/[^0-9+]/', '', $phone);

            $this->repository->storeOrUpdate($chatId, $sanitizedPhone);
            Log::channel('telegram')->info("شماره ذخیره شد برای {$chatId}");

            $messageText = Cache::remember('bot_message', 3600, fn () => config('bot.message_text') . config('bot.custom_link'));

            ProcessTelegramMessage::dispatch($chatId, $messageText);

            Log::channel('telegram')->info("پیام queued برای {$chatId}");

            $this->telegram->sendMessage([
                'chat_id' => $chatId,
                'text' => 'ممنون! شماره دریافت شد.',
                'reply_markup' => Keyboard::remove(),
            ]);
        }
        $this->sendMessage($chatId, 'salam');
        die();
    }

    private function requestPhone(int $chatId): void
    {
        $keyboard = Keyboard::make([
            'keyboard' => [
                [
                    Keyboard::button(['text' => 'ارسال شماره تلفن', 'request_contact' => true])
                ]
            ],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
        ]);

        $this->sendMessage($chatId, 'سلام! لطفاً شماره تلفن خود را به اشتراک بگذارید.', $keyboard);
    }

    private function sendMessage(int $chatId, string $text, $replyMarkup = null): void
    {
        $this->telegram->sendMessage([
            'chat_id' => $chatId,
            'text' => $text,
            'reply_markup' => $replyMarkup,
            'parse_mode' => 'HTML',
        ]);
    }
}
