<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockServiceCards;
use Filament\Forms;

final class CardsFeatureDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::CARDS_FEATURE;
    }

    public function label(): string
    {
        return 'Блок "Особенности линз MiSight"';
    }

    public function view(): string
    {
        return 'components.block.cards-feature';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make(BlockServiceCards::schema()),
        ];
    }
}
