<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Models\Service;
use Filament\Forms;

final class PriceListDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::PRICE_LIST;
    }

    public function label(): string
    {
        return 'Прайс-лист на услугу';
    }

    public function view(): string
    {
        return 'components.block.price-list-content';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Select::make('payload.service')
                ->columnSpanFull()
                ->label('Услуга')
                ->options(fn () => Service::query()->pluck('title', 'uuid'))
                ->required(),
        ];
    }
}
