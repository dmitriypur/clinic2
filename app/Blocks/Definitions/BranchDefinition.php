<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;

final class BranchDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::BRANCH;
    }

    public function label(): string
    {
        return 'Филиалы';
    }

    public function view(): string
    {
        return 'components.block.branch';
    }

    public function formSchema(): array
    {
        return [];
    }
}
