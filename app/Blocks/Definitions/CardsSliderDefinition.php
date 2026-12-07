<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Enums\BlockType;

final class CardsSliderDefinition extends ImageSliderDefinition
{
    public function type(): BlockType
    {
        return BlockType::CARDS_SLIDER;
    }

    public function label(): string
    {
        return 'Слайдер карточек';
    }

    public function view(): string
    {
        return 'components.block.cards-slider-content';
    }
}
