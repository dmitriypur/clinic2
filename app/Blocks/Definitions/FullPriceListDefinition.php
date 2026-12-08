<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;

final class FullPriceListDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::FULL_PRICE_LIST;
    }

    public function label(): string
    {
        return 'Прайс-лист на все услуги';
    }

    public function view(): string
    {
        return 'components.block.full-price-list';
    }

    public function formSchema(): array
    {
        return [];
    }
}
