<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;

final class LicensesDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::LICENSES;
    }

    public function label(): string
    {
        return 'Лицензии и сертификаты';
    }

    public function view(): string
    {
        return 'components.block.licenses';
    }

    public function formSchema(): array
    {
        return [];
    }
}
