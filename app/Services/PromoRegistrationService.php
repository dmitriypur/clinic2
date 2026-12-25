<?php

namespace App\Services;

use App\Models\PromoRegistration;
use App\Models\Staff;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class PromoRegistrationService
{
    public static function normalizePhone(mixed $phone): ?string
    {
        if (! is_string($phone) || strlen($phone) > 64) {
            return null;
        }

        $digits = preg_replace('/[+()\s\x{00A0}-]/u', '', $phone);

        return preg_match('/^[78]?([3489]\d{9})$/', $digits ?? '', $matches) ? '+7'.$matches[1] : null;
    }

    public function updateDetails(PromoRegistration $record, string $campaign, string $phone): bool
    {
        return DB::transaction(function () use ($record, $campaign, $phone) {
            $current = PromoRegistration::lockForUpdate()->find($record->id);
            if (! $current || $current->used_at) {
                return false;
            }

            $current->fill(['campaign' => $campaign, 'phone' => $phone]);
            if ($current->isDirty()) {
                $current->consent_at = null;
                $current->save();
            }

            return true;
        });
    }

    public function register(string $campaign, string $phone, ?Staff $creator = null): PromoRegistration
    {
        // firstOrCreate возвращает запись конкурирующего запроса для того же телефона.
        // Если занят сам код, повторяем попытку с новым кодом.
        for ($attempt = 1; ; $attempt++) {
            try {
                $registration = PromoRegistration::firstOrCreate(
                    ['campaign' => $campaign, 'phone' => $phone],
                    [
                        'promo_code' => (string) random_int(100000, 999999),
                        ...($creator ? ['created_by' => $creator->getKey()] : ['consent_at' => now()]),
                    ],
                );

                if (! $creator && ! $registration->consent_at) {
                    PromoRegistration::whereKey($registration->id)->where('phone', $phone)
                        ->where('campaign', $campaign)->whereNull('consent_at')->update(['consent_at' => now()]);
                }

                return $registration;
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= 10) {
                    throw $exception;
                }
            }
        }
    }
}
