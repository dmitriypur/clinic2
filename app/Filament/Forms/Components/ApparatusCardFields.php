<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Forms;
use Filament\Forms\Components\Component;
use Illuminate\Support\Str;

final class ApparatusCardFields
{
    /** @param  array<Component>  $additionalFields */
    public static function schema(string $bodyLabel, array $additionalFields = []): array
    {
        return [
            Forms\Components\TextInput::make('title')
                ->label('Заголовок')
                ->columnSpanFull()
                ->required(),
            Forms\Components\RichEditor::make('body_html')
                ->label($bodyLabel)
                ->columnSpanFull()
                ->required(),
            ...$additionalFields,
            Forms\Components\TextInput::make('media_collection')
                ->columnSpanFull()
                ->hiddenLabel()
                ->default(fn (Forms\Get $get) => $get('media_collection') ?? Str::uuid()->toString())
                ->reactive()
                ->required()
                ->extraAttributes(['class' => 'hidden']),
            SafeMediaLibraryFileUpload::make('image')
                ->safeImages()
                ->collection(fn (Forms\Get $get) => $get('media_collection'))
                ->label('Изображение')
                ->imageEditor()
                ->responsiveImages()
                ->required(),
        ];
    }
}
