<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use Filament\Forms;
use App\Filament\Forms\Components\SafeMediaLibraryFileUpload;

final class ImageWithNumberedListDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::IMAGE_WITH_NUMBERED_LIST;
    }

    public function label(): string
    {
        return 'Изображение с нумерованным списком';
    }

    public function view(): string
    {
        return 'components.block.image-with-numbered-list';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Textarea::make('payload.service_hero_text')
                    ->columnSpanFull()
                    ->label('Текст'),
            SafeMediaLibraryFileUpload::make('default')
                ->safeImages()
                ->label('Изображение')
                ->imageEditor()
                ->responsiveImages()
                ->openable(),
            Forms\Components\Repeater::make('payload.contacts')
                    ->label('Пункты')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Название организации'),
                        Forms\Components\RichEditor::make('info')
                            ->label('Информация'),
                    ]),
        ];
    }
}
