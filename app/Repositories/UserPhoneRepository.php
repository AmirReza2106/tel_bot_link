<?php

namespace App\Repositories;

use App\Contracts\UserPhoneRepositoryInterface;
use App\Models\UserPhone;

class UserPhoneRepository implements UserPhoneRepositoryInterface
{
    public function storeOrUpdate(int $chatId, string $phone): UserPhone
    {
        return UserPhone::query()->updateOrCreate(
            ['chat_id' => $chatId],
            ['phone_encrypted' => $phone]
        );
    }

    public function exists(int $chatId): bool
    {
        return UserPhone::query()->where('chat_id', $chatId)->exists();
    }
}
