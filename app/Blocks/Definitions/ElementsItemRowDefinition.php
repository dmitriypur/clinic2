<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockElementCards;
use Filament\Forms;

final class ElementsItemRowDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::ELEMENTS_ITEM_ROW;
    }

    public function label(): string
    {
        return 'Элементы (каждый элемент расположен горизонтально)';
    }

    public function view(): string
    {
        return 'components.block.elements-item-row-container';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([BlockElementCards::make($this->type())]),
        ];
    }
}
