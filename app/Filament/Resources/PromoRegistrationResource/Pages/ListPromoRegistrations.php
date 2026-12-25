<?php

namespace App\Filament\Resources\PromoRegistrationResource\Pages;

use App\Filament\Resources\PromoRegistrationResource;
use Filament\Resources\Pages\ListRecords;

class ListPromoRegistrations extends ListRecords
{
    protected static string $resource = PromoRegistrationResource::class;

    public function getSubheading(): string
    {
        $stats = $this->getFilteredTableQuery()->toBase()
            ->selectRaw('COUNT(*) AS total, COUNT(used_at) AS redeemed')->first();

        return sprintf('Всего %d · Не использовано %d · Использовано %d',
            $stats->total, $stats->total - $stats->redeemed, $stats->redeemed);
    }
}
