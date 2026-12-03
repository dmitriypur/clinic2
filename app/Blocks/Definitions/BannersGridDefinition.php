<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockImageCards;
use Filament\Forms;

class BannersGridDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::BANNERS_GRID;
    }

    public function label(): string
    {
        return 'Сетка баннеров Москва';
    }

    public function view(): string
    {
        return 'components.banner.banners-grid';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([
                BlockImageCards::make([BlockImageCards::linkField()]),
            ]),
        ];
    }
}
