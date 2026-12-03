<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Enums\BlockType;

final class KirovBannersGridDefinition extends BannersGridDefinition
{
    public function type(): BlockType
    {
        return BlockType::BANNERS_GRID_K;
    }

    public function label(): string
    {
        return 'Сетка баннеров Киров';
    }

    public function view(): string
    {
        return 'components.banner.banners-grid-k';
    }
}
