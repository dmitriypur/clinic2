<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoRegistration extends Model
{
    public const NEW_YEAR_2027 = 'new-year-2027';

    protected $fillable = ['campaign', 'phone', 'promo_code', 'consent_at', 'created_by'];

    protected $casts = [
        'consent_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'created_by');
    }

    public function redeem(): bool
    {
        return self::whereKey($this->getKey())->whereNull('used_at')->update(['used_at' => now()]) === 1;
    }
}
