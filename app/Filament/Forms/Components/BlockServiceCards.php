<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Enums\PageType;
use App\Models\Page;
use Filament\Forms;
use Illuminate\Support\Str;

final class BlockServiceCards
{
    /** @return array<Forms\Components\Component> */
    public static function schema(): array
    {
        return [
            Forms\Components\TextInput::make('payload.count_col')
                ->key('service-card-columns')
                ->label('Кол-во колонок')
                ->default(1),
            Forms\Components\Repeater::make('payload.services')
                ->key('block-service-cards')
                ->label('Элементы')
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->label('Заголовок')
                        ->columnSpanFull()
                        ->required(),

                    Forms\Components\TextInput::make('subtitle')
                        ->label('Подзаголовок')
                        ->columnSpanFull(),

                    Forms\Components\RichEditor::make('body_html')
                        ->label('Текст')
                        ->columnSpanFull(),

                    Forms\Components\Toggle::make('dark_card')
                        ->label('Темная карточка')
                        ->columnSpanFull(),

                    Forms\Components\Toggle::make('button')
                        ->label('Кнопка')
                        ->columnSpanFull(),

                    Forms\Components\Select::make('services')
                        ->columnSpanFull()
                        ->options(fn () => Page::query()
                            ->where('type', PageType::Services)
                            ->where('active', 1)
                            ->pluck('title', 'handle'))
                        ->label('Услуга'),

                    Forms\Components\TextInput::make('media_collection')
                        ->columnSpanFull()
                        ->hiddenLabel()
                        ->default(fn (Forms\Get $get) => $get('media_collection') ?? Str::uuid()->toString())
                        ->reactive()
                        ->extraAttributes(['class' => 'hidden'])
                        ->required(),

                    SafeMediaLibraryFileUpload::make('image')
                        ->safeImages()
                        ->collection(fn (Forms\Get $get) => $get('media_collection'))
                        ->label('Изображение')
                        ->responsiveImages()
                        ->required(),
                ]),
        ];
    }
}
