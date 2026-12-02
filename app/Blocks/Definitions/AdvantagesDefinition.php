<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\SafeFileUpload;
use App\Filament\Forms\Components\SafeMediaLibraryFileUpload;
use Filament\Forms;

final class AdvantagesDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::ADVANTAGES;
    }

    public function label(): string
    {
        return 'Преимущества';
    }

    public function view(): string
    {
        return 'components.block.advantages';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\TextInput::make('payload.image_title')
                ->columnSpanFull()
                ->label('Заголовок фото'),
            SafeMediaLibraryFileUpload::make('payload.bg_chart')
                ->safeImages()
                ->label('Изображение графика')
                ->collection('bg_chart')
                ->imageEditor()
                ->responsiveImages()
                ->openable(),
            Forms\Components\Repeater::make('payload.advantages')
                ->schema([
                    SafeFileUpload::make('icon')
                        ->safeImages()
                        ->label('Иконка'),
                    Forms\Components\TextInput::make('alt_image')
                        ->label('Alt для изображения')
                        ->required(),
                    Forms\Components\Textarea::make('text')
                        ->label('Текст')
                        ->required(),
                ])
                ->required()
                ->columnSpanFull(),
        ];
    }
}
