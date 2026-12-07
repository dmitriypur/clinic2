<?php

declare(strict_types=1);

namespace App\Blocks\Definitions;

use App\Blocks\AbstractBlockDefinition;
use App\Enums\BlockType;

final class ContactsDefinition extends AbstractBlockDefinition
{
    public function type(): BlockType
    {
        return BlockType::CONTACTS;
    }

    public function label(): string
    {
        return 'Контакты';
    }

    public function view(): string
    {
        return 'components.block.contacts-content';
    }

    public function formSchema(): array
    {
        return [];
    }
}
