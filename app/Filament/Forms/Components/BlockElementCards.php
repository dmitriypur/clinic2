<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Enums\BlockType;
use App\Models\Service;
use Filament\Forms;
use Illuminate\Support\Str;

final class BlockElementCards
{
    public static function make(BlockType $type): Forms\Components\Repeater
    {
        $hasSubtitleAndWork = in_array($type, [BlockType::ELEMENTS_ITEM_ROW, BlockType::NIGHT_LENSES_PICTURES], true);
        $hasModalControls = $type === BlockType::ELEMENTS_ITEM_ROW;

        return Forms\Components\Repeater::make('payload.elements')
            ->key('block-element-cards')
            ->label('Элементы')
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Заголовок')
                    ->columnSpanFull()
                    ->required(),

                Forms\Components\TextInput::make('subtitle')
                    ->label('Подзаголовок')
                    ->visible($hasSubtitleAndWork)
                    ->columnSpanFull(),

                Forms\Components\RichEditor::make('body_html')
                    ->label('Текст')
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('do_not_show_in_modal')
                    ->label('Не отображать во всплывающем окне')
                    ->reactive()
                    ->visible($hasModalControls)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('has_price')
                    ->label('Отображать ссылку на общий прайс')
                    ->reactive()
                    ->visible($hasModalControls)
                    ->columnSpanFull(),

                Forms\Components\Select::make('uuid')
                    ->columnSpanFull()
                    ->label('Услуга')
                    ->options(fn () => Service::query()->pluck('title', 'uuid'))
                    ->required(fn (Forms\Get $get) => $get('has_price'))
                    ->hidden(fn (Forms\Get $get) => ! $get('has_price')),

                Forms\Components\TextInput::make('media_collection')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->default(fn (Forms\Get $get) => $get('media_collection') ?? Str::uuid()->toString())
                    ->reactive()
                    ->required()
                    ->extraAttributes(['class' => 'hidden']),

                Forms\Components\Toggle::make('has_an_appointment')
                    ->label('Отображать кнопку «Записаться на приём»')
                    ->visible($hasModalControls)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('work')
                    ->label('Белые карточки на прозрачном фоне')
                    ->visible($hasSubtitleAndWork)
                    ->columnSpanFull(),

                SafeMediaLibraryFileUpload::make('image')
                    ->safeImages()
                    ->collection(fn (Forms\Get $get) => $get('media_collection'))
                    ->label('Изображение')
                    ->hidden($type === BlockType::LIST_WITH_IMAGE)
                    ->responsiveImages(),

                Forms\Components\ColorPicker::make('card_color')
                    ->label('Цвет карточки')
                    ->rgba(),
            ]);
    }
}
