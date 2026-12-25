<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoRegistration extends Model
{
    protected $fillable = ['campaign', 'phone', 'promo_code', 'consent_at'];

    protected $casts = [
        'consent_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function redeem(): bool
    {
        return self::whereKey($this->getKey())->whereNull('used_at')->update(['used_at' => now()]) === 1;
    }
}
