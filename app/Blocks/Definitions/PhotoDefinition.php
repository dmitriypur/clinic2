<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockImageCards;
use Filament\Forms;

final class PhotoDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::PHOTO;
    }

    public function label(): string
    {
        return 'Фото';
    }

    public function view(): string
    {
        return 'components.block.photo';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([BlockImageCards::make()]),
        ];
    }
}
