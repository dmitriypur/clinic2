<?php

namespace App\Http\Controllers;

use App\Blocks\Definitions\NewYear2027Definition;
use App\Enums\PageType;
use App\Models\Block;
use App\Models\PromoRegistration;
use App\Services\CityService;
use App\Services\PromoRegistrationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

final class NewYear2027Controller extends Controller
{
    public function __invoke(
        Request $request,
        CityService $cities,
        NewYear2027Definition $landing,
        PromoRegistrationService $promos,
    ): Response {
        $kirov = $cities->getCityBySlug('kirov');
        abort_unless($kirov, 404);
        $cities->setCurrentCity($kirov);

        $block = Block::where('type', $landing->type()->value)
            ->whereHas('page', fn (Builder $page) => $page->active()
                ->where('type', PageType::Default->value)
                ->where('handle', '2027'))
            ->firstOrFail();

        if (! $request->isMethod('post')) {
            return response()->view($landing->view(), $landing->viewData($block))
                ->header('Cache-Control', 'no-store');
        }

        abort_if(RateLimiter::hit('promo:2027:'.$request->ip(), 600) > 20, 429);
        abort_unless($request->isJson(), 415);
        abort_if(strlen($request->getContent()) > 4096, 413);

        $data = $request->json()->all();

        $validated = Validator::make([
            'phone' => $promos::normalizePhone($data['phone'] ?? null),
            'consent' => ($data['consent'] ?? null) === true,
        ], [
            'phone' => ['required'],
            'consent' => ['accepted'],
        ], [
            'phone.required' => 'Проверьте номер телефона.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
        ])->validate();

        $registration = $promos->register(PromoRegistration::NEW_YEAR_2027, $validated['phone']);

        return response()->json([
            'ok' => true,
            'used' => $registration->used_at !== null,
            'promoCode' => $registration->used_at ? null : $registration->promo_code,
        ])->header('Cache-Control', 'no-store');
    }
}
