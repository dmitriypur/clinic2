<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Illuminate\Support\Str;

final class BlockImageCards
{
    public static function linkField(): TextInput
    {
        return TextInput::make('url')
            ->label('Ссылка')
            ->columnSpanFull()
            ->reactive()
            ->hidden(fn (Get $get) => $get('show_callback_button') === true);
    }

    /** @param  array<Component>  $additionalFields */
    public static function make(array $additionalFields = [], bool|Closure $hideMobileImage = false): Repeater
    {
        return Repeater::make('images')
            ->label('Карточка')
            ->schema([
                TextInput::make('uuid')
                    ->label('UUID')
                    ->hiddenLabel()
                    ->columnSpan('full')
                    ->default(Str::uuid()->toString())
                    ->afterStateHydrated(function (TextInput $component, $state) {
                        if (empty($state)) {
                            $component->state(Str::uuid()->toString());
                        }
                    })
                    ->required()
                    ->reactive()
                    ->extraAttributes(['class' => 'hidden'])
                    ->readOnly(),
                TextInput::make('title')
                    ->label('Заголовок')
                    ->columnSpan('full')
                    ->required(),
                ...$additionalFields,
                SafeMediaLibraryFileUpload::make('image')
                    ->safeImages()
                    ->collection(fn (Get $get) => $get('uuid'))
                    ->label('Изображение')
                    ->responsiveImages()
                    ->required(),
                SafeMediaLibraryFileUpload::make('mobile_image')
                    ->safeImages()
                    ->collection(fn (Get $get) => 'mobile_'.$get('uuid'))
                    ->label('Изображение для мобильных устройств')
                    ->responsiveImages()
                    ->hidden($hideMobileImage),
            ])
            ->hidden(fn (Get $get) => $get('payload.is_blog') === true);
    }
}
