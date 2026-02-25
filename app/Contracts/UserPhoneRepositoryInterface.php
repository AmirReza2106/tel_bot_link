<?php

namespace App\Contracts;

use App\Models\UserPhone;

interface UserPhoneRepositoryInterface
{
    public function storeOrUpdate(int $chatId, string $phone): UserPhone;
    public function exists(int $chatId): bool;
}
