<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_logs', function (Blueprint $table) {
            $table->id();

            // ─── ارجاع ─────────────────────────────────────────────
            $table->bigInteger('telegram_id')->index();
            $table->foreignId('telegram_user_id')
                ->nullable()
                ->constrained('telegram_users')
                ->nullOnDelete();

            // ─── نوع رویداد ─────────────────────────────────────────
            $table->enum('event_type', [
                'start_command',
                'phone_received',
                'phone_invalid',
                'phone_duplicate',
                'message_sent',
                'message_failed',
                'rate_limited',
                'unknown_message',
                'blocked_user',
                'error',
            ])->index();

            // ─── داده‌های رویداد ────────────────────────────────────
            $table->json('payload')->nullable();
            $table->json('metadata')->nullable();
            $table->text('message')->nullable();

            // ─── شناسایی درخواست ───────────────────────────────────
            $table->string('ip_address', 45)->nullable();
            $table->bigInteger('update_id')->nullable()->index();

            $table->timestamp('created_at')->index();

            $table->index(['telegram_id', 'event_type']);
            $table->index(['event_type', 'created_at']);
            $table->index(['telegram_user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_logs');
    }
};
