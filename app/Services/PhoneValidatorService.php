<?php

namespace App\Services;

/**
 * ولیدیشن شماره موبایل ایرانی - نسخه نهایی، ساده و پوشش‌دهنده کامل
 *
 * قوانین:
 * - دقیقاً ۱۱ رقم
 * - با ۰۹ شروع شود
 * - تمام اپراتورهای فعال ایران (همراه اول، ایرانسل، رایتل، شاتل، MVNOها)
 * - پشتیبانی کامل از ورودی انگلیسی، فارسی، عربی، +98، 98، فاصله، خط تیره، پرانتز
 */
class PhoneValidatorService
{
    /**
     * Regex ساده و کامل بعد از نرمال‌سازی
     */
    private const VALID_PATTERN = '/^09\d{9}$/';

    // ─── Public API ────────────────────────────────────────────────────────

    /**
     * اعتبارسنجی ساده — true/false
     */
    public static function validate(?string $phone): bool
    {
        $normalized = self::normalize($phone);
        return $normalized !== null && preg_match(self::VALID_PATTERN, $normalized);
    }

    /**
     * اعتبارسنجی با جزئیات خطا
     *
     * @return array{valid: bool, normalized: string|null, error: string|null}
     */
    public static function validateWithMessage(?string $phone): array
    {
        $phone = trim($phone ?? '');

        if (empty($phone)) {
            return self::fail('شماره تلفن خالی است.');
        }

        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return self::fail('فرمت شماره تلفن نامعتبر است.');
        }

        if (strlen($normalized) !== 11) {
            return self::fail('شماره تلفن باید دقیقاً ۱۱ رقم باشد.');
        }

        if (!preg_match(self::VALID_PATTERN, $normalized)) {
            return self::fail('شماره تلفن باید با ۰۹ شروع شود و معتبر باشد.');
        }

        return [
            'valid'      => true,
            'normalized' => $normalized,
            'error'      => null,
        ];
    }

    /**
     * نرمال‌سازی قوی به فرمت 09XXXXXXXXX
     */
    public static function normalize(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $phone = trim($phone);

        // تبدیل اعداد فارسی و عربی به لاتین
        $map = [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ];
        $phone = strtr($phone, $map);

        // حذف تمام کاراکترهای غیرمجاز (فقط عدد و + نگه می‌داریم)
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // تبدیل فرمت‌های مختلف به ۰۹xxxxxxxxx
        if (str_starts_with($phone, '+98')) {
            $phone = '0' . substr($phone, 3);
        } elseif (str_starts_with($phone, '98')) {
            $phone = '0' . substr($phone, 2);
        } elseif (str_starts_with($phone, '9') && strlen($phone) === 10) {
            $phone = '0' . $phone;
        }

        // اگر با ۰۹ شروع نمی‌شود یا طول اشتباه است → نامعتبر
        if (!str_starts_with($phone, '09') || strlen($phone) !== 11) {
            return null;
        }

        return $phone;
    }

    private static function fail(string $error): array
    {
        return ['valid' => false, 'normalized' => null, 'error' => $error];
    }
}
