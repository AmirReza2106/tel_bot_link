<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique()->index();
            $table->text('value')->nullable();
            $table->string('description', 255)->nullable();
            $table->string('type', 20)->default('string'); // string, text, url, boolean
            $table->timestamps();
        });

        // ─── مقادیر پیش‌فرض ──────────────────────────────────────────
        DB::table('bot_settings')->insert([
            [
                'key'         => 'welcome_message',
                'value'       => "سلام {name} عزیز! 👋\n\nلطفاً برای ادامه، شماره موبایل خود را از طریق دکمه زیر به اشتراک بگذارید.",
                'description' => 'پیام خوش‌آمدگویی — {name} جایگزین نام کاربر می‌شود',
                'type'        => 'text',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'response_text',
                'value'       => "✅ برای ورود کافیه روی لینک زیر کلیک کنید.\n\n{link}\n\nبا تشکر از شما 🙏",
                'description' => 'متن پاسخ پس از دریافت شماره — {link} جایگزین لینک می‌شود',
                'type'        => 'text',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'response_link',
                'value'       => 'https://example.com',
                'description' => 'لینکی که در پیام پاسخ قرار می‌گیرد',
                'type'        => 'url',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'key'         => 'response_link_text',
                'value'       => '🔗 برای ادامه اینجا کلیک کنید',
                'description' => 'متن نمایشی لینک',
                'type'        => 'string',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_settings');
    }
};
