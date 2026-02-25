<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;

class UserPhone extends Model
{
    use HasFactory;
    use Auditable;

    protected $guarded = [];

    public function setPhoneEncryptAttribute($phone): void
    {
        $this->phone = encrypt($phone);
    }

    public function getPhoneEncryptAttribute($phone)
    {
        return decrypt($phone);
    }
}
