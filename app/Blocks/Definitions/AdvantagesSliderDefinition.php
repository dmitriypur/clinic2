<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Enums\BlockType;

final class AdvantagesSliderDefinition extends ImageSliderDefinition
{
    public function type(): BlockType
    {
        return BlockType::ADVANTAGES_SLIDER;
    }

    public function label(): string
    {
        return 'Слайдер Преимущества';
    }

    public function view(): string
    {
        return 'components.block.advantages-slider';
    }
}
