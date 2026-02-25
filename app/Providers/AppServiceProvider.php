<?php

namespace App\Providers;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\Telegram\Bot\Api::class, function () {
            return new \Telegram\Bot\Api(config('telegram.bot_token'));
        });

        $this->app->bind(\App\Contracts\UserPhoneRepositoryInterface::class, \App\Repositories\UserPhoneRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Validator::extend('iranian_mobile', function ($attribute, $value, $parameters, $validator) {
            $sanitized = preg_replace('/[^0-9+]/', '', $value);
            return preg_match('/^(?:\+98|09)\d{9}$/', $sanitized);
        });

        Validator::replacer('iranian_mobile', function () {
            return 'شماره موبایل باید فرمت معتبر ایرانی داشته باشد.';
        });
    }
}
