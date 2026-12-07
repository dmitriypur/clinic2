<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockImageCards;
use Filament\Forms;

abstract class ImageSliderDefinition extends AbstractBlockDefinition
{
    final public function formSchema(): array
    {
        $hasLinksAndMobileImages = $this->type() === BlockType::CARDS_SLIDER;

        return [
            Forms\Components\Section::make([
                Forms\Components\Section::make([
                    Forms\Components\TextInput::make('payload.count_visible')
                        ->label('Сколько элементов показывать')
                        ->columnSpan('3'),
                    Forms\Components\Toggle::make('payload.is_blog')
                        ->key('block-slider-blog')
                        ->label('Блог')
                        ->default(false)
                        ->columnSpan('3')
                        ->reactive(),
                    Forms\Components\Toggle::make('payload.is_button')
                        ->key('block-slider-button')
                        ->label('Кнопка вместо ссылки')
                        ->default(false)
                        ->columnSpan('3')
                        ->reactive(),
                ]),
                BlockImageCards::make([
                    Forms\Components\Textarea::make('text')
                        ->label('Текст')
                        ->columnSpanFull(),
                    BlockImageCards::linkField()
                        ->hidden(fn (Forms\Get $get) => ! $hasLinksAndMobileImages || $get('show_callback_button') === true),
                ], hideMobileImage: ! $hasLinksAndMobileImages),
            ]),
        ];
    }
}
