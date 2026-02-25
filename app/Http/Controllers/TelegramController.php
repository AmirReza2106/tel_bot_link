<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessTelegramUpdate;
use App\Services\TelegramMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramController extends Controller
{
    /**
     * نقطه ورود Webhook
     *
     * آپدیت را فوری به Queue می‌ریزد تا:
     * - Telegram بلافاصله 200 دریافت کند (timeout نشود)
     * - پردازش سنگین در background انجام شود
     * - زیر بار سنگین هم پایدار بماند
     */
    public function webhook(Request $request, TelegramMessageService $telegramMessageService): JsonResponse
    {
        ProcessTelegramUpdate::dispatch(
            $request->all(),
            $request->ip()
        )->onQueue('default');

        return response()->json(['ok' => true]);
    }
}
