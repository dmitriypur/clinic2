<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockImageCards;
use Filament\Forms;

final class CarouselDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::CAROUSEL;
    }

    public function label(): string
    {
        return 'Карусель изображений';
    }

    public function view(): string
    {
        return 'components.block.carousel';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([
                BlockImageCards::make([
                    Forms\Components\Toggle::make('show_callback_button')
                        ->label('При нажатии открывать форму "Записаться на прием"')
                        ->columnSpanFull()
                        ->reactive(),
                    BlockImageCards::linkField(),
                ]),
            ]),
        ];
    }
}
