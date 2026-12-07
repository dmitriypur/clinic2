<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;
use App\Filament\Forms\Components\BlockElementCards;
use Filament\Forms;

final class NightLensesPicturesDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::NIGHT_LENSES_PICTURES;
    }

    public function label(): string
    {
        return 'Ночные линзы (иллюстрации)';
    }

    public function view(): string
    {
        return 'components.night-lenses.pictures';
    }

    public function formSchema(): array
    {
        return [
            Forms\Components\Section::make([BlockElementCards::make($this->type())]),
        ];
    }
}
