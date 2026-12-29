<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Services\PhoneService;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BookingApplicationController
{
    public function __invoke(Request $request, PhoneService $phones): JsonResponse
    {
        $data = $request->validate([
            'city_id' => 'required|integer|min:1',
            'clinic_id' => 'nullable|integer',
            'branch_id' => 'nullable|integer',
            'doctor_id' => 'nullable|integer',
            'cabinet_id' => 'nullable|integer',
            'appointment_datetime' => 'nullable|required_without:onec_slot_id|date_format:Y-m-d H:i',
            'onec_slot_id' => 'nullable|string|max:191',
            'full_name' => 'required|string|max:255',
            'full_name_parent' => 'nullable|string|max:255',
            'birth_date' => 'nullable|string|max:30',
            'phone' => 'required|string|phone:RU',
            'promo_code' => 'nullable|string|max:100',
            'comment' => 'nullable|string|max:500',
            'appointment_source' => 'nullable|string|max:100',
            'source' => 'nullable|in:site,vk_mini_app,telegram_mini_app',
            'type' => 'nullable|in:Онлайн-запись',
            'utm_source' => 'nullable|string|max:255',
            'utm_medium' => 'nullable|string|max:255',
            'utm_campaign' => 'nullable|string|max:255',
            'utm_content' => 'nullable|string|max:255',
            'utm_term' => 'nullable|string|max:255',
            'utm_place' => 'nullable|string|max:255',
            'ym_client_id' => 'nullable|string|max:255',
            'yclid' => 'nullable|string|max:255',
        ]);

        // A family may share a phone. Keep the original contact on repeat bookings.
        [$last, $first, $middle] = array_pad(preg_split('/\s+/u', $data['full_name'], 3), 3, null);
        $user = User::firstOrCreate(['phone' => $phones->make($data['phone'])], [
            'last_name' => $last,
            'name' => $first,
            'middle_name' => $middle,
            'password' => Hash::make(Str::random(64)),
        ]);
        $data['site_user_id'] = $user->id;

        $url = rtrim(config('zrenie-clinic.booking_api_base_url'), '/').'/applications';
        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(28)->post($url, $data);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Сервис записи не ответил вовремя.'], 504);
        }

        if ($response->successful()) {
            return response()->json(['success' => true], $response->status());
        }

        if ($response->status() === 503 && $response->json('code') === 'booking_service_unavailable') {
            return response()->json(['code' => 'booking_service_unavailable', 'message' => $response->json('message')], 503);
        }

        return response()->json($response->clientError()
            ? $response->json()
            : ['message' => 'Сервис записи временно недоступен.'], $response->status());
    }
}
