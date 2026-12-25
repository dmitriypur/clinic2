<?php

namespace App\Services;

use App\Models\PromoRegistration;
use Illuminate\Database\UniqueConstraintViolationException;

class PromoRegistrationService
{
    public function register(string $campaign, string $phone): PromoRegistration
    {
        // firstOrCreate возвращает запись конкурирующего запроса для того же телефона.
        // Если занят сам код, повторяем попытку с новым кодом.
        for ($attempt = 1; ; $attempt++) {
            try {
                return PromoRegistration::firstOrCreate(
                    ['campaign' => $campaign, 'phone' => $phone],
                    ['promo_code' => (string) random_int(100000, 999999), 'consent_at' => now()],
                );
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= 10) {
                    throw $exception;
                }
            }
        }
    }
}
