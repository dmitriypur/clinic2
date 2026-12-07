<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockServiceCards;
use Filament\Forms;

final class ServicesBlockDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::SERVICES_BLOCK;
    }

    public function label(): string
    {
        return 'Блок "Услуги"';
    }

    public function view(): string
    {
        return 'components.block.services-block';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make(BlockServiceCards::schema()),
        ];
    }
}
