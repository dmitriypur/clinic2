<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Enums\BlockType;

final class ApparatusHeroDefinition extends ServiceBannerDefinition
{
    public function type(): BlockType
    {
        return BlockType::BANNER_APPARATUS_HERO;
    }

    public function label(): string
    {
        return 'Hero-баннер "Аппаратное лечение зрения"';
    }

    public function view(): string
    {
        return 'components.banner.apparatus-hero';
    }
}
