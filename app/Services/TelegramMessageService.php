<?php

namespace App\Services;

use Telegram\Bot\Api;
use Telegram\Bot\Keyboard\Keyboard;
use Telegram\Bot\Exceptions\TelegramSDKException;
use App\Models\BotSetting;
use Illuminate\Support\Facades\Log;

class TelegramMessageService
{
    protected Api $telegram;

    public function __construct(Api $telegram)
    {
        $this->telegram = $telegram;
    }

    public function sendMessage(int|string $chatId, string $text, array $extra = []): array
    {
        $default = [
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ];

        try {
            $response = $this->telegram->sendMessage(array_merge($default, $extra));
            return $response->getRawResponse();
        } catch (TelegramSDKException $e) {
            Log::error("Telegram sendMessage failed", [
                'chat_id' => $chatId,
                'error'   => $e->getMessage(),
            ]);
            return ['ok' => false, 'description' => $e->getMessage()];
        }
    }

    public function sendPhoneRequest(int|string $chatId, $text): array
    {
        $keyboard = Keyboard::make([
            'keyboard' => [
                [Keyboard::button([
                    'text'            => '📱 اشتراک‌گذاری شماره موبایل',
                    'request_contact' => true,
                ])],
                [Keyboard::button([
                    'text' => '✍️ شماره را دستی وارد کنم',
                ])],
            ],
            'resize_keyboard'   => true,
            'one_time_keyboard' => true,
        ]);

        return $this->sendMessage($chatId, $text ?? 'لطفاً روش مورد نظر را انتخاب کنید:', [
            'reply_markup' => $keyboard,
        ]);
    }

    public function sendResponseMessage(int|string $chatId, string $name): array
    {
        $rawText  = BotSetting::getValue('response_text', "✅ برای ورود کافیه روی لینک زیر کلیک کنید.\n\n{link}");
        $linkUrl  = BotSetting::getValue('response_link', 'https://example.com');
        $linkText = BotSetting::getValue('response_link_text', '🔗 اینجا کلیک کنید');

        $link = "<a href=\"{$linkUrl}\">{$linkText}</a>";

        $text = str_replace(
            ['{link}', '{name}', '\n'],
            [$link, $name, "\n"],
            $rawText
        );

        return $this->sendMessage($chatId, $text, [
            'reply_markup' => Keyboard::remove(),
        ]);
    }

    public function removeKeyboard(int|string $chatId, string $text = '✅'): array
    {
        return $this->sendMessage($chatId, $text, [
            'reply_markup' => Keyboard::remove(),
        ]);
    }
}
