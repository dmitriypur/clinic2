<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockElementCards;
use App\Filament\Forms\Components\SafeMediaLibraryFileUpload;
use Filament\Forms;

final class ListWithImageDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::LIST_WITH_IMAGE;
    }

    public function label(): string
    {
        return 'Список с изображением';
    }

    public function view(): string
    {
        return 'components.block.list-with-image';
    }

    public function formSchema(): array
    {
        return [
            SafeMediaLibraryFileUpload::make('default')
                ->safeImages()
                ->label('Изображение')
                ->imageEditor()
                ->responsiveImages()
                ->openable(),
            Forms\Components\Section::make([BlockElementCards::make($this->type())]),
        ];
    }
}
