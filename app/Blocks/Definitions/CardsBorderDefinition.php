<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockElementCards;
use Filament\Forms;

final class CardsBorderDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::CARDS_BORDER;
    }

    public function label(): string
    {
        return 'Карточки с бордером';
    }

    public function view(): string
    {
        return 'components.block.cards-border';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([BlockElementCards::make($this->type())]),
        ];
    }
}
