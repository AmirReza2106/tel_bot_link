<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Telegram\Bot\Api;

class ProcessTelegramMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $chatId;
    protected $message;

    public function __construct(int $chatId, string $message)
    {
        $this->chatId = $chatId;
        $this->message = $message;
    }

    public function handle(Api $telegram): void
    {
        $telegram->sendMessage([
            'chat_id' => $this->chatId,
            'text' => $this->message,
            'parse_mode' => 'HTML',
        ]);
    }
}
