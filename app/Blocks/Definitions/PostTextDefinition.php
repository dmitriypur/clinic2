<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\SafeMediaLibraryFileUpload;
use Filament\Forms;

final class PostTextDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::POST_TEXT;
    }

    public function label(): string
    {
        return 'Текстовые блоки для статей';
    }

    public function view(): string
    {
        return 'components.block.post-text';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\RichEditor::make('body_html')
                ->label('Текст')
                ->columnSpanFull(),
            Forms\Components\Select::make('payload.bg_block')
                ->label('Цвет блока')
                ->options([
                    'bg-surface' => 'Белый',
                    'bg-surface-subdued' => 'Серый',
                    'bg-action-primary-light' => 'Бежевый',
                ])
                ->default('bg-surface'),
            Forms\Components\Select::make('payload.image_position')
                ->label('Позиция изображения')
                ->options([
                    'none' => 'Без изображения',
                    'right' => 'Справа',
                    'left' => 'Слева',
                ])
                ->default('right'),
            SafeMediaLibraryFileUpload::make('default')
                ->safeImages()
                ->label('Изображение')
                ->imageEditor()
                ->responsiveImages()
                ->openable(),
        ];
    }
}
