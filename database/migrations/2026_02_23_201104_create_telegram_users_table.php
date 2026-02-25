<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();

            // ─── اطلاعات Telegram ───────────────────────────────────
            $table->bigInteger('telegram_id')->unique()->index();
            $table->string('username', 100)->nullable()->index();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('language_code', 10)->nullable();

            // ─── اطلاعات تماس ──────────────────────────────────────
            $table->string('phone_number', 20)->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();

            // ─── وضعیت ربات ─────────────────────────────────────────
            $table->enum('state', [
                'new',
                'awaiting_phone',
                'awaiting_manual_phone',
                'active',
                'blocked',
            ])->default('new')->index();

            // ─── امنیت ─────────────────────────────────────────────
            $table->boolean('is_blocked')->default(false)->index();
            $table->timestamp('last_interaction_at')->nullable()->index();
            $table->integer('failed_attempts')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['state', 'is_blocked']);
            $table->index(['telegram_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_users');
    }
};
