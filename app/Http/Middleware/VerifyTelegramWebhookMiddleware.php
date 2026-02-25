<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * میدلور اعتبارسنجی Webhook تلگرام
 *
 * لایه‌های امنیتی:
 * ۱. بررسی Secret Token (X-Telegram-Bot-Api-Secret-Token)
 * ۲. بررسی Content-Type
 * ۳. بررسی ساختار پایه JSON
 * ۴. اعتبارسنجی update_id
 */
class VerifyTelegramWebhookMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // ─── ۱. بررسی Secret Token ───────────────────────────────────────
        $secret = config('telegram.webhook_secret');

        if (!empty($secret)) {
            $receivedToken = $request->header('X-Telegram-Bot-Api-Secret-Token', '');

            if (!hash_equals($secret, $receivedToken)) {
                $this->logSuspicious($request, 'Invalid secret token');
                abort(403, 'Forbidden');
            }
        }

        // ─── ۲. بررسی Content-Type ──────────────────────────────────────
        if (!str_contains($request->header('Content-Type', ''), 'application/json')) {
            $this->logSuspicious($request, 'Invalid Content-Type');
            abort(400, 'Bad Request');
        }

        // ─── ۳. بررسی ساختار JSON ───────────────────────────────────────
        $body = $request->all();

        if (empty($body) || !isset($body['update_id'])) {
            $this->logSuspicious($request, 'Missing update_id');
            abort(400, 'Bad Request');
        }

        // ─── ۴. اعتبارسنجی update_id ─────────────────────────────────────
        if (!is_int($body['update_id']) || $body['update_id'] <= 0) {
            $this->logSuspicious($request, 'Invalid update_id value');
            abort(400, 'Bad Request');
        }

        return $next($request);
    }

    private function logSuspicious(Request $request, string $reason): void
    {
        Log::warning("Suspicious Webhook: {$reason}", [
            'ip'         => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
