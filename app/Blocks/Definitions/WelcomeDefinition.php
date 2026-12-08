<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\SafeMediaLibraryFileUpload;
use Filament\Forms;

final class WelcomeDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::WELCOME;
    }

    public function label(): string
    {
        return 'Блок "Обращение главного врача"';
    }

    public function view(): string
    {
        return 'components.block.welcome';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\TextInput::make('payload.image_title')
                ->columnSpanFull()
                ->label('Заголовок фото'),
            Forms\Components\TextInput::make('payload.image_subtitle')
                ->columnSpanFull()
                ->label('Подзаголовок фото'),
            Forms\Components\RichEditor::make('body_html')
                ->label('Текст')
                ->columnSpanFull(),
            SafeMediaLibraryFileUpload::make('default')
                ->safeImages()
                ->label('Изображение')
                ->imageEditor()
                ->responsiveImages()
                ->openable(),
        ];
    }
}
